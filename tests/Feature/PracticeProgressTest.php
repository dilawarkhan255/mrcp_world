<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Services\PracticeService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->exam = Exam::factory()->create(['is_active' => true]);
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $this->user = User::factory()->create();
    $this->questions = collect(range(1, 4))->map(fn (int $n) => Question::create([
        'exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'PRG-'.$n, 'body' => 'Case '.$n,
        'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true,
    ]));
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
});

function practiseSubject(array $extra = []): PracticeSession
{
    test()->post('/questions/sessions', ['count' => 4, 'category_id' => test()->category->id, 'source' => 'main', ...$extra])->assertRedirect();

    return PracticeSession::latest('id')->firstOrFail();
}

it('continues the unfinished session of a subject with the answers already given', function () {
    $first = practiseSubject();
    app(PracticeService::class)->answer($first, 1, 'A');
    app(PracticeService::class)->answer($first, 2, 'B');

    $this->post('/questions/sessions', ['count' => 4, 'category_id' => $this->category->id, 'source' => 'main'])
        ->assertRedirect(route('practice.show', $first));

    expect(PracticeSession::count())->toBe(1)
        ->and($first->fresh()->answered_count)->toBe(2);
});

it('starts again when asked, with the questions not yet answered first', function () {
    $first = practiseSubject();
    $answered = [];
    foreach ([1, 2, 3] as $position) {
        app(PracticeService::class)->answer($first, $position, 'A');
        $answered[] = (int) $first->items()->where('position', $position)->value('question_id');
    }

    $second = practiseSubject(['restart' => true]);
    $order = $second->items()->orderBy('position')->pluck('question_id')->map(fn ($id) => (int) $id)->all();

    expect($second->id)->not->toBe($first->id)
        ->and($order)->toHaveCount(4)
        ->and($order[0])->not->toBeIn($answered)
        ->and(array_slice($order, 1))->toEqualCanonicalizing($answered);
});

it('gives a mixed session the questions not yet answered before the others', function () {
    $first = app(PracticeService::class)->start($this->user, $this->exam, 2, null, null, source: PracticeService::SOURCE_MAIN);
    app(PracticeService::class)->answer($first, 1, 'A');
    app(PracticeService::class)->answer($first, 2, 'A');
    $seen = $first->items()->pluck('question_id')->map(fn ($id) => (int) $id)->all();

    $next = app(PracticeService::class)->start($this->user, $this->exam, 2, null, null, source: PracticeService::SOURCE_MAIN);

    expect($next->items()->pluck('question_id')->map(fn ($id) => (int) $id)->all())->not->toContain(...$seen);
});

it('shows how far the student is through each subject and paper, and what to continue', function () {
    $paper = PastPaper::create(['exam_id' => $this->exam->id, 'title' => 'Paper 1', 'slug' => 'paper-1', 'year' => 2024, 'is_published' => true]);
    Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'past_paper_id' => $paper->id, 'code' => 'PRG-P',
        'body' => 'Paper case', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    $session = practiseSubject();
    app(PracticeService::class)->answer($session, 1, 'A');

    $this->get('/questions/bank')->assertInertia(fn (Assert $page) => $page
        ->where('categories.data.0.questions_count', 4)
        ->where("progress.{$this->category->id}.answered", 1)
        ->where("progress.{$this->category->id}.open_session", $session->id));

    $this->post('/questions/sessions', ['count' => 1, 'past_paper_id' => $paper->id])->assertRedirect();
    $paperSession = PracticeSession::latest('id')->firstOrFail();
    $this->get('/questions/past-papers')->assertInertia(fn (Assert $page) => $page
        ->where("paperProgress.{$paper->id}.answered", 0)
        ->where("paperProgress.{$paper->id}.open_session", $paperSession->id));
});

it('shows on the dashboard how much of each bank is done and the session to continue', function () {
    $session = practiseSubject();
    app(PracticeService::class)->answer($session, 1, 'A');
    app(PracticeService::class)->answer($session, 2, 'B');

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('coverage.main.answered', 2)
        ->where('coverage.main.total', 4)
        ->where('resume.id', $session->id)
        ->where('resume.title', 'Cardiology')
        ->where('resume.answered', 2));
});

it('lists only the subjects that have questions in that bank', function () {
    Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Empty subject', 'slug' => 'empty-subject']);

    $this->get('/questions/bank')->assertInertia(fn (Assert $page) => $page
        ->has('categories.data', 1)
        ->where('categories.data.0.name', 'Cardiology'));
    $this->get('/questions/past-papers')->assertInertia(fn (Assert $page) => $page->has('subjects.data', 0));
});
