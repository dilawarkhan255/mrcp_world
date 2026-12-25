<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\LlmsTxtController;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\User;
use App\Support\ExamPage;
use App\Support\PublicCache;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
    $this->category = Category::create(['exam_id' => $this->exam->id, 'name' => 'Neurology', 'slug' => 'neurology']);
});

function kindsPaper(Exam $exam, string $title, ?int $year, int $questions = 1, bool $published = true): PastPaper
{
    $paper = PastPaper::create(['exam_id' => $exam->id, 'title' => $title, 'slug' => str($title)->slug().'-'.fake()->unique()->numberBetween(1, 99999), 'year' => $year, 'is_published' => $published]);
    for ($i = 0; $i < $questions; $i++) {
        Question::create(['exam_id' => $exam->id, 'category_id' => Category::where('exam_id', $exam->id)->value('id'), 'past_paper_id' => $paper->id, 'code' => 'K-'.$paper->id.'-'.$i, 'is_published' => true,
            'body' => 'Question text for an automated test', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A']);
    }

    return $paper;
}

it('tells real dated papers from subject sets and never takes a placeholder year', function () {
    $dated = new PastPaper(['title' => 'MRCP 2 November 2026 past paper', 'year' => 2026]);
    $byTitle = new PastPaper(['title' => 'MRCP 1 September 2026 past paper', 'year' => 1900]);
    $set = new PastPaper(['title' => '07-Heamatology and oncology pastpapers', 'year' => 1900]);
    $placeholder = new PastPaper(['title' => '01-Gastroenterology and Hepatology pastpaper', 'year' => 2000]);

    expect($dated->isDated())->toBeTrue()->and($dated->realYear())->toBe(2026)
        ->and($byTitle->isDated())->toBeTrue()->and($byTitle->realYear())->toBe(2026)
        ->and($set->isDated())->toBeFalse()->and($set->realYear())->toBeNull()
        ->and($placeholder->realYear())->toBeNull()
        ->and($set->displayTitle())->toBe('Haematology and oncology')
        ->and((new PastPaper(['title' => '11-Opthalmology pastpapers', 'year' => 1900]))->displayTitle())->toBe('Ophthalmology')
        ->and($dated->displayTitle())->toBe('MRCP 2 November 2026 past paper');
});

it('lists dated papers apart from subject sets, with clean titles, no placeholder years and no empty papers', function () {
    $dated = kindsPaper($this->exam, 'MRCP 1 September 2026 past paper', 1900, 2);
    $neuro = kindsPaper($this->exam, '02-Neurology pastpapers', 1900);
    $haem = kindsPaper($this->exam, '07-Heamatology and oncology pastpapers', 1900);
    kindsPaper($this->exam, '01-Gastroenterology and Hepatology pastpaper', 2000, 0);
    kindsPaper($this->exam, 'Draft paper 2025', 2025, 1, published: false);

    $student = User::factory()->create();
    $student->assignRole('student');
    grantAccess($student, $this->exam->qbank_id);
    $this->actingAs($student)->withSession(['exam_id' => $this->exam->id])->get('/questions/past-papers')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('questions/Papers')
            ->has('papers', 1)
            ->where('papers.0.id', $dated->id)->where('papers.0.year', 2026)->where('papers.0.questions_count', 2)
            ->has('sets', 2)
            ->where('sets.0.id', $neuro->id)->where('sets.0.title', 'Neurology')->where('sets.0.year', null)
            ->where('sets.1.id', $haem->id)->where('sets.1.title', 'Haematology and oncology'));

    // Nothing stored changed.
    expect($haem->fresh()->title)->toBe('07-Heamatology and oncology pastpapers')->and($haem->fresh()->year)->toBe(1900)
        ->and(Question::where('past_paper_id', $haem->id)->count())->toBe(1);
});

it('counts only dated papers as past papers on the public pages, and the rest as subject sets', function () {
    kindsPaper($this->exam, 'MRCP 1 September 2026 past paper', 2026);
    kindsPaper($this->exam, '02-Neurology pastpapers', 1900);
    kindsPaper($this->exam, '03-Rheumatology pastpapers', 1900);
    kindsPaper($this->exam, '01-Gastroenterology and Hepatology pastpaper', 2000, 0);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'MAIN-1', 'is_published' => true,
        'body' => 'Question text for an automated test', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A']);
    PublicCache::flush();

    expect(PastPaper::counts([$this->exam->id]))->toBe(['papers' => 1, 'sets' => 2])
        ->and(LandingController::totals())->toMatchArray(['papers' => 1, 'sets' => 2]);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('stats.papers', 1)->where('stats.sets', 2)
        ->where('exams.0.paper_count', 1)->where('exams.0.set_count', 2));

    $stats = ExamPage::data('mrcp-part-1')['stats'] ?? [];
    expect($stats['papers'] ?? null)->toBe(1)->and($stats['sets'] ?? null)->toBe(2);

    expect(LlmsTxtController::text())->toContain('- 1 dated past paper')->toContain('- 2 subject sets of past paper MCQs')
        ->not->toContain('past papers of MCQs');
});
