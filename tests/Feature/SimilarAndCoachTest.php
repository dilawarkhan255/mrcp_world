<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Services\AiTutor;
use Inertia\Testing\AssertableInertia as Assert;

/** The AI tutor with the request to Claude replaced, so tests never call the API. */
class FakeCoachAi extends AiTutor
{
    /** @var list<string> */
    public array $prompts = [];

    protected function send(string $prompt): string
    {
        $this->prompts[] = $prompt;

        return '**Revise** heart failure first.';
    }
}

beforeEach(function () {
    $this->exam = Exam::factory()->create();
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Cardiology']);
    $other = Category::factory()->create(['exam_id' => $this->exam->id, 'name' => 'Renal']);
    $make = fn (string $code, string $topic, ?Category $category = null) => Question::create([
        'exam_id' => $this->exam->id, 'category_id' => ($category ?? $this->category)->id, 'code' => $code, 'body' => 'Stem '.$code,
        'options' => ['A' => 'Right', 'B' => 'Wrong'], 'correct_option' => 'A', 'explanation' => 'Because.', 'is_published' => true,
        'image_search' => $topic,
    ]);
    $this->asked = $make('C-1', 'Heart failure management');
    $this->close = $make('C-2', 'Acute heart failure');
    $this->far = $make('C-3', 'Atrial fibrillation');
    $this->renal = $make('R-1', 'Heart failure in renal disease', $other);
    $this->student = User::factory()->create(['name' => 'Private Person', 'email' => 'private@example.test']);
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
});

function startWith(Question $question): PracticeSession
{
    test()->post('/questions/subjects/'.$question->category->slug.'/practise-one', ['question_id' => $question->id]);

    return PracticeSession::latest('id')->firstOrFail();
}

it('opens a session of similar MCQs of the same subject, best match first, only after the answer', function () {
    $session = startWith($this->asked);
    $this->post('/questions/sessions/'.$session->id.'/similar/1')->assertNotFound();

    $this->post('/questions/sessions/'.$session->id.'/answer/1', ['option' => 'B']);
    $response = $this->post('/questions/sessions/'.$session->id.'/similar/1');
    $similar = PracticeSession::latest('id')->firstOrFail();
    $response->assertRedirect(route('practice.show', $similar));

    expect($similar->id)->not->toBe($session->id)
        ->and($similar->mode)->toBe(PracticeSession::MODE_PRACTICE)
        ->and($similar->items()->orderBy('position')->pluck('question_id')->all())->toBe([$this->close->id, $this->far->id]);

    $this->actingAs(User::factory()->create())->post('/questions/sessions/'.$session->id.'/similar/1')->assertForbidden();
});

it('says so when the subject has no other MCQ', function () {
    $session = startWith($this->renal);
    $this->post('/questions/sessions/'.$session->id.'/answer/1', ['option' => 'A']);
    $count = PracticeSession::count();

    $this->post('/questions/sessions/'.$session->id.'/similar/1')->assertRedirect()->assertSessionHas('status');
    expect(PracticeSession::count())->toBe($count);
});

it('sums up recent mistakes by subject and topic and coaches from them without personal details', function () {
    config(['services.anthropic.key' => 'test-key']);
    $fake = new FakeCoachAi;
    app()->instance(AiTutor::class, $fake);

    $this->postJson('/coach/ai')->assertUnprocessable();
    $session = startWith($this->asked);
    $this->post('/questions/sessions/'.$session->id.'/answer/1', ['option' => 'B']);
    $this->post('/questions/sessions/'.$session->id.'/answer/2', ['option' => 'A']);
    $this->post('/questions/sessions/'.$session->id.'/answer/3', ['option' => 'B']);

    $this->get('/coach')->assertInertia(fn (Assert $page) => $page->component('MistakeCoach')
        ->where('summary.answered', 3)->where('summary.wrong', 2)->where('summary.accuracy', 33)
        ->where('summary.subjects.0.name', 'Cardiology')->where('summary.subjects.0.wrong', 2)
        ->where('summary.topics', fn ($topics) => collect($topics)->pluck('topic')->sort()->values()->all() === ['Atrial fibrillation', 'Heart failure management'])
        ->has('summary.recent', 2));

    $advice = $this->postJson('/coach/ai')->assertOk();
    expect($advice->json('html'))->toContain('<strong>Revise</strong>')
        ->and($fake->prompts[0])->toContain('Heart failure management')->toContain('Cardiology: 2 wrong of 3')
        ->not->toContain('Private Person')->not->toContain('private@example.test');
});
