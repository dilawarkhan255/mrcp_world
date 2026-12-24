<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Qbank;
use App\Models\Question;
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

it('offers one free demo MCQ to try, with the real totals, beside the login and sign-up forms', function () {
    $exam = sampleExam('qbank-1');
    $category = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    sampleQuestion($exam, $category, 'TRY1');
    sampleQuestion($exam, $category, 'PAID9', demo: false);

    foreach (['/login', '/register'] as $url) {
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('sample.correct_option', 'A')
            ->where('sample.subject', 'Cardiology')
            ->where('totals.questions', 2));
    }
});
