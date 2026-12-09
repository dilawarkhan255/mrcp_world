<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Services\PracticeService;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->exam = Exam::factory()->create(['is_active' => true]);
    $category = Category::factory()->create(['exam_id' => $this->exam->id]);
    foreach (range(1, 3) as $n) {
        Question::create(['exam_id' => $this->exam->id, 'category_id' => $category->id, 'code' => 'FLG-'.$n, 'body' => 'Case '.$n,
            'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => true]);
    }
    $this->user = User::factory()->create();
    $this->session = app(PracticeService::class)->start($this->user, $this->exam, 3, null, null, source: PracticeService::SOURCE_MAIN);
});

it('flags a question, shows it in the navigator and clears the flag', function () {
    $url = route('practice.show', $this->session);
    $this->actingAs($this->user)->from($url.'?position=2')
        ->post($url.'/flag/2', ['flagged' => true])->assertRedirect($url.'?position=2');

    $this->get($url.'?position=2')->assertInertia(fn (Assert $page) => $page
        ->component('questions/Practice')
        ->where('question.is_flagged', true)
        ->where('navigator.1.flagged', true)
        ->where('navigator.0.flagged', false));

    $this->post($url.'/flag/2', ['flagged' => false]);
    expect($this->session->items()->where('position', 2)->value('flagged_at'))->toBeNull();
});

it('lets only the owner flag a question of a session, within its positions', function () {
    $url = route('practice.show', $this->session);
    $this->actingAs(User::factory()->create())->post($url.'/flag/1', ['flagged' => true])->assertForbidden();
    $this->actingAs($this->user)->post($url.'/flag/9', ['flagged' => true])->assertNotFound();
    $this->post($url.'/flag/1', [])->assertSessionHasErrors('flagged');
    expect(PracticeSession::find($this->session->id)->items()->whereNotNull('flagged_at')->count())->toBe(0);
});

it('shows the site error page for a missing page, but plain JSON to API callers', function () {
    $this->get('/no-such-page-here')->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
    $this->getJson('/no-such-page-here')->assertNotFound()->assertJsonStructure(['message']);
});

it('limits password change attempts, so the current password cannot be guessed', function () {
    $this->actingAs($this->user);
    foreach (range(1, 6) as $try) {
        $this->put('/settings/password', ['current_password' => 'wrong-'.$try, 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertSessionHasErrors('current_password');
    }
    $this->put('/settings/password', ['current_password' => 'wrong-7', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
        ->assertStatus(429);
});

it('flags a question during an open mock without revealing any answer', function () {
    $mock = app(PracticeService::class)->start($this->user, $this->exam, 3, null, null, PracticeSession::MODE_MOCK, 600);
    $this->actingAs($this->user)->post('/questions/sessions/'.$mock->id.'/flag/3', ['flagged' => true])->assertRedirect();

    $this->withSession(['exam_id' => $this->exam->id])->get('/questions/mocks/'.$mock->id.'?position=3')->assertInertia(fn (Assert $page) => $page
        ->component('questions/Mock')
        ->where('question.is_flagged', true)
        ->where('navigator.2.flagged', true)
        ->where('navigator.2.correct', null)
        ->missing('question.result'));
});
