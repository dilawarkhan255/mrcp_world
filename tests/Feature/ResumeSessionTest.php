<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Services\PracticeService;
use App\Support\ResumePrompt;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->first = Exam::factory()->create(['name' => 'MRCP 1', 'is_active' => true, 'sort_order' => 1]);
    $this->second = Exam::factory()->create(['name' => 'MRCP 2', 'is_active' => true, 'sort_order' => 2]);
    $this->category = Category::factory()->create(['exam_id' => $this->second->id, 'name' => 'Nephrology', 'slug' => 'nephrology']);
    foreach (range(1, 4) as $n) {
        Question::create([
            'exam_id' => $this->second->id, 'category_id' => $this->category->id, 'code' => 'RES-'.$n, 'body' => 'Case '.$n,
            'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true,
        ]);
    }
    $this->student = User::factory()->create();
});

/** A started, unfinished session of Nephrology in the second exam, then logged out. */
function leaveUnfinishedSession(): PracticeSession
{
    test()->actingAs(test()->student)->post('/exam', ['exam_id' => test()->second->id])->assertRedirect();
    test()->post('/questions/sessions', ['count' => 4, 'category_id' => test()->category->id, 'source' => 'main'])->assertRedirect();
    $session = PracticeSession::latest('id')->firstOrFail();
    app(PracticeService::class)->answer($session, 1, 'A');
    test()->post('/logout')->assertRedirect('/');

    return $session;
}

it('brings back the exam the student chose and offers the unfinished session after the next login', function () {
    $session = leaveUnfinishedSession();
    expect($this->student->fresh()->last_exam_id)->toBe($this->second->id);

    $this->post('/login', ['email' => $this->student->email, 'password' => 'password'])->assertRedirect();

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('currentExam.id', $this->second->id)
        ->where('resumePrompt.id', $session->id)
        ->where('resumePrompt.title', 'Nephrology')
        ->where('resumePrompt.exam', 'MRCP 2')
        ->where('resumePrompt.answered', 1)
        ->where('resumePrompt.total', 4)
        ->where('resumePrompt.href', '/questions/sessions/'.$session->id)
        ->where('resumePrompt.new_href', '/questions/bank'));

    // Asked once: the next page does not ask again.
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('resumePrompt', null));
});

it('asks again when a signed-in student opens the site again, but not on a click inside the app', function () {
    $session = leaveUnfinishedSession();
    $this->actingAs($this->student);

    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('resumePrompt.id', $session->id));

    // A click on a Home link inside the app is an Inertia visit: no question.
    $this->get('/', ['X-Inertia' => 'true'])->assertSessionMissing(ResumePrompt::KEY);
});

it('offers nothing when every session is finished, and never to staff', function () {
    $this->actingAs($this->student)->withSession([ResumePrompt::KEY => true])
        ->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('resumePrompt', null));

    $this->seed(RoleSeeder::class);
    $editor = User::factory()->create();
    $editor->assignRole('editor');
    PracticeSession::create([
        'user_id' => $editor->id, 'exam_id' => $this->second->id, 'mode' => PracticeSession::MODE_PRACTICE,
        'total_questions' => 4, 'answered_count' => 1, 'correct_count' => 1,
    ]);
    $this->actingAs($editor)->withSession([ResumePrompt::KEY => true])
        ->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('resumePrompt', null));
});

it('selects the exam of a session when the student continues it from another exam', function () {
    $session = leaveUnfinishedSession();
    $this->actingAs($this->student)->withSession(['exam_id' => $this->first->id]);

    $this->get('/questions/sessions/'.$session->id)->assertOk()->assertSessionHas('exam_id', $this->second->id);
});

it('falls back to the exam of the latest practice session for an account with no remembered exam', function () {
    $session = leaveUnfinishedSession();
    $this->student->forceFill(['last_exam_id' => null])->save();

    $this->actingAs($this->student)->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('currentExam.id', (int) $session->exam_id));
});
