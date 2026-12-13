<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use Database\Seeders\ExamSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(ExamSeeder::class);
});

it('shows the About us page with real totals, the exams and the contact email', function () {
    config(['legal.email' => 'hello@example.test']);
    $exam = Exam::where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    $category = Category::create(['exam_id' => $exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    Question::create(['exam_id' => $exam->contentId(), 'category_id' => $category->id, 'code' => 'ABOUT-1', 'is_published' => true,
        'body' => 'Case', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Because.']);

    $this->get('/about')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Legal/About')
            ->where('stats.questions', 1)
            ->where('exams.0.name', $exam->name)
            ->where('exams.0.questions', 1)
            ->where('email', 'hello@example.test'));

    // Text for search engines in the first HTML, an indexable page in the sitemap.

    $html = $this->get('/about')->getContent();
    expect($html)->toContain('is an online question bank for the MRCP Part 1 and MRCP Part 2')
        ->toContain('1 MCQs with full explanations')
        ->toContain('<title inertia>About us - ')
        ->toContain('index, follow');
    expect($this->get('/sitemap.xml')->getContent())->toContain(route('about'));
    expect(file_get_contents(resource_path('js/content/public-nav.ts')))->toContain("{ label: 'About us', href: '/about' }");
});
