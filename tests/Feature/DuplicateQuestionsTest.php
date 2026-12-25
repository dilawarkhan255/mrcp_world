<?php

use App\Models\Category;
use App\Models\Exam;
use App\Models\Question;

function duplicateQuestion(Exam $exam, Category $category, string $body, array $options, string $correct = 'A', array $extra = []): Question
{
    return Question::create(array_merge([
        'exam_id' => $exam->id, 'category_id' => $category->id, 'code' => fake()->unique()->bothify('DUP-#####'),
        'body' => $body, 'options' => $options, 'correct_option' => $correct, 'explanation' => 'Because.', 'is_published' => true,
    ], $extra));
}

it('reports exact and near duplicate MCQs as a CSV without changing any MCQ', function () {
    $exam = Exam::factory()->create();
    $category = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $stem = 'A 64-year-old man has crushing central chest pain for two hours, sweating and nausea. The ECG shows ST elevation in leads II, III and aVF. What is the most appropriate next step in his management today?';
    $options = ['A' => 'Primary PCI', 'B' => 'Thrombolysis', 'C' => 'Aspirin only', 'D' => 'CT coronary angiogram', 'E' => 'Discharge'];
    $first = duplicateQuestion($exam, $category, $stem, $options);
    // Exact: same words, other case and punctuation, options in another order with the same answer text.
    $exact = duplicateQuestion($exam, $category, strtoupper($stem).'!!', ['A' => 'Thrombolysis', 'B' => 'Primary PCI', 'C' => 'Aspirin only', 'D' => 'CT coronary angiogram', 'E' => 'Discharge'], 'B');
    // Near: one word changed, and a different answer.
    $near = duplicateQuestion($exam, $category, str_replace('two hours', 'three hours', $stem), $options, 'B');
    duplicateQuestion($exam, $category, 'A 25-year-old woman has a painful red eye with photophobia after contact lens use overnight. What is the next step?', ['A' => 'Same-day eye referral', 'B' => 'Antihistamine drops']);
    $before = Question::orderBy('id')->get(['id', 'updated_at', 'correct_option', 'is_published'])->toArray();

    $path = storage_path('framework/testing/dups-'.uniqid().'.csv');
    $this->artisan('mcqs:duplicates', ['--output' => $path])->expectsOutputToContain('Nothing was changed.')->assertSuccessful();

    $rows = array_map('str_getcsv', array_filter(explode("\n", (string) file_get_contents($path))));
    $header = array_shift($rows);
    $pairs = collect($rows)->map(fn (array $row) => array_combine($header, $row));
    expect($header)->toContain('Answers differ')
        ->and($pairs)->toHaveCount(3);
    $find = fn (int $a, int $b) => $pairs->first(fn ($row) => (int) $row['ID A'] === $a && (int) $row['ID B'] === $b);
    expect($find($first->id, $exact->id)['Kind'])->toBe('exact')->and($find($first->id, $exact->id)['Answers differ'])->toBe('no')
        ->and($find($first->id, $near->id)['Kind'])->toBe('near')->and($find($first->id, $near->id)['Answers differ'])->toBe('yes')
        ->and((float) $find($first->id, $near->id)['Similarity'])->toBeGreaterThan(0.85)
        ->and($find($first->id, $near->id)['Source A'])->toBe('Main bank');
    // Read only: every MCQ is exactly as before.
    expect(Question::orderBy('id')->get(['id', 'updated_at', 'correct_option', 'is_published'])->toArray())->toBe($before);
    @unlink($path);
});
