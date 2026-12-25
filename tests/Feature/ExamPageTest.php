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

function examPageQuestion(Exam $exam, Category $category, string $code, bool $demo = false, bool $published = true): Question
{
    return Question::create(['exam_id' => $exam->contentId(), 'category_id' => $category->id, 'code' => $code, 'is_published' => $published, 'is_demo' => $demo,
        'body' => 'A 60-year-old man has chest pain.', 'options' => ['A' => 'Aspirin', 'B' => 'Warfarin'], 'correct_option' => 'A',
        'explanation' => 'Aspirin is right. Why the other options are wrong: warfarin is not used here.', 'references' => [['title' => 'NICE CG95', 'url' => null]]]);
}

it('shows the MRCP Part 1 page with its own real totals, subjects, plans and answers', function () {
    $qbank = Qbank::where('slug', 'qbank-1')->firstOrFail();
    $exam = Exam::where('qbank_id', $qbank->id)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    $cardiology = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $unsorted = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Unsorted (HTML upload #3)', 'slug' => 'unsorted-3']);
    examPageQuestion($exam, $cardiology, 'P1-1', demo: true);
    examPageQuestion($exam, $cardiology, 'P1-2');
    examPageQuestion($exam, $cardiology, 'P1-3', published: false);
    examPageQuestion($exam, $unsorted, 'P1-4');
    // Part 2 MCQs stay on the Part 2 page.
    $other = Exam::where('qbank_id', Qbank::where('slug', 'qbank-2')->value('id'))->firstOrFail();
    examPageQuestion($other, Category::create(['exam_id' => $other->contentId(), 'name' => 'Neurology', 'slug' => 'neurology']), 'P2-1', demo: true);

    $this->get('/mrcp-part-1')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('ExamPage')
            ->where('name', 'MRCP Part 1')
            ->where('exam.slug', $exam->slug)
            ->where('stats.questions', 3)
            ->where('stats.subjects', 1)
            ->where('demo', 1)
            ->where('subjects', [['name' => 'Cardiology', 'questions' => 2]])
            ->has('plans', 2)
            ->where('sample.exam', $exam->name)
            ->where('faq.0.q', 'How many MRCP Part 1 questions are there?')
            ->where('faq.1.q', 'What is the MRCP Part 1 exam format?')
            ->where('faq.1.a', fn (string $answer) => str_contains($answer, 'Two papers of 100 best-of-five MCQs, three hours each'))
            ->where('faq.2.a', 'Yes. The free demo has 1 questions with answers and explanations, and you do not need an account.')
            ->where('faq.3.a', fn (string $answer) => str_contains($answer, '3 months for £8') && str_contains($answer, 'no automatic renewal'))
            ->where('other.url', '/mrcp-part-2'));

    $html = $this->get('/mrcp-part-1')->getContent();
    expect($html)->toContain('<title inertia>MRCP Part 1 Question Bank - Practice Questions | ')
        ->toContain('index, follow')
        ->toContain('"@type":"FAQPage"')
        ->toContain('<h1>MRCP Part 1 Question Bank</h1>')
        ->toContain('Cardiology: 2 MCQs')
        ->toContain('(correct answer)')
        ->not->toContain('Unsorted');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('exam-page', 'mrcp-part-1'))->toContain(route('exam-page', 'mrcp-part-2'));
    // Linked from the exam cards on the home page and from the footer.
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('exams.0.page', '/mrcp-part-1'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("href: '/mrcp-part-1'")->toContain("href: '/mrcp-part-2'");
});

it('leaves out the free demo answer when the exam has no demo MCQs', function () {
    $this->get('/mrcp-part-2')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('ExamPage')
            ->where('name', 'MRCP Part 2')
            ->where('demo', 0)
            ->where('sample', null)
            ->where('faq', fn ($faq) => collect($faq)->doesntContain(fn ($item) => str_contains($item['q'], 'for free'))));
});

it('answers 404 for an unknown exam page or an inactive Qbank', function () {
    $this->get('/mrcp-part-3')->assertNotFound();
    Qbank::where('slug', 'qbank-2')->update(['is_active' => false]);
    $this->get('/mrcp-part-2')->assertNotFound();
    expect($this->get('/sitemap.xml')->getContent())->not->toContain(route('exam-page', 'mrcp-part-2'));
});
