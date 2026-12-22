<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Plan;
use App\Models\Question;
use App\Support\StudentNavigation;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class]);
    $this->exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
});

it('reads the home page data from the cache, and shows an admin change at once', function () {
    $this->get('/')->assertOk();
    DB::enableQueryLog();
    $this->get('/')->assertOk();
    $cached = count(DB::getQueryLog());
    DB::flushQueryLog();
    expect($cached)->toBeLessThan(15);

    // A new price is on the page straight away.
    $plan = Plan::where('qbank_id', $this->exam->qbank_id)->orderBy('duration_days')->firstOrFail();
    $plan->update(['price' => '9.50']);
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('plans', fn ($groups) => collect($groups)
        ->flatMap(fn ($group) => $group['plans'])->contains(fn ($row) => $row['price'] === '£9.50')));
});

it('caches the sidebar subjects and refreshes them when an MCQ is published', function () {
    $category = Category::create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $question = Question::create(['exam_id' => $this->exam->id, 'category_id' => $category->id, 'code' => 'PC-1', 'body' => 'Q',
        'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Because.', 'is_published' => false]);
    $subjects = fn (): array => collect(StudentNavigation::for($this->exam))->firstWhere('subjects', true)['children'];

    expect(collect($subjects())->where('subject', true))->toBeEmpty();
    DB::enableQueryLog();
    $subjects();
    expect(DB::getQueryLog())->toHaveCount(0);
    DB::disableQueryLog();

    $question->update(['is_published' => true]);
    expect(collect($subjects())->where('subject', true)->pluck('count')->all())->toBe([1]);
});
