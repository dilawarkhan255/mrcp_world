<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Qbank;
use App\Models\Question;
use App\Models\User;
use App\Services\MockExams;
use App\Services\PerformanceService;
use App\Services\PracticeService;
use App\Services\ReviewService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function mockQuestion(Exam $exam, Category $category, array $overrides = []): Question
{
    return Question::create(array_merge([
        'exam_id' => $exam->id, 'category_id' => $category->id, 'code' => fake()->unique()->bothify('M-########'),
        'body' => 'Mock question text', 'options' => ['A' => 'First option', 'B' => 'Second option'],
        'correct_option' => 'A', 'explanation' => 'Mock explanation', 'is_published' => true,
    ], $overrides));
}

beforeEach(function () {
    $this->exam = Exam::factory()->create();
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => 'general']);
    $this->user = User::factory()->create();
});

it('starts a timed mock that only counts published questions', function () {
    mockQuestion($this->exam, $this->category);
    mockQuestion($this->exam, $this->category, ['is_published' => false]);
    Carbon::setTestNow('2026-10-21 10:00:00');
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id])
        ->post('/questions/mocks', ['agree' => 1, 'count' => 5, 'minutes' => 10])->assertRedirect();
    $session = PracticeSession::firstOrFail();
    expect($session->mode)->toBe(PracticeSession::MODE_MOCK)
        ->and($session->total_questions)->toBe(1)
        ->and($session->duration_seconds)->toBe(600)
        ->and($session->expires_at?->toDateTimeString())->toBe('2026-10-21 10:10:00');
});

it('closes the mock on the server when the countdown reaches zero', function () {
    mockQuestion($this->exam, $this->category);
    Carbon::setTestNow('2026-10-21 10:00:00');
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id])
        ->post('/questions/mocks', ['agree' => 1, 'count' => 5, 'minutes' => 10])->assertRedirect();
    $session = PracticeSession::firstOrFail();
    Carbon::setTestNow('2026-10-21 10:11:00');
    $this->post('/questions/mocks/'.$session->id.'/answer/1', ['option' => 'A'])->assertSessionHasErrors('option');
    $this->get('/questions/mocks/'.$session->id)->assertInertia(fn (Assert $page) => $page->where('session.completed_at', fn ($value) => $value !== null));
    $session->refresh();
    expect($session->completed_at)->not->toBeNull()->and($session->answered_count)->toBe(0)->and($session->correct_count)->toBe(0);
});

it('keeps the correct answer hidden until the mock is closed', function () {
    mockQuestion($this->exam, $this->category);
    mockQuestion($this->exam, $this->category);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 5, 'minutes' => 10])->assertRedirect();
    $session = PracticeSession::firstOrFail();
    $url = '/questions/mocks/'.$session->id;
    $this->get($url)->assertInertia(fn (Assert $page) => $page->missing('question.result')->where('question.body', 'Mock question text'));
    $this->post($url.'/answer/1', ['option' => 'A'])->assertRedirect();
    $this->get($url.'?position=1')->assertInertia(fn (Assert $page) => $page->missing('question.result')->where('session.answered_count', 1));
    $this->post($url.'/finish')->assertRedirect();
    $this->get($url.'?position=1')->assertInertia(fn (Assert $page) => $page
        ->has('question.result', fn (Assert $result) => $result->where('is_correct', true)->where('correct_option', 'A')->where('explanation', 'Mock explanation')->etc())
        ->where('session.correct_count', 1)
    );
});

it('rejects answers outside the allowed options and closes on request', function () {
    mockQuestion($this->exam, $this->category);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 5, 'minutes' => 10])->assertRedirect();
    $session = PracticeSession::firstOrFail();
    $url = '/questions/mocks/'.$session->id;
    $this->post($url.'/answer/1', ['option' => 'E'])->assertSessionHasErrors('option');
    $this->post($url.'/finish')->assertRedirect();
    expect($session->fresh()->completed_at)->not->toBeNull();
});

it('validates the mock limits and lists the attempts of the selected exam', function () {
    mockQuestion($this->exam, $this->category);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 0, 'minutes' => 10])->assertSessionHasErrors('count');
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 10, 'minutes' => 500])->assertSessionHasErrors('minutes');
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 10, 'minutes' => 30])->assertRedirect();
    $this->getJson('/questions/mocks/data?draw=1&start=0&length=10')->assertOk()
        ->assertJsonPath('recordsTotal', 1)->assertJsonPath('data.0.kind', 'Mock')->assertJsonPath('data.0.status', 'In progress');
    $this->get('/questions/mocks')->assertInertia(fn (Assert $page) => $page
        ->missing('attempts')
        ->where('presets.0.title', 'Quick check')
        ->where('limits.maxMinutes', 180)
    );
});

it('prevents students from opening or answering another student mock', function () {
    mockQuestion($this->exam, $this->category);
    $owner = User::factory()->create();
    $session = app(PracticeService::class)->start($owner, $this->exam, 1, null, null, PracticeSession::MODE_MOCK, 600);
    $this->actingAs(User::factory()->create());
    $this->get('/questions/mocks/'.$session->id)->assertForbidden();
    $this->post('/questions/mocks/'.$session->id.'/answer/1', ['option' => 'A'])->assertForbidden();
    $this->post('/questions/mocks/'.$session->id.'/finish')->assertForbidden();
});

it('spreads a mock over the subjects instead of taking consecutive questions', function () {
    $subjects = [$this->category];
    foreach (['b', 'c', 'd'] as $slug) {
        $subjects[] = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => $slug]);
    }
    // Uploaded subject by subject: consecutive ids belong to one subject.
    foreach ($subjects as $subject) {
        foreach (range(1, 10) as $i) {
            mockQuestion($this->exam, $subject);
        }
    }
    foreach (range(1, 5) as $attempt) {
        $session = app(PracticeService::class)->start($this->user, $this->exam, 20, null, null, PracticeSession::MODE_MOCK, 1200);
        $perSubject = Question::whereIn('id', $session->items()->pluck('question_id'))->get()->countBy('category_id');
        expect($perSubject->count())->toBe(4)->and($perSubject->values()->all())->each->toBe(5);
    }
});

it('takes the questions a student has not answered first within each subject', function () {
    $other = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => 'other']);
    $seen = [mockQuestion($this->exam, $this->category), mockQuestion($this->exam, $this->category)];
    $fresh = [mockQuestion($this->exam, $this->category)->id, mockQuestion($this->exam, $this->category)->id];
    foreach (range(1, 4) as $i) {
        mockQuestion($this->exam, $other);
    }
    $practice = app(PracticeService::class);
    $old = $practice->startFromQuestions($this->user, $this->exam, array_map(fn ($question) => $question->id, $seen));
    $practice->answer($old, 1, 'A');
    $practice->answer($old, 2, 'A');

    $mock = $practice->start($this->user, $this->exam, 4, null, null, PracticeSession::MODE_MOCK, 600);
    $ids = $mock->items()->pluck('question_id');
    expect($ids->intersect($fresh)->count())->toBe(2)
        ->and($ids->intersect(array_map(fn ($question) => $question->id, $seen))->count())->toBe(0);
});

it('keeps normal practice sessions on the indexed random starting point', function () {
    foreach (range(1, 6) as $i) {
        mockQuestion($this->exam, $this->category);
    }
    $session = app(PracticeService::class)->start($this->user, $this->exam, 3, null, null);
    $ids = $session->items()->orderBy('position')->pluck('question_id')->all();
    $sorted = $ids;
    sort($sorted);
    // Consecutive ids from a random point (wrapping round), in id order.
    expect($session->mode)->toBe(PracticeSession::MODE_PRACTICE)->and(count($ids))->toBe(3);
    expect($ids === $sorted || $ids[0] > $ids[2])->toBeTrue();
});

it('splits a full exam into two papers from the blueprint with no question repeated', function () {
    // The clock is set first, so the access granted below has already started at that time.
    Carbon::setTestNow('2026-12-26 09:00:00');
    $qbank = Qbank::create(['name' => 'MRCP Part 1', 'slug' => 'qbank-1', 'is_active' => true]);
    $this->exam->update(['qbank_id' => $qbank->id]);
    grantAccess($this->user, $qbank);
    $cardiology = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $renal = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Nephrology', 'slug' => 'nephrology']);
    foreach (range(1, 12) as $i) {
        mockQuestion($this->exam, $cardiology);
        mockQuestion($this->exam, $renal);
        mockQuestion($this->exam, $this->category); // A subject outside the blueprint.
    }
    config([
        'student.mocks.full_exam.questions_per_paper' => 5,
        'student.mocks.full_exam.minutes_per_paper' => 60,
        'student.mocks.full_exam.blueprints.qbank-1' => ['Cardiology' => 6, 'Nephrology' => 4],
    ]);

    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id])
        ->post('/questions/mocks/full', ['agree' => 1])->assertRedirect();
    $papers = PracticeSession::orderBy('paper')->get();
    expect($papers)->toHaveCount(2)
        ->and($papers[0]->full_exam_id)->toBe($papers[0]->id)->and($papers[1]->full_exam_id)->toBe($papers[0]->id)
        ->and($papers[0]->expires_at?->toDateTimeString())->toBe('2026-12-26 10:00:00')
        ->and($papers[1]->started_at)->toBeNull()->and($papers[1]->expires_at)->toBeNull();

    $first = $papers[0]->items()->pluck('question_id');
    $second = $papers[1]->items()->pluck('question_id');
    expect($first)->toHaveCount(5)->and($second)->toHaveCount(5)->and($first->intersect($second))->toBeEmpty();
    foreach ([$first, $second] as $ids) {
        $bySubject = Question::whereIn('id', $ids)->get()->countBy('category_id');
        expect($bySubject[$cardiology->id] ?? 0)->toBe(3)->and($bySubject[$renal->id] ?? 0)->toBe(2);
    }
});

it('keeps paper 2 closed until paper 1 is finished and then starts its own timer', function () {
    foreach (range(1, 6) as $i) {
        mockQuestion($this->exam, $this->category);
    }
    config(['student.mocks.full_exam.questions_per_paper' => 3, 'student.mocks.full_exam.minutes_per_paper' => 60]);
    Carbon::setTestNow('2026-12-26 09:00:00');
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id])->post('/questions/mocks/full', ['agree' => 1]);
    [$one, $two] = PracticeSession::orderBy('paper')->get()->all();
    $full = '/questions/mocks/full/'.$one->id;

    // Paper 2 is hidden and cannot be answered or started while paper 1 runs.
    $this->get('/questions/mocks/'.$two->id)->assertRedirect($full);
    $this->post('/questions/mocks/'.$two->id.'/answer/1', ['option' => 'A'])->assertSessionHasErrors('option');
    $this->post($full.'/start/2', ['agree' => 1])->assertSessionHasErrors('paper');
    expect($two->fresh()->started_at)->toBeNull();
    $rows = collect($this->getJson('/questions/mocks/data?draw=1&start=0&length=10')->assertOk()->json('data'))->keyBy('id');
    expect($rows[$two->id]['paper'])->toBe(2)->and($rows[$two->id]['status'])->toBe('Not started')
        ->and($rows[$one->id]['status'])->toBe('In progress');

    // Paper 1 runs out; after a break the student starts paper 2.
    $this->post('/questions/mocks/'.$one->id.'/answer/1', ['option' => 'A'])->assertRedirect();
    Carbon::setTestNow('2026-12-26 10:01:00');
    $this->get($full)->assertInertia(fn (Assert $page) => $page->component('questions/FullExam')
        ->where('fullExam.papers.0.status', 'closed')->where('fullExam.papers.1.status', 'waiting')
        ->where('fullExam.correct', 1)->where('fullExam.total', 3)->where('fullExam.percent', 33)
        ->where('fullExam.papers.0.minutes_used', 60));
    Carbon::setTestNow('2026-12-26 10:30:00');
    $this->post($full.'/start/2', ['agree' => 1])->assertRedirect('/questions/mocks/'.$two->id);
    $two->refresh();
    expect($two->started_at?->toDateTimeString())->toBe('2026-12-26 10:30:00')
        ->and($two->expires_at?->toDateTimeString())->toBe('2026-12-26 11:30:00');
    $this->get('/questions/mocks/'.$two->id)->assertInertia(fn (Assert $page) => $page->component('questions/Mock')
        ->where('fullExam.paper', 2)->missing('question.result'));
});

it('shows the full exam result per paper and subject and reviews the wrong answers', function () {
    foreach (range(1, 4) as $i) {
        mockQuestion($this->exam, $this->category);
    }
    config(['student.mocks.full_exam.questions_per_paper' => 2]);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id])->post('/questions/mocks/full', ['agree' => 1]);
    [$one, $two] = PracticeSession::orderBy('paper')->get()->all();
    $full = '/questions/mocks/full/'.$one->id;
    $this->post('/questions/mocks/'.$one->id.'/answer/1', ['option' => 'A']);
    $this->post('/questions/mocks/'.$one->id.'/answer/2', ['option' => 'B']);
    $this->post($full.'/start/2', ['agree' => 1]);
    $this->post('/questions/mocks/'.$two->id.'/answer/1', ['option' => 'B']);
    $this->post('/questions/mocks/'.$two->id.'/finish')->assertRedirect($full);

    $this->get($full)->assertInertia(fn (Assert $page) => $page
        ->where('fullExam.finished', true)->where('fullExam.correct', 1)->where('fullExam.total', 4)->where('fullExam.percent', 25)
        ->where('fullExam.papers.0.percent', 50)->where('fullExam.papers.1.percent', 0)
        ->where('fullExam.subjects.0.total', 4)->where('fullExam.subjects.0.correct', 1)
        ->where('fullExam.wrong_count', 2)->missing('fullExam.wrong_ids'));

    $this->post($full.'/review')->assertRedirect();
    $review = PracticeSession::where('mode', PracticeSession::MODE_REVIEW)->firstOrFail();
    expect($review->total_questions)->toBe(2);
});

it('keeps another student out of a full exam', function () {
    foreach (range(1, 4) as $i) {
        mockQuestion($this->exam, $this->category);
    }
    config(['student.mocks.full_exam.questions_per_paper' => 2]);
    $first = app(MockExams::class)->start($this->user, $this->exam);
    $this->actingAs(User::factory()->create());
    $this->get('/questions/mocks/full/'.$first->id)->assertForbidden();
    $this->post('/questions/mocks/full/'.$first->id.'/start/2', ['agree' => 1])->assertForbidden();
    $this->post('/questions/mocks/full/'.$first->id.'/review')->assertForbidden();
});

it('needs a subscription to the Qbank for mocks and the full exam', function () {
    $qbank = Qbank::create(['name' => 'MRCP Part 1', 'slug' => 'qbank-1', 'is_active' => true]);
    $this->exam->update(['qbank_id' => $qbank->id]);
    mockQuestion($this->exam, $this->category);
    mockQuestion($this->exam, $this->category);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->get('/questions/mocks')->assertRedirect('/subscription');
    $this->post('/questions/mocks/full', ['agree' => 1])->assertRedirect('/subscription');
    expect(PracticeSession::count())->toBe(0);

    grantAccess($this->user, $qbank);
    $this->get('/questions/mocks')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('presets.2.title', 'Half-day mock')->where('fullExam.questions', 100)->where('fullExam.minutes', 180));
    // Two published MCQs cannot fill two papers of 100: refused (audit 2026-12-31).
    $this->post('/questions/mocks/full', ['agree' => 1])->assertSessionHasErrors('count');
    expect(PracticeSession::count())->toBe(0);

    config(['student.mocks.full_exam.questions_per_paper' => 1]);
    $this->post('/questions/mocks/full', ['agree' => 1])->assertRedirect();
    expect(PracticeSession::count())->toBe(2);
});

it('starts a full exam only when both papers can be full, and says why on the page', function () {
    config(['student.mocks.full_exam.questions_per_paper' => 3]);
    foreach (range(1, 5) as $index) {
        mockQuestion($this->exam, $this->category);
    }
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks/full', ['agree' => 1])->assertSessionHasErrors(['count' => 'There are not enough published questions for a full exam yet: it needs 6.']);
    mockQuestion($this->exam, $this->category);
    $this->post('/questions/mocks/full', ['agree' => 1])->assertRedirect();
    expect(PracticeSession::whereNotNull('full_exam_id')->count())->toBe(2);

    $vue = (string) file_get_contents(resource_path('js/pages/questions/Mocks.vue'));
    expect($vue)->toContain('canStartFull')->toContain('A full exam needs')->toContain('preset.questions > availableQuestions');
});

it('never tells mid-mock whether an answer was right: score, tables, dashboard, performance, review and readiness (2027-01-01)', function () {
    mockQuestion($this->exam, $this->category);
    mockQuestion($this->exam, $this->category); // two, so one answer leaves the mock running
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 5, 'minutes' => 10])->assertRedirect();
    $session = PracticeSession::firstOrFail();
    $url = '/questions/mocks/'.$session->id;
    $this->post($url.'/answer/1', ['option' => 'B'])->assertRedirect(); // wrong
    expect($session->fresh()->completed_at)->toBeNull();
    $table = '?draw=1&start=0&length=10&order[0][column]=0&order[0][dir]=desc&columns[0][data]=id&columns[0][name]=id&columns[0][orderable]=true';

    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('session.correct_count', null)->where('session.answered_count', 1));
    $this->get('/questions/sessions/'.$session->id)->assertRedirect(route('mocks.show', $session));
    foreach (['/questions/sessions/data', '/questions/mocks/data'] as $endpoint) {
        $row = $this->getJson($endpoint.$table)->assertOk()->json('data.0');
        expect($row['correct_count'])->toBeNull()->and($row['score'])->toBeNull()->and($row['accuracy'])->toBeNull();
    }
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('stats.answered', 0)->where('stats.correct', 0));
    expect(app(ReviewService::class)->queueCount($this->user->id, $this->exam->id))->toBe(0)
        ->and(app(ReviewService::class)->wrongCounts($this->user->id, $this->exam->id))->toBe([])
        ->and(app(PerformanceService::class)->summary($this->user->id, $this->exam->id)['answered'])->toBe(0)
        ->and(app(PerformanceService::class)->categoryBreakdown($this->user->id, $this->exam->id))->toBe([])
        ->and(app(PerformanceService::class)->weakestQuestions($this->user->id, $this->exam->id))->toBe([]);

    $this->post($url.'/finish')->assertRedirect();
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('session.correct_count', 0));
    expect($this->getJson('/questions/mocks/data'.$table)->json('data.0.score'))->toBe(0)
        ->and(app(ReviewService::class)->queueCount($this->user->id, $this->exam->id))->toBe(1)
        ->and(app(PerformanceService::class)->summary($this->user->id, $this->exam->id)['answered'])->toBe(1);
});

it('takes no answer once the mock is closed, though the answers are shown then (2027-01-01)', function () {
    mockQuestion($this->exam, $this->category);
    mockQuestion($this->exam, $this->category);
    $this->actingAs($this->user)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/mocks', ['agree' => 1, 'count' => 2, 'minutes' => 30]);
    $session = PracticeSession::firstOrFail();
    $this->post('/questions/mocks/'.$session->id.'/answer/1', ['option' => 'B']);
    $this->post('/questions/mocks/'.$session->id.'/finish');

    $this->post('/questions/mocks/'.$session->id.'/answer/2', ['option' => 'A'])->assertSessionHasErrors('option');
    $session->refresh();
    expect($session->answered_count)->toBe(1)->and($session->correct_count)->toBe(0);
});
