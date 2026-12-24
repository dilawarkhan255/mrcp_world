<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Qbank;
use App\Models\Question;
use App\Support\McqOfTheDay;
use App\Support\PublicCache;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class]);
    $this->exam = Exam::where('qbank_id', Qbank::where('slug', 'qbank-1')->value('id'))->where('is_active', true)->orderBy('sort_order')->orderBy('id')->firstOrFail();
    $this->category = Category::create(['exam_id' => $this->exam->contentId(), 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $this->mcq = fn (string $code, array $extra = []): Question => Question::create([
        'exam_id' => $this->exam->contentId(), 'category_id' => $this->category->id, 'code' => $code, 'is_published' => true,
        'body' => 'A patient with '.$code.' has chest pain.', 'options' => ['A' => 'Aspirin', 'B' => 'Warfarin'], 'correct_option' => 'A',
        'explanation' => 'Aspirin first for '.$code.'.', ...$extra,
    ]);
});

it('shows one free MCQ of the main bank a day, with its answer in the first HTML', function () {
    ($this->mcq)('M1');
    $this->get('/mrcp-part-1/mcq-of-the-day')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('McqOfTheDay')
            ->where('name', 'MRCP Part 1')
            ->where('date', Carbon::now('Europe/London')->toDateString())
            ->where('question.correct_option', 'A')
            ->where('question.subject', 'Cardiology')
            ->where('other', null));

    $html = $this->get('/mrcp-part-1/mcq-of-the-day')->getContent();
    expect($html)->toContain('<title inertia>MRCP Part 1 MCQ of the Day (Free) | ')
        ->toContain('index, follow')
        ->toContain('"@type":"Quiz"')
        ->toContain('<h1>MRCP Part 1 MCQ of the day</h1>')
        ->toContain('Answer: A. Aspirin')
        ->toContain('Aspirin first for M1.');

    $this->get('/sitemap.xml')->assertSee(route('mcq-of-the-day', 'mrcp-part-1'), false);
    $this->get('/mrcp-part-2/mcq-of-the-day')->assertNotFound(); // no MRCP 2 MCQs here
});

it('takes every MCQ of the main bank once before any comes again, and never a draft, a past paper MCQ or one without an explanation', function () {
    foreach (['M1', 'M2', 'M3', 'M4', 'M5', 'M6'] as $code) {
        ($this->mcq)($code);
    }
    ($this->mcq)('DRAFT', ['is_published' => false]);
    ($this->mcq)('NOEXP', ['explanation' => null]);
    $paper = PastPaper::create(['exam_id' => $this->exam->contentId(), 'title' => 'Paper', 'slug' => 'paper', 'year' => 2025, 'is_published' => true]);
    ($this->mcq)('PAPER', ['past_paper_id' => $paper->id]);

    $seen = [];
    for ($day = 0; $day < 6; $day++) {
        PublicCache::flush();
        request()->attributes->replace([]);
        $data = McqOfTheDay::data('mrcp-part-1', Carbon::parse('2026-12-24')->addDays($day));
        $seen[] = strip_tags((string) $data['question']['body_html']);
    }
    expect(array_unique($seen))->toHaveCount(6)
        ->and(implode(' ', $seen))->not->toContain('DRAFT')->not->toContain('NOEXP')->not->toContain('PAPER');

    // The same day always gives the same MCQ.
    request()->attributes->replace([]);
    PublicCache::flush();
    expect(strip_tags((string) McqOfTheDay::data('mrcp-part-1', Carbon::parse('2026-12-24'))['question']['body_html']))->toBe($seen[0]);
});
