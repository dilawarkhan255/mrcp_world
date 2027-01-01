<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionComment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function commentQuestion(Exam $exam, Category $category, array $overrides = []): Question
{
    return Question::create(array_merge([
        'exam_id' => $exam->id, 'category_id' => $category->id, 'code' => fake()->unique()->bothify('C-########'),
        'body' => 'Commented question text', 'options' => ['A' => 'First option', 'B' => 'Second option'],
        'correct_option' => 'A', 'explanation' => 'Commented explanation', 'is_published' => true,
    ], $overrides));
}

/** The student has answered this MCQ (in a closed mock when $mock is true, an open one when null). */
function answeredBy(User $user, Question $question, string $mode = PracticeSession::MODE_PRACTICE, bool $closed = true): void
{
    $session = PracticeSession::create(['user_id' => $user->id, 'exam_id' => $question->exam_id, 'mode' => $mode,
        'total_questions' => 1, 'answered_count' => 1, 'completed_at' => $closed ? now() : null]);
    $session->items()->create(['question_id' => $question->id, 'position' => 1, 'snapshot' => ['options' => $question->options],
        'selected_option' => 'A', 'is_correct' => true, 'answered_at' => now()]);
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->exam = Exam::factory()->create();
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => 'general']);
    $this->question = commentQuestion($this->exam, $this->category);
    $this->student = User::factory()->create();
    answeredBy($this->student, $this->question);
    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
});

it('lets a student start a thread and reply to it', function () {
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/comments', ['question_id' => $this->question->id, 'body' => 'Is this guideline current?'])
        ->assertRedirect();
    $comment = QuestionComment::firstOrFail();
    expect($comment->user_id)->toBe($this->student->id)->and($comment->parent_id)->toBeNull();
    $this->post('/questions/comments/'.$comment->id.'/reply', ['body' => 'The 2023 version applies.'])->assertRedirect();
    expect(QuestionComment::count())->toBe(2);
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page
        ->has('threads.data', 1)
        ->where('threads.data.0.body', 'Is this guideline current?')
        ->where('threads.data.0.author_role', 'Student')
        ->where('threads.data.0.question.code', $this->question->code)
        ->has('threads.data.0.replies', 1)
        ->where('canModerate', false)
    );
});

it('hides a thread from other students but keeps it for its author and for editors', function () {
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/comments', ['question_id' => $this->question->id, 'body' => 'A reported statement'])->assertRedirect();
    $comment = QuestionComment::firstOrFail();
    $this->actingAs($this->editor)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/comments/'.$comment->id.'/moderate', ['action' => 'hide'])->assertRedirect();
    expect($comment->fresh()->is_hidden)->toBeTrue();
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page->has('threads.data', 1)->where('canModerate', true));
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page->has('threads.data', 1)->where('threads.data.0.is_hidden', true));
    $other = User::factory()->create();
    $this->actingAs($other)->withSession(['exam_id' => $this->exam->id]);
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page->has('threads.data', 0));
});

it('refuses moderation and replies to students', function () {
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/comments', ['question_id' => $this->question->id, 'body' => 'A student thread'])->assertRedirect();
    $comment = QuestionComment::firstOrFail();
    $this->post('/questions/comments/'.$comment->id.'/moderate', ['action' => 'hide'])->assertForbidden();
    expect($comment->fresh()->is_hidden)->toBeFalse();
});

it('rejects comments on unpublished questions and on another exam', function () {
    $unpublished = commentQuestion($this->exam, $this->category, ['is_published' => false]);
    $otherExam = Exam::factory()->create();
    $otherCategory = Category::factory()->create(['exam_id' => $otherExam->id, 'slug' => 'other']);
    $otherQuestion = commentQuestion($otherExam, $otherCategory);
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->post('/questions/comments', ['question_id' => $otherQuestion->id, 'body' => 'Wrong exam thread'])->assertSessionHasErrors('question_id');
    $this->post('/questions/comments', ['question_id' => $unpublished->id, 'body' => 'Unpublished thread'])->assertSessionHasErrors('question_id');
    $this->post('/questions/comments', ['question_id' => $this->question->id, 'body' => 'x'])->assertSessionHasErrors('body');
    expect(QuestionComment::count())->toBe(0);
});

it('searches only published questions of the selected exam', function () {
    answeredBy($this->student, commentQuestion($this->exam, $this->category, ['code' => 'CARD-100', 'body' => 'Searchable question']));
    commentQuestion($this->exam, $this->category, ['code' => 'CARD-300', 'body' => 'Searchable question not answered yet']);
    $otherExam = Exam::factory()->create();
    $otherCategory = Category::factory()->create(['exam_id' => $otherExam->id, 'slug' => 'other']);
    commentQuestion($otherExam, $otherCategory, ['code' => 'CARD-200', 'body' => 'Searchable question']);
    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->get('/questions/comments?q=CARD-100')->assertInertia(fn (Assert $page) => $page->has('questions', 1)->where('questions.0.code', 'CARD-100'));
    $this->get('/questions/comments?q=Searchable')->assertInertia(fn (Assert $page) => $page->has('questions', 1)->where('questions.0.code', 'CARD-100'));
});

it('never shows or takes comments on an MCQ the student has not answered, or only answered in an open mock (2027-01-01)', function () {
    $ahead = commentQuestion($this->exam, $this->category, ['body' => 'An MCQ still ahead']);
    $inMock = commentQuestion($this->exam, $this->category, ['body' => 'An MCQ in an open mock']);
    answeredBy($this->student, $inMock, PracticeSession::MODE_MOCK, false);
    $friend = User::factory()->create();
    $spoiler = QuestionComment::create(['question_id' => $ahead->id, 'user_id' => $friend->id, 'body' => 'Smudge cells mean CLL']);
    QuestionComment::create(['question_id' => $inMock->id, 'user_id' => $friend->id, 'body' => 'Methotrexate toxicity']);
    QuestionComment::create(['question_id' => $this->question->id, 'user_id' => $friend->id, 'body' => 'Answered, so fine']);

    $this->actingAs($this->student)->withSession(['exam_id' => $this->exam->id]);
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page
        ->has('threads.data', 1)->where('threads.data.0.body', 'Answered, so fine'));
    $this->post('/questions/comments', ['question_id' => $ahead->id, 'body' => 'Is it CLL?'])->assertSessionHasErrors('question_id');
    $this->post('/questions/comments', ['question_id' => $inMock->id, 'body' => 'Is it this?'])->assertSessionHasErrors('question_id');
    $this->post('/questions/comments/'.$spoiler->id.'/reply', ['body' => 'Thanks'])->assertForbidden();
    expect(QuestionComment::count())->toBe(3);

    $this->actingAs($this->editor);
    $this->get('/questions/comments')->assertInertia(fn (Assert $page) => $page->has('threads.data', 3));
});
