<?php

use App\Jobs\ImportQuestionsFromPdf;
use App\Models\Category;
use App\Models\Exam;
use App\Support\SubjectNames;

it('tidies numbered and misspelt subject names', function (string $from, string $to, ?int $number) {
    expect(SubjectNames::tidy($from))->toBe(['name' => $to, 'number' => $number]);
})->with([
    ['07-Heamatology and oncology', 'Haematology and oncology', 7],
    ['11-Neurology and Opthalmology with Psychiatry', 'Neurology and Ophthalmology with Psychiatry', 11],
    ['01-Gastroenterology and Hepatology', 'Gastroenterology and Hepatology', 1],
    ['MRCP 1 september 2026 pastpaper', 'MRCP 1 September 2026 past paper', null],
    ['Cardiology', 'Cardiology', null],
]);

it('lists the changes without saving them, then applies them keeping slugs and the order', function () {
    $exam = Exam::factory()->create();
    $gastro = Category::factory()->create(['exam_id' => $exam->id, 'name' => '01-Gastroenterology and Hepatology', 'slug' => 'mrcp']);
    $haem = Category::factory()->create(['exam_id' => $exam->id, 'name' => '07-Heamatology and oncology', 'slug' => 'uygf']);
    $paper = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'MRCP 1 september 2026 pastpaper', 'slug' => 'jhgf']);
    $unsorted = Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Unsorted (PDF import)', 'slug' => 'unsorted-pdf-import']);

    $this->artisan('subjects:tidy')->expectsOutputToContain('3 subjects would change')->assertSuccessful();
    expect($haem->fresh()->name)->toBe('07-Heamatology and oncology');

    $this->artisan('subjects:tidy --apply')->expectsOutputToContain('3 subjects updated')->assertSuccessful();
    expect($gastro->fresh()->only(['name', 'slug', 'sort_order']))->toBe(['name' => 'Gastroenterology and Hepatology', 'slug' => 'mrcp', 'sort_order' => 1])
        ->and($haem->fresh()->only(['name', 'slug', 'sort_order']))->toBe(['name' => 'Haematology and oncology', 'slug' => 'uygf', 'sort_order' => 7])
        ->and($paper->fresh()->only(['name', 'sort_order']))->toBe(['name' => 'MRCP 1 September 2026 past paper', 'sort_order' => 8])
        ->and($unsorted->fresh()->name)->toBe('Unsorted (PDF import)');

    $this->artisan('subjects:tidy')->expectsOutputToContain('already tidy')->assertSuccessful();
});

it('keeps a name when the tidy one is already taken in the exam', function () {
    $exam = Exam::factory()->create();
    Category::factory()->create(['exam_id' => $exam->id, 'name' => 'Cardiology', 'sort_order' => 3]);
    $numbered = Category::factory()->create(['exam_id' => $exam->id, 'name' => '08-Cardiology', 'sort_order' => 4]);

    SubjectNames::apply();

    expect($numbered->fresh()->name)->toBe('08-Cardiology');
});

it('matches uploaded subjects with or without the list number and misspelling', function () {
    expect(ImportQuestionsFromPdf::subjectKey('07-Heamatology and oncology'))->toBe(ImportQuestionsFromPdf::subjectKey('Haematology & Oncology'))
        ->and(ImportQuestionsFromPdf::subjectKey('11-Opthalmology'))->toBe(ImportQuestionsFromPdf::subjectKey('Ophthalmology'));
});
