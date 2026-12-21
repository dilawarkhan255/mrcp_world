<?php

use App\Models\Category;
use App\Models\Challenge;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PracticeService;
use App\Services\ReadinessService;
use App\Services\SubscriptionService;
use Database\Seeders\ExamSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed([ExamSeeder::class, PlanSeeder::class, RoleSeeder::class]);
    $this->exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
    $this->category = Category::create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    foreach (range(1, 12) as $n) {
        Question::create(['exam_id' => $this->exam->id, 'category_id' => $this->category->id, 'code' => 'CH-'.$n, 'body' => 'Question '.$n,
            'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'explanation' => 'Because.', 'is_published' => true]);
    }
});

/** A student with a running subscription to the exam's Qbank. */
function subscriber(Exam $exam): User
{
    $user = User::factory()->create();
    $user->assignRole('student');
    $subscription = Subscription::create(['user_id' => $user->id, 'qbank_id' => $exam->qbank_id, 'status' => Subscription::STATUS_PENDING, 'amount' => '8.00', 'currency' => 'GBP']);
    app(SubscriptionService::class)->activate($subscription, null, 30);

    return $user;
}

it('makes a challenge of ten MCQs that friends answer in their own session, with a scoreboard', function () {
    $sara = subscriber($this->exam);
    $sara->update(['name' => 'Dr Sara Khan']);
    $this->actingAs($sara)->withSession(['exam_id' => $this->exam->id])->post('/challenges')->assertRedirect();
    $challenge = Challenge::firstOrFail();
    expect($challenge->question_ids)->toHaveCount(10)->and(strlen($challenge->token))->toBe(20);
    $saraSession = PracticeSession::where('user_id', $sara->id)->firstOrFail();
    app(PracticeService::class)->answer($saraSession, 1, 'A');

    // A friend with the same Qbank takes it: the same MCQs, in their own session, once.
    $ali = subscriber($this->exam);
    $ali->update(['name' => 'Ali Raza']);
    $this->actingAs($ali)->get('/challenges/'.$challenge->token)->assertInertia(fn (Assert $page) => $page
        ->component('challenges/Show')->where('canTake', true)->where('session', null)->where('challenge.by', 'Sara')->has('scoreboard', 1));
    $this->post('/challenges/'.$challenge->token.'/take')->assertRedirect();
    $this->post('/challenges/'.$challenge->token.'/take')->assertRedirect();
    $aliSession = PracticeSession::where('user_id', $ali->id)->sole();
    expect($aliSession->items()->orderBy('question_id')->pluck('question_id')->all())->toBe($challenge->question_ids);

    // The scoreboard: first names, best score first; the practice screen links back.
    $this->get('/challenges/'.$challenge->token)->assertInertia(fn (Assert $page) => $page
        ->where('scoreboard.0.name', 'Sara')->where('scoreboard.0.correct', 1)->where('scoreboard.1.name', 'Ali')->where('scoreboard.1.me', true));
    $this->get('/questions/sessions/'.$aliSession->id)->assertInertia(fn (Assert $page) => $page->where('challenge', $challenge->token));
    $this->get('/challenges')->assertInertia(fn (Assert $page) => $page->where('challenges.0.by', 'Sara')->where('challenges.0.players', 2));
});

it('does not let a student of another Qbank take a challenge', function () {
    $sara = subscriber($this->exam);
    $this->actingAs($sara)->withSession(['exam_id' => $this->exam->id])->post('/challenges');
    $challenge = Challenge::firstOrFail();
    $other = subscriber(Exam::where('slug', 'mrcp-part-2-written')->firstOrFail());
    $this->actingAs($other)->get('/challenges/'.$challenge->token)->assertInertia(fn (Assert $page) => $page->where('canTake', false));
    $this->post('/challenges/'.$challenge->token.'/take')->assertSessionHasErrors('challenge');
    expect(PracticeSession::where('user_id', $other->id)->exists())->toBeFalse();
});

it('scores exam readiness from accuracy and coverage only after enough answers', function () {
    $student = subscriber($this->exam);
    $readiness = app(ReadinessService::class);
    expect($readiness->forStudent($student->id, $this->exam->id))->toMatchArray(['ready' => false, 'score' => null, 'answered' => 0, 'needed' => 20]);

    // 20 answers over the 12 MCQs (all of this small subject covered), 15 right: 75% accuracy × full coverage.
    $ids = Question::orderBy('id')->pluck('id')->all();
    $session = app(PracticeService::class)->startFromQuestions($student, $this->exam, $ids);
    foreach (range(1, 12) as $position) {
        app(PracticeService::class)->answer($session, $position, $position <= 9 ? 'A' : 'B');
    }
    $again = app(PracticeService::class)->startFromQuestions($student, $this->exam, array_slice($ids, 0, 8));
    foreach (range(1, 8) as $position) {
        app(PracticeService::class)->answer($again, $position, $position <= 6 ? 'A' : 'B');
    }
    $result = $readiness->forStudent($student->id, $this->exam->id);
    expect($result['ready'])->toBeTrue()->and($result['score'])->toBe(75)->and($result['band'])->toBe('Exam ready')
        ->and($result['subjects'][0])->toMatchArray(['name' => 'Cardiology', 'answered' => 12, 'accuracy' => 75]);

    $this->actingAs($student)->withSession(['exam_id' => $this->exam->id])->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('readiness.score', 75));
    $this->get('/questions/performance')->assertInertia(fn (Assert $page) => $page->where('readiness.band', 'Exam ready'));
    expect(ReadinessService::band(10))->toBe('Getting started')->and(ReadinessService::band(65))->toBe('Nearly there');
});

it('shows "updated for current guidance" with the answer only', function () {
    $student = subscriber($this->exam);
    $question = Question::orderBy('id')->firstOrFail();
    $question->update(['guideline_updated_at' => '2026-12-01', 'guideline_note' => 'Checked against NICE NG196']);
    $session = app(PracticeService::class)->startFromQuestions($student, $this->exam, [$question->id]);

    $before = app(PracticeService::class)->question($session, 1, $student);
    expect($before)->not->toHaveKey('result');
    app(PracticeService::class)->answer($session, 1, 'A');
    $after = app(PracticeService::class)->question($session->refresh(), 1, $student);
    expect($after['result']['guideline_update'])->toBe(['date' => 'December 2026', 'note' => 'Checked against NICE NG196']);
    expect(file_get_contents(resource_path('js/components/practice/AnswerReveal.vue')))->toContain('Updated for current guidance')->toContain('<ListenButton');
});

it('has the lab values page, the listen button on chapters and the slim countdown', function () {
    $student = subscriber($this->exam);
    $this->actingAs($student)->get('/lab-values')->assertOk()->assertInertia(fn (Assert $page) => $page->component('LabValues'));
    expect(file_get_contents(resource_path('js/components/practice/LabValues.vue')))->toContain('<Dialog')->toContain('<LabValuesBrowser')
        ->and(file_get_contents(resource_path('js/pages/textbooks/Show.vue')))->toContain('<ListenButton')
        ->and(file_get_contents(resource_path('js/pages/Dashboard.vue')))->toContain('<ExamCountdown :exam-date');
});
