<?php

use App\Filament\Resources\QuestionResource\Pages\ManageQuestions;
use App\Jobs\ImportQuestionsFromPdf;
use App\Models\Category;
use App\Models\Exam;
use App\Models\PastPaper;
use App\Models\Question;
use App\Models\QuestionImport;
use App\Models\User;
use App\Services\HtmlQuizParser;
use App\Services\PdfQuestionParser;
use App\Support\QuestionContent;
use Database\Seeders\ExamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed([ExamSeeder::class, RoleSeeder::class]);
    Storage::fake('local');
    $this->exam = Exam::where('slug', 'mrcp-part-1')->firstOrFail();
    $this->subject = Category::create(['exam_id' => $this->exam->id, 'name' => 'Rheumatology', 'slug' => 'rheumatology']);
    $this->paper = PastPaper::create(['exam_id' => $this->exam->id, 'title' => 'RCP Sets 1 and 2', 'slug' => 'rcp-sets', 'year' => 2025]);
    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
    $this->html = (string) file_get_contents(base_path('tests/fixtures/html-quiz.html'));
});

function htmlImport(string $html, array $extra = []): QuestionImport
{
    Storage::disk('local')->put('question-imports/quiz.html', $html);
    $import = QuestionImport::create(array_merge([
        'user_id' => test()->editor->id, 'exam_id' => test()->exam->id, 'path' => 'question-imports/quiz.html', 'source' => 'pdf', 'last_row' => 0,
    ], $extra));
    (new ImportQuestionsFromPdf($import->id))->handle(new PdfQuestionParser, new HtmlQuizParser);

    return $import->refresh();
}

it('reads the questions of an HTML quiz page without running its script', function () {
    $parser = new HtmlQuizParser;
    expect($parser->looksLikeQuiz($this->html))->toBeTrue()
        ->and($parser->looksLikeQuiz('<html><body>No quiz here</body></html>'))->toBeFalse();

    $questions = $parser->parse($this->html);
    expect($questions)->toHaveCount(2);

    [$first, $second] = $questions;
    expect($first['key'])->toBe('s1-174')
        ->and($first['options'])->toBe(['A' => 'IgA', 'B' => 'IgD', 'C' => 'IgE', 'D' => 'IgG', 'E' => 'IgM'])
        ->and($first['correct_option'])->toBe('D')
        ->and($first['subject'])->toBe('Rheumatology')
        ->and($first['source'])->toBe('RCP Set 1 Q174')
        ->and($first['stem'])->toContain('A 27-year-old woman')->toContain('**Which immunoglobulin isotype')
        // HTML becomes Markdown: bold, a table, and the reasons the other options are wrong.
        ->and($first['explanation'])->toContain('**high-affinity, class-switched IgG**')
        ->toContain('| Antibody | Association |')->toContain('| Anti-dsDNA (IgG) | Specific; tracks activity & nephritis |')
        ->toContain('**Why the other options are wrong**')->toContain('- **A. IgA**: IgA autoantibodies')
        ->not->toContain('- **D. IgG**')->not->toContain('<b>')
        ->and($first['mnemonics'])->toBe('**"IgG = Grown-up, Glomerulus-Grabbing"** antibody.')
        ->and($first['references'][1])->toBe(['source' => 'NICE', 'title' => 'NICE CKS: Systemic lupus erythematosus.'])
        ->and($first['title'])->toBe('SLE autoantibodies explained');

    // The investigations become a table; HTML entities are decoded.
    expect($second['stem'])->toContain('| Investigation | Result |')->toContain('| Platelets | 62 × 10⁹/L (150–400) |')->toContain('| Rheumatoid factor | <10 kIU/L (<30) |')
        ->and($second['correct_option'])->toBe('C')
        ->and($second['references'][0]['source'])->toBe('WHO');
});

it('creates draft MCQs from an HTML quiz, then publishes them and the past paper for students', function () {
    $draft = htmlImport($this->html, ['past_paper_id' => $this->paper->id]);
    expect($draft->status)->toBe('completed')->and($draft->imported)->toBe(2)->and($draft->rejected)->toBe(0);

    $question = Question::where('code', 'HTML-S1-174')->firstOrFail();
    expect($question->category_id)->toBe($this->subject->id)
        ->and($question->past_paper_id)->toBe($this->paper->id)
        ->and($question->correct_option)->toBe('D')
        ->and($question->is_published)->toBeFalse()
        ->and($question->source_reference)->toStartWith('RCP Set 1 Q174')
        ->and($question->image_search)->toBe('SLE autoantibodies explained')
        ->and($question->references)->toHaveCount(2)
        // The explanation table renders as an HTML table for students.
        ->and(QuestionContent::html($question->explanation))->toContain('<table>');
    expect($this->paper->refresh()->is_published)->toBeFalse();

    // Uploading the file again with Publish on updates the same MCQs and opens the paper.
    $published = htmlImport($this->html, ['past_paper_id' => $this->paper->id, 'publish' => true]);
    expect($published->imported)->toBe(2)
        ->and(Question::count())->toBe(2)
        ->and(Question::where('is_published', true)->count())->toBe(2)
        ->and($this->paper->refresh()->is_published)->toBeTrue();
});

it('reads the short-key layout: o, a, ex, w, guide, yt and img pairs, topics and the subject from the title', function () {
    // Regression: "yt" as [label, url] pairs made the import fail with "Array to string conversion".
    $questions = (new HtmlQuizParser)->parse((string) file_get_contents(base_path('tests/fixtures/html-quiz-compact.html')));
    expect($questions)->toHaveCount(2);

    [$first, $second] = $questions;
    expect($first['key'])->toBe('rheumatology-set-a-q25')
        ->and($first['subject'])->toBe('Rheumatology')
        ->and($first['correct_option'])->toBe('B')
        ->and($first['options']['B'])->toBe('Reactive arthritis')
        ->and($first['stem'])->toContain('bloody diarrhoea')->toEndWith('**What is the most likely diagnosis?**')
        ->and($first['explanation'])->toContain('**asymmetric lower-limb oligoarthritis**')->toContain('(*Shigella*)')
        ->toContain('- **A. Enteropathic arthritis**: Enteropathic arthritis accompanies **chronic** IBD.')->not->toContain('- **B.')
        ->and($first['title'])->toBe('Reactive arthritis')
        ->and($first['source'])->toBe('Set A · Q25 (Reactive arthritis)');
    expect($second['title'])->toBe('antiphospholipid syndrome explained')
        ->and($second['references'])->toBe([['source' => 'Other', 'title' => 'EULAR 2019 recommendations for APS'], ['source' => 'NICE', 'title' => 'NICE NG158 VTE']])
        ->and($second['image_links'])->toBe([['label' => 'DermNet: livedo reticularis', 'url' => 'https://www.google.com/search?q=site%3Adermnetnz.org%20livedo%20reticularis']])
        ->and($second['mnemonics'])->toBe('**CLOTS**');

    htmlImport((string) file_get_contents(base_path('tests/fixtures/html-quiz-compact.html')), ['publish' => true]);
    $saved = Question::where('code', 'HTML-RHEUMATOLOGY-SET-F-Q1')->firstOrFail();
    expect($saved->category_id)->toBe($this->subject->id)->and($saved->is_published)->toBeTrue()
        ->and($saved->image_links)->toHaveCount(1)->and($saved->references)->toHaveCount(2);
});

it('reads quiz pages written as JavaScript objects pushed one by one, with helper-built explanations', function () {
    // Regression: Q.push( {t:…, q:…} ) pages imported nothing ("Question 1 has no question text").
    $html = (string) file_get_contents(base_path('tests/fixtures/html-quiz-js.html'));
    $parser = new HtmlQuizParser;
    expect($parser->looksLikeQuiz($html))->toBeTrue();

    $questions = $parser->parse($html);
    expect($questions)->toHaveCount(3);
    [$first, $second, $third] = $questions;

    expect($first['subject'])->toBe('Gastroenterology & Hepatology')
        ->and($first['stem'])->toStartWith('A 36-year-old man')
        ->and($first['correct_option'])->toBe('C')
        ->and($first['title'])->toBe('Pancreas: Hypertriglyceridaemia-induced acute pancreatitis')
        // ${callout(…)} becomes a paragraph and ${tbl(…)} a table; no script text is left.
        ->and($first['explanation'])->toContain('**severe hypertriglyceridaemia**')->toContain('Exam trap: lipaemic serum interferes')
        ->toContain('| Letter | Cause |')->toContain('| E | Ethanol |')->not->toContain('${')->not->toContain('callout(')
        ->toContain('- **D. Hypercalcaemia**: Adjusted calcium is normal.')->not->toContain('- **C.')
        ->and($first['mnemonics'])->toBe('**GET SMASHED**')
        ->and($first['references'])->toBe([['source' => 'NICE', 'title' => 'NICE NG104'], ['source' => 'Other', 'title' => 'ATL']]);
    // Single-quoted strings, and a second object in the same push.
    expect($second['stem'])->toStartWith('A 38-year-old woman')->and($second['correct_option'])->toBe('A');
    // The JSON spread push in the same page, with a "; "-separated reference string.
    expect($third['correct_option'])->toBe('A')
        ->and($third['references'])->toBe([['source' => 'Other', 'title' => 'BSG guideline 2019'], ['source' => 'NICE', 'title' => 'NICE NG12']]);
    // Keys are stable fingerprints, different for every question.
    expect(collect($questions)->pluck('key')->unique())->toHaveCount(3)
        ->and($parser->parse($html)[0]['key'])->toBe($first['key']);

    // Regression: the live subject is spelt "… and …" while the file says "… & …"; they still match.
    $subject = Category::create(['exam_id' => $this->exam->id, 'name' => 'Gastroenterology and Hepatology', 'slug' => 'gastroenterology-and-hepatology']);
    $import = htmlImport($html, ['publish' => true]);
    expect($import->imported)->toBe(3)->and($import->rejected)->toBe(0)
        ->and(Question::where('is_published', true)->count())->toBe(3)
        ->and(Question::where('category_id', $subject->id)->count())->toBe(3)
        ->and(Category::where('slug', 'unsorted-pdf-import')->exists())->toBeFalse();
    expect(ImportQuestionsFromPdf::subjectKey('Gastroenterology &amp; Hepatology'))->toBe(ImportQuestionsFromPdf::subjectKey('gastroenterology and  hepatology'));
});

it('reads const QS pages where s is the question and the reasons skip the correct answer', function () {
    $questions = (new HtmlQuizParser)->parse((string) file_get_contents(base_path('tests/fixtures/html-quiz-qs.html')));
    expect($questions)->toHaveCount(1);
    $q = $questions[0];

    expect($q['subject'])->toBe('Neurology')
        ->and($q['stem'])->toBe('A 27-year-old woman with migraine with aura asks for the combined pill.')
        ->and($q['correct_option'])->toBe('A')
        ->and($q['title'])->toBe('migraine with aura contraception UKMEC')
        ->and($q['source'])->toBe('Headache')
        // Four reasons for five options: they belong to B–E, not A–D.
        ->and($q['explanation'])->toContain('- **B. COCP if she stops smoking (UKMEC 3)**: Smoking status is irrelevant')
        ->toContain('- **E. Low-dose COCP is acceptable**: A lower oestrogen dose does not remove the risk.')->not->toContain('- **A.')
        ->and(array_column($q['references'], 'source'))->toBe(['Other', 'NICE', 'WHO']);
});

it('puts MCQs of an unknown specialty in the unsorted subject for review', function () {
    $html = str_replace('"spec": "Rheumatology"', '"spec": "Immunology"', $this->html);
    htmlImport($html, ['publish' => true]);

    $question = Question::where('code', 'HTML-S2-6')->firstOrFail();
    expect($question->category->name)->toBe('Unsorted (PDF import)')
        ->and($question->needs_review)->toBeTrue()
        ->and($question->past_paper_id)->toBeNull();
});

it('fails clearly for an HTML page without quiz data', function () {
    $import = htmlImport('<!doctype html><html><body><p>Hello</p></body></html>');
    expect($import->status)->toBe('failed')->and($import->failure)->toStartWith('This file is not a PDF or an HTML quiz page');
});

it('offers the PDF / HTML upload on the MCQs page too', function () {
    Queue::fake();
    $this->actingAs($this->editor);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::disk('local')->put('question-imports/upload.html', $this->html);

    Livewire::test(ManageQuestions::class)
        ->callAction('uploadPdf', data: ['exam_id' => $this->exam->id, 'path' => ['question-imports/upload.html'], 'publish' => true])
        ->assertHasNoActionErrors();

    $import = QuestionImport::firstOrFail();
    expect($import->publish)->toBeTrue()->and($import->past_paper_id)->toBeNull();
    Queue::assertPushed(ImportQuestionsFromPdf::class, fn (ImportQuestionsFromPdf $job): bool => $job->importId === $import->id);
});
