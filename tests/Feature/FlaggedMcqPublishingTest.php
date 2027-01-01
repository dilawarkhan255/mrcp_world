<?php

use App\Filament\Resources\QuestionResource\Pages\EditQuestion;
use App\Jobs\ImportQuestions;
use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionImport;
use App\Models\User;
use App\Services\QuestionFileReader;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function flaggedQuestion(Exam $exam, Category $category, array $overrides = []): Question
{
    return Question::create(array_merge([
        'exam_id' => $exam->id, 'category_id' => $category->id, 'code' => fake()->unique()->bothify('F-#####'),
        'body' => 'Stem', 'options' => ['A' => 'One', 'B' => 'Two'], 'correct_option' => 'A', 'is_published' => false,
    ], $overrides));
}

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->exam = Exam::factory()->create();
    $this->category = Category::factory()->create(['exam_id' => $this->exam->id, 'slug' => 'cardiology']);
    $this->staff = User::factory()->create();
    $this->staff->assignRole('admin');
    Storage::fake('local');
});

it('never newly publishes an MCQ flagged for review, and keeps a live one live', function () {
    $new = flaggedQuestion($this->exam, $this->category, ['needs_review' => true, 'is_published' => true]);
    expect($new->fresh()->is_published)->toBeFalse();

    $draft = flaggedQuestion($this->exam, $this->category, ['needs_review' => true]);
    $draft->update(['is_published' => true]);
    expect($draft->fresh()->is_published)->toBeFalse();

    // Already live, then flagged: it is not unpublished by a save.
    $live = flaggedQuestion($this->exam, $this->category, ['is_published' => true]);
    $live->update(['needs_review' => true, 'review_note' => 'Check the NICE citation']);
    expect($live->fresh()->is_published)->toBeTrue();

    // Once the flag is cleared it may be published.
    $draft->update(['needs_review' => false]);
    $draft->update(['is_published' => true]);
    expect($draft->fresh()->is_published)->toBeTrue();
});

it('keeps flagged rows of a published CSV upload as drafts, without unpublishing live ones', function () {
    flaggedQuestion($this->exam, $this->category, ['code' => 'LIVE1', 'is_published' => true]);
    $csv = "code,category_slug,question,option_a,option_b,correct_option,explanation,needs_review,review_note\n"
        ."OK1,cardiology,Question one,One,Two,A,Why,,\n"
        ."NEW1,cardiology,Question two,One,Two,A,Why,yes,Check the dose\n"
        ."LIVE1,cardiology,Question three,One,Two,A,Why,yes,Check the guideline\n";
    Storage::disk('local')->put('question-imports/flagged.csv', $csv);
    $import = QuestionImport::create(['user_id' => $this->staff->id, 'exam_id' => $this->exam->id, 'path' => 'question-imports/flagged.csv', 'publish' => true]);
    (new ImportQuestions($import->id))->handle(new QuestionFileReader);

    $state = Question::pluck('is_published', 'code')->map(fn ($value): bool => (bool) $value)->all();
    expect($state)->toBe(['LIVE1' => true, 'OK1' => true, 'NEW1' => false])
        ->and(Question::where('code', 'NEW1')->value('needs_review'))->toBeTruthy();
});

it('refuses to publish a flagged MCQ from the admin form', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($this->staff);
    $question = flaggedQuestion($this->exam, $this->category, ['needs_review' => true, 'review_note' => 'Check']);

    Livewire::test(EditQuestion::class, ['record' => $question->getRouteKey()])
        ->fillForm(['is_published' => true])->call('save')
        ->assertHasFormErrors(['is_published']);
    expect($question->fresh()->is_published)->toBeFalse();
});

it('lists live flagged MCQs per subject and only unpublishes them on request', function () {
    $live = flaggedQuestion($this->exam, $this->category, ['is_published' => true]);
    $live->update(['needs_review' => true]);
    flaggedQuestion($this->exam, $this->category, ['is_published' => true]);

    $this->artisan('mcqs:flagged')->expectsOutputToContain('1 published MCQs are flagged')->assertSuccessful();
    expect($live->fresh()->is_published)->toBeTrue();

    $this->artisan('mcqs:flagged', ['--unpublish' => true])->expectsOutputToContain('1 MCQs are drafts now')->assertSuccessful();
    expect($live->fresh()->is_published)->toBeFalse()
        ->and(Question::where('is_published', true)->count())->toBe(1);
});

it('reports MCQs whose correct option is much longer than the others, without changing them (2027-01-01)', function () {
    $cue = flaggedQuestion($this->exam, $this->category, ['code' => 'LONG1', 'is_published' => true,
        'options' => ['A' => 'No', 'B' => 'Stop carbimazole and check an urgent full blood count today', 'C' => 'Yes', 'D' => 'Wait'], 'correct_option' => 'B']);
    flaggedQuestion($this->exam, $this->category, ['code' => 'FAIR1', 'is_published' => true,
        'options' => ['A' => 'Metformin', 'B' => 'Gliclazide', 'C' => 'Insulin', 'D' => 'Pioglitazone'], 'correct_option' => 'A']);
    $path = storage_path('framework/testing/long-answers.csv');

    $this->artisan('mcqs:long-answers', ['--output' => $path])->expectsOutputToContain('1 published MCQs')->assertSuccessful();
    $csv = file_get_contents($path);
    expect($csv)->toContain('LONG1')->not->toContain('FAIR1')->toContain('/admin/questions/'.$cue->id.'/edit')
        ->and($cue->fresh()->options['B'])->toBe('Stop carbimazole and check an urgent full blood count today');
    @unlink($path);
});
