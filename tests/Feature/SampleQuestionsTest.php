<?php

use App\Http\Controllers\LandingController;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Qbank;
use App\Models\Question;
use App\Support\ExamPage;
use App\Support\PublicCache;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class]);
});

function sampleExam(string $qbank): Exam
{
    return Exam::where('qbank_id', Qbank::where('slug', $qbank)->value('id'))->where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
}

function sampleQuestion(Exam $exam, Category $category, string $code, bool $demo = true, bool $published = true, ?string $explanation = 'Aspirin is right because NICE CG95 says so.'): Question
{
    return Question::create(['exam_id' => $exam->contentId(), 'category_id' => $category->id, 'code' => $code, 'is_published' => $published, 'is_demo' => $demo,
        'body' => 'A 60-year-old man with '.$code.' has chest pain.', 'options' => ['A' => 'Aspirin', 'B' => 'Warfarin'], 'correct_option' => 'A',
        'explanation' => $explanation, 'key_points' => 'Give aspirin early.', 'references' => [['title' => 'NICE CG95', 'url' => null]]]);
}

it('shows only the published free demo MCQs of the exam, with answers and explanations in the first HTML', function () {
    $exam = sampleExam('qbank-1');
    $cardiology = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology', 'sort_order' => 2]);
    $renal = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Renal', 'slug' => 'renal', 'sort_order' => 1]);
    $unsorted = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Unsorted (HTML upload #3)', 'slug' => 'unsorted-3']);
    sampleQuestion($exam, $cardiology, 'DEMO1');
    sampleQuestion($exam, $renal, 'DEMO2');
    sampleQuestion($exam, $unsorted, 'DEMO3');
    sampleQuestion($exam, $cardiology, 'PAID1', demo: false);
    sampleQuestion($exam, $cardiology, 'DRAFT1', published: false);
    sampleQuestion($exam, $cardiology, 'NOEXP1', explanation: null);
    $part2 = sampleExam('qbank-2');
    sampleQuestion($part2, Category::create(['exam_id' => $part2->contentId(), 'name' => 'Neurology', 'slug' => 'neurology']), 'PART2');

    $this->get('/mrcp-part-1/sample-questions')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('SampleQuestions')
            ->where('name', 'MRCP Part 1')
            ->has('questions', 3)
            // Grouped by the subjects' order (Unsorted 0, Renal 1, Cardiology 2); "Unsorted" is not shown.
            ->where('questions.0.subject', null)
            ->where('questions.1.subject', 'Renal')
            ->where('questions.2.subject', 'Cardiology')
            ->where('questions.0.number', 1)
            ->where('questions.0.correct_option', 'A')
            ->where('subjects', ['Renal', 'Cardiology'])
            ->where('total', 5));

    $html = $this->get('/mrcp-part-1/sample-questions')->getContent();
    expect($html)->toContain('<title inertia>MRCP Part 1 Sample Questions with Answers (Free) | ')
        ->toContain('index, follow')
        ->toContain('"@type":"Quiz"')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('<h1>MRCP Part 1 sample questions with answers</h1>')
        ->toContain('Answer: A. Aspirin')
        ->toContain('DEMO1')
        ->not->toContain('PAID1')->not->toContain('DRAFT1')->not->toContain('NOEXP1')->not->toContain('PART2')
        ->not->toContain('Unsorted');

    expect($this->get('/sitemap.xml')->getContent())->toContain(route('sample-questions', 'mrcp-part-1'))
        ->toContain(route('sample-questions', 'mrcp-part-2'));
    // Part 2's page shows only its own MCQ.
    $this->get('/mrcp-part-2/sample-questions')->assertInertia(fn (Assert $page) => $page->has('questions', 1)->where('questions.0.subject', 'Neurology'));
    expect($this->get('/llms.txt')->getContent())->toContain('[MRCP Part 1 sample questions]('.route('sample-questions', 'mrcp-part-1').'): 3 free MCQs');
});

it('answers 404 when the exam has no free demo MCQs or the Qbank is inactive', function () {
    $this->get('/mrcp-part-2/sample-questions')->assertNotFound();
    $this->get('/mrcp-part-3/sample-questions')->assertNotFound();

    $exam = sampleExam('qbank-1');
    sampleQuestion($exam, Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']), 'DEMO1');
    $this->get('/mrcp-part-1/sample-questions')->assertOk();
    Qbank::where('slug', 'qbank-1')->firstOrFail()->update(['is_active' => false]);
    $this->get('/mrcp-part-1/sample-questions')->assertNotFound();
});

it('links the home page to the sample questions and shows the why and study tools sections in its first HTML', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('exams.0.samples', null));

    $exam = sampleExam('qbank-1');
    sampleQuestion($exam, Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']), 'DEMO1');

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('exams.0.samples', '/mrcp-part-1/sample-questions'));
    expect($this->get('/')->getContent())
        ->toContain('Free '.$exam->name.' sample questions with answers')
        ->toContain('Why students choose MRCP World')
        ->toContain('Everything you need to pass, in one place')
        ->toContain('Mistake Coach');
});

it('uses the sample MCQs chosen by admins, apart from the free demo, and falls back to the demo until there are some', function () {
    $exam = sampleExam('qbank-1');
    $cardiology = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    sampleQuestion($exam, $cardiology, 'DEMO-ONE');

    // No sample MCQ yet: the page keeps showing the demo MCQs, so it never disappears.
    $this->get('/mrcp-part-1/sample-questions')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('questions', 1)->where('questions.0.body_html', fn (string $html) => str_contains($html, 'DEMO-ONE')));

    // Once admins choose sample MCQs, only those are shown: the demo keeps its own set.
    $one = sampleQuestion($exam, $cardiology, 'SAMPLE-ONE', demo: false);
    $two = sampleQuestion($exam, $cardiology, 'SAMPLE-TWO', demo: false);
    Question::whereKey([$one->id, $two->id])->update(['is_sample' => true]);
    PublicCache::flush();
    $this->get('/mrcp-part-1/sample-questions')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('questions', 2)
            ->where('questions', fn ($questions) => collect($questions)->every(fn ($question) => ! str_contains($question['body_html'], 'DEMO-ONE'))));
    $this->get('/exams/'.$exam->slug.'/demo')->assertInertia(fn (Assert $page) => $page->where('questions', fn ($questions) => count($questions) === 1));

    // The home page and the exam page each show a different sample MCQ, linking to the sample page.
    $home = $this->get('/')->viewData('page')['props']['sample'];
    $examPage = $this->get('/mrcp-part-1')->viewData('page')['props']['sample'];
    expect($home['id'])->not->toBe($examPage['id'])
        ->and([$home['id'], $examPage['id']])->each->toBeIn([$one->id, $two->id])
        ->and($home['samples'])->toBe('/mrcp-part-1/sample-questions');
});

it('labels the home explanation sample by where it comes from: the sample questions or the free demo', function () {
    $exam = sampleExam('qbank-1');
    $cardiology = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    sampleQuestion($exam, $cardiology, 'DEMO1');
    PublicCache::flush();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('sample.source', 'demo'))
        ->assertSee('A real question from the free demo');

    sampleQuestion($exam, $cardiology, 'SAMPLE1', demo: false)->update(['is_sample' => true]);
    PublicCache::flush();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('sample.source', 'sample'))
        ->assertSee('A real question from our free sample questions')
        ->assertDontSee('A real question from the free demo');
});

it('links sample questions, MCQs of the day and demos only where they exist (no link to a 404)', function () {
    $part1 = sampleExam('qbank-1');
    $part2 = sampleExam('qbank-2');
    sampleQuestion($part1, Category::create(['exam_id' => $part1->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']), 'DEMO1');
    // Part 2 has a main bank MCQ but no demo or sample MCQs.
    sampleQuestion($part2, Category::create(['exam_id' => $part2->contentId(), 'name' => 'Neurology', 'slug' => 'neurology']), 'PAID2', demo: false);
    PublicCache::flush();

    $links = ExamPage::links();
    expect($links['mrcp-part-1'])->toMatchArray(['page' => true, 'demo' => true, 'samples' => true])
        ->and($links['mrcp-part-2'])->toMatchArray(['page' => true, 'demo' => false, 'samples' => false]);
    $this->get('/mrcp-part-2/sample-questions')->assertNotFound();

    // Shared with every page (the footer filters its links with it), and the server footer leaves it out.
    $home = $this->get('/');
    $home->assertInertia(fn (Assert $page) => $page->where('publicPages.mrcp-part-2.samples', false)
        ->where('exams', fn ($exams) => collect($exams)->firstWhere('slug', $part2->slug)['demo_count'] === 0
            && collect($exams)->firstWhere('slug', $part1->slug)['demo_count'] === 1));
    expect($home->getContent())->toContain('/mrcp-part-1/sample-questions')->not->toContain('/mrcp-part-2/sample-questions')
        ->and($home->getContent())->toContain($part2->name.' demo coming soon.');

    // The sitemap lists neither the missing sample page nor the empty demo.
    $sitemap = $this->get('/sitemap.xml')->getContent();
    expect($sitemap)->toContain('/mrcp-part-1/sample-questions')->not->toContain('/mrcp-part-2/sample-questions')
        ->toContain('/exams/'.$part1->slug.'/demo')->not->toContain('/exams/'.$part2->slug.'/demo')
        ->and(LandingController::demoSlug())->toBe($part1->slug);

    // The exam page of Part 2 says the demo is coming soon.
    $this->get('/mrcp-part-2')->assertOk()->assertInertia(fn (Assert $page) => $page->where('demo', 0));
    expect(file_get_contents(resource_path('js/pages/ExamPage.vue')))->toContain('Demo coming soon')
        ->and(file_get_contents(resource_path('js/components/landing/ExamGrid.vue')))->toContain('copy.demoSoon');
});
