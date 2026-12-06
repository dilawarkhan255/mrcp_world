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
        ->and($question->image_search)->toBe('SLE autoantibodies')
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

it('reads the tables, diagrams, topics, reference codes and every video of a page', function () {
    // Regression: summary tables (const T), diagrams (const D), topic cards (const TOPICS) and
    // reference codes (const REF) were dropped, and only the first of three YouTube links was kept.
    Storage::fake('public');
    $questions = (new HtmlQuizParser)->parse((string) file_get_contents(base_path('tests/fixtures/html-quiz-maps.html')));
    expect($questions)->toHaveCount(4);
    [$migraine, $ino, $a1at, $pancreas] = $questions;

    expect($migraine['explanation'])->toContain('**Summary table**')->toContain('| Triptan | Acute migraine |')
        ->and($migraine['title'])->toBe('migraine with aura')
        // "A; B. BASH …" is three references, as the page shows them.
        ->and(array_column($migraine['references'], 'title'))->toBe(['ICHD-3 (IHS 2018)', 'NICE CG150 Headaches in over 12s (updated 2021)', 'BASH 2019 guidance on migraine.'])
        ->and(array_column($migraine['youtube_links'], 'label'))->toBe(['Migraine explained Osmosis', 'Migraine MRCP', 'Not a video site'])
        // A picture link in the explanation becomes an image link.
        ->and($migraine['image_links'])->toBe([['label' => 'Radiopaedia: migraine', 'url' => 'https://radiopaedia.org/articles/migraine']]);
    // Only YouTube addresses are kept.
    expect(QuestionContent::cleanYoutubeLinks($migraine['youtube_links']))->toHaveCount(2);

    // The diagram is saved as a clean SVG and shown as an image.
    expect($ino['explanation'])->toContain('**Diagram**')->toMatch('#!\[Diagram\]\(/storage/question-diagrams/[0-9a-f]{40}\.svg\)#');
    $svg = (string) Storage::disk('public')->get(Storage::disk('public')->files('question-diagrams')[0]);
    expect($svg)->toContain('viewBox="0 0 200 100"')->toContain('width="200"')->toContain('<text')
        ->not->toContain('onclick')->not->toContain('<script')->not->toContain('alert');
    // Without videos of its own, the searches the page builds from the keywords.
    expect(array_column($ino['youtube_links'], 'label'))->toBe([
        'internuclear ophthalmoplegia MRCP Part 1', 'internuclear ophthalmoplegia Ninja Nerd', 'internuclear ophthalmoplegia Osmosis', 'internuclear ophthalmoplegia Zero to Finals',
    ]);

    // TOPICS gives the table, mnemonic, references and videos of a question that names its topic by code.
    expect($a1at['explanation'])->toContain('| PiZZ | 10–15% |')
        ->and($a1at['mnemonics'])->toBe('**Z is the Zero-ish one**')
        ->and($a1at['title'])->toBe('Alpha-1 antitrypsin deficiency')
        ->and($a1at['references'])->toHaveCount(2)
        ->and($a1at['youtube_links'])->toHaveCount(2);

    // REF codes become the full citation with its link; y holds search terms.
    expect(array_column($pancreas['references'], 'title'))->toBe(['NICE NG104 — Pancreatitis (2018)', 'Banks PA et al. Revised Atlanta classification. Gut 2013', 'OXF'])
        ->and($pancreas['references'][0]['url'] ?? null)->toBe('https://www.nice.org.uk/guidance/ng104')
        ->and(array_column($pancreas['youtube_links'], 'label'))->toBe(['acute pancreatitis severity CRP', 'Glasgow score pancreatitis']);
});

it('imports past paper pages that keep their questions in a JSON block, with atlas image links', function () {
    // Regression: such a page failed with "not a PDF or an HTML quiz page".
    Storage::fake('public');
    $html = (string) file_get_contents(base_path('tests/fixtures/html-quiz-json.html'));
    $parser = new HtmlQuizParser;
    expect($parser->looksLikeQuiz($html))->toBeTrue();
    $q = $parser->parse($html)[0];

    expect($q['subject'])->toBe('Gastroenterology & Hepatology')
        ->and($q['stem'])->toContain('| Lactate | 6.8 mmol/L |')->toContain('What is the most likely diagnosis?')
        ->and($q['correct_option'])->toBe('C')
        ->and($q['explanation'])->toContain('**acute mesenteric ischaemia**')->toContain('Suspect AMI → IV heparin → CT angiography')
        ->toContain('Why the other options are wrong')->toContain('Epigastric pain to the back.')
        ->and($q['mnemonics'])->toContain('Pain ≫ signs = gut ischaemia')
        ->and($q['title'])->toBe('Acute mesenteric ischaemia')
        ->and($q['references'][0]['url'] ?? null)->toBe('https://www.nice.org.uk/guidance/cg100')
        ->and($q['youtube_links'])->toHaveCount(2)
        ->and(array_column($q['image_links'], 'url'))->toBe(['/image-atlas?q=Acute%20mesenteric%20ischaemia%20axial', '/image-atlas?q=Mesenteric%20thrombus']);

    $subject = Category::create(['exam_id' => $this->exam->id, 'name' => 'Gastroenterology and Hepatology', 'slug' => 'gastro']);
    $import = htmlImport($html, ['past_paper_id' => $this->paper->id, 'publish' => true]);
    expect($import->status)->toBe('completed')->and($import->imported)->toBe(1);
    $saved = Question::where('past_paper_id', $this->paper->id)->firstOrFail();
    expect($saved->category_id)->toBe($subject->id)
        ->and($saved->youtube_links)->toHaveCount(2)
        ->and($saved->image_links)->toHaveCount(2)
        ->and($saved->references)->toHaveCount(2);
});

it('searches references by the full name of a body cited by its initials', function () {
    // Regression: "BASH 2019" opened a search that found an unrelated association.
    expect(QuestionContent::searchQuery('BASH 2019'))->toContain('British Association for the Study of Headache')
        ->and(QuestionContent::searchQuery('ICHD-3 (2018)'))->toBe('ICHD-3 (2018)');
    // Image links may be web pages or searches of our own Image Atlas, nothing else.
    expect(QuestionContent::cleanLinks([['label' => 'CT', 'url' => '/image-atlas?q=ct'], ['label' => 'x', 'url' => '/admin'], ['label' => 'y', 'url' => 'javascript:alert(1)']]))
        ->toBe([['label' => 'CT', 'url' => '/image-atlas?q=ct']]);
});

it('finds the explanation in expl and moves mnemonics written elsewhere into the mnemonic box', function () {
    $html = '<script>const QUESTIONS = '.json_encode([
        // The explanation in "expl", with its mnemonic as a bold-led paragraph.
        ['stem' => 'Which drug raises tacrolimus levels?', 'opts' => ['Rifampicin', 'Clarithromycin', 'Carbamazepine'], 'ans' => 1,
            'expl' => '<p>Clarithromycin inhibits <b>CYP3A4</b>.</p><p><strong>🧠 Mnemonic (from your notes): “SICKFACES”</strong> for enzyme inhibitors.</p>'],
        // A "Remember it" section is the mnemonic.
        ['stem' => 'Which organism triggers reactive arthritis after sex?', 'opts' => ['Chlamydia trachomatis', 'Gonococcus'], 'ans' => 0,
            'sec' => [['h' => 'Why A is correct', 'html' => '<p>SARA follows chlamydia.</p>'], ['h' => 'Remember it', 'html' => '<div class="mn">Can\'t see, can\'t pee, can\'t climb a tree.</div>']]],
        // Without one, the mnemonic of the key table is taken out of the table section.
        ['stem' => 'Which crystal is positively birefringent?', 'opts' => ['Urate', 'Pyrophosphate'], 'ans' => 1,
            'sec' => [['h' => 'Explanation', 'html' => '<p>CPPD crystals are rhomboid.</p>'], ['h' => 'Key table / diagram: Crystals', 'html' => '<table><tr><th>Gout</th><th>CPPD</th></tr></table><div class="mn">CPPD: <b>HHHH + W</b>.</div>']]],
    ]).';</script>';

    $questions = (new HtmlQuizParser)->parse($html);

    expect($questions[0]['explanation'])->toContain('Clarithromycin inhibits **CYP3A4**')->not->toContain('Mnemonic')
        ->and($questions[0]['mnemonics'])->toBe('**“SICKFACES”** for enzyme inhibitors.')
        ->and($questions[1]['mnemonics'])->toBe("Can't see, can't pee, can't climb a tree.")
        ->and($questions[1]['explanation'])->not->toContain('climb a tree')
        ->and($questions[2]['mnemonics'])->toBe('CPPD: **HHHH + W**.')
        ->and($questions[2]['explanation'])->toContain('**Key table / diagram: Crystals**')->not->toContain('HHHH');
});

it('marks each kind of explanation heading so it can have its own colour', function () {
    $html = QuestionContent::explanationHtml("Hyponatraemia.\n\n**Why B is correct**\n\nText.\n\n**Why the other options are wrong**\n\n- **A. SIADH**: no.\n\n**Summary table**\n\n**Key point**\n\n**Teaching note**\n\nPlain **bold** words stay.");

    expect($html)->toContain('<h4 class="mw-exp-h mw-exp-h--correct">Why B is correct</h4>')
        ->toContain('<h4 class="mw-exp-h mw-exp-h--wrong">Why the other options are wrong</h4>')
        ->toContain('<h4 class="mw-exp-h mw-exp-h--table">Summary table</h4>')
        ->toContain('<h4 class="mw-exp-h mw-exp-h--key">Key point</h4>')
        ->toContain('<h4 class="mw-exp-h mw-exp-h--note">Teaching note</h4>')
        ->toContain('<li><strong>A. SIADH</strong>: no.</li>')
        ->toContain('<p>Plain <strong>bold</strong> words stay.</p>');
});

it('reads the MRCP 2 page layout: labs with normal ranges, the question line, steps, page tables and the NICE map', function () {
    $html = <<<'HTML'
<!DOCTYPE html><html><head><title>MRCP 2 · Gastroenterology</title></head><body><script>
const flow=s=>s.join(' > ');
const NICE={cg141:["NICE CG141 – Acute upper GI bleeding","https://www.nice.org.uk/guidance/cg141"]};
Object.assign(NICE,{bsg:["British Society of Gastroenterology guidelines","https://www.bsg.org.uk/"]});
const T={na:`<table><tr><th>Step</th></tr><tr><td>Urine sodium</td></tr></table>`};
const Q=[{set:"A",topic:"Upper GI bleeding",stem:`<p>A woman vomits blood.</p>`,labs:[["Haemoglobin","92 g/l","115–155 g/l"],["Urea","16 mmol/l",""]],
q:"Which is the most appropriate next step?",opts:["PPI","Endoscopy"],ans:1,
exp:`<p>She is unstable.</p>${flow(["Resuscitate","Endoscopy now"])}${T.na}`,why:["Not before endoscopy.",null],refs:["cg141","bsg"],vids:["GI bleed"],imgs:[]}];
</script></body></html>
HTML;
    $q = (new HtmlQuizParser)->parse($html)[0];

    expect($q['stem'])->toContain('| Investigation | Result | Normal range |')
        ->toContain('| Haemoglobin | 92 g/l | 115–155 g/l |')
        ->toEndWith('**Which is the most appropriate next step?**')
        ->and($q['explanation'])->toContain("1. Resuscitate\n2. Endoscopy now")->toContain('Urine sodium')
        ->and($q['references'])->toBe([
            ['source' => 'NICE', 'title' => 'NICE CG141 – Acute upper GI bleeding', 'url' => 'https://www.nice.org.uk/guidance/cg141'],
            ['source' => 'Other', 'title' => 'British Society of Gastroenterology guidelines', 'url' => 'https://www.bsg.org.uk/'],
        ]);
});

it('puts a written picture description into the case and leaves out a drawn one with its explanation', function () {
    $html = <<<'HTML'
<!DOCTYPE html><html><head><title>MRCP 2 · Endocrinology</title></head><body><script>
const Q=[];
Q.push({t:'Pituitary',s:`A man has large hands.<p><b>What is the diagnosis?</b></p>`,o:['Acromegaly','Gout'],a:0,e:'GH excess.',w:['','No.'],
 si:'<figure class="fig desc"><figcaption>Image (described)</figcaption><p>Coarse facial features.</p></figure>',xi:'<h3>Image explained</h3><p>Frontal bossing.</p>',r:'NICE CKS',y:['acromegaly']},
 {t:'Adrenal',s:'A woman has a mass.',o:['Adenoma','Cyst'],a:0,e:'Benign.',w:['','No.'],si:'<figure class="fig"><svg viewBox="0 0 10 10"></svg></figure>',xi:'<h3>Image explained</h3><p>Lipid-rich.</p>',r:'NICE CKS',y:['adrenal']});
</script></body></html>
HTML;
    [$described, $drawn] = (new HtmlQuizParser)->parse($html);

    expect($described['stem'])->toContain('Coarse facial features.')->toEndWith('**What is the diagnosis?**')
        ->and($described['explanation'])->toContain('Frontal bossing.')
        ->and($drawn['stem'])->not->toContain('svg')
        ->and($drawn['explanation'])->not->toContain('Lipid-rich.');
});

it('reads QB and DATA lists, Q({ … }) calls with the case in t, and the alternate field names', function () {
    $qb = '<!DOCTYPE html><html><head><title>MRCP Part 1 · Cardiology</title></head><body><script>const QB = [{"t":"Resus","s":"A man arrests in the lab. What first?","o":["Shock","Thump"],"a":0,"eh":"<p>Shock first.</p>","wh":["","Not advised."],"mh":"Shock, shock, shock","tb":[["Rhythm","Action"],[["VF","Shock"]]],"fl":["Confirm arrest","Shock"],"rl":["NICE NG1"],"yl":[{"label":"VF arrest","url":"https://www.youtube.com/watch?v=x"}]}];</script></body></html>';
    $data = str_replace('const QB = ', 'const DATA = ', $qb);
    foreach ([$qb, $data] as $html) {
        $q = (new HtmlQuizParser)->parse($html)[0];
        expect($q['correct_option'])->toBe('A')
            ->and($q['explanation'])->toContain('Shock first.')->toContain('| VF | Shock |')->toContain("1. Confirm arrest\n2. Shock")->toContain('**B. Thump**: Not advised.')
            ->and($q['mnemonics'])->toBe('Shock, shock, shock')
            ->and($q['references'][0]['title'])->toBe('NICE NG1')
            ->and($q['youtube_links'][0]['url'])->toBe('https://www.youtube.com/watch?v=x');
    }

    // A mock exam page: the first option is the answer and the page shuffles the options itself.
    $mock = <<<'HTML'
<title>MRCP Part 1 Mock Exam</title><style>body{margin:0}</style><script>
window.QB=[];function Q(o){window.QB.push(o)}
Q({s:"Cardiology",k:"vasovagal syncope",t:`<p>A student faints at venepuncture.</p><p class="lead">Which test confirms it?</p>`,
o:["Tilt table test","EEG","Holter","Echo","CT head"],w:["Not epilepsy.","Not arrhythmic.","No murmur.","No head injury."],e:`<p>Reflex syncope.</p>`,m:`Provoked, prodrome, prompt recovery`,r:["cg109: Transient loss of consciousness"]});
const QS=window.QB.map((q,i)=>{let opts;if(q.a!==undefined){}else{opts=q.o.map((t,j)=>({t,c:j===0,w:j?q.w[j-1]:""}))}return opts});
</script>
HTML;
    $parser = new HtmlQuizParser;
    $q = $parser->parse($mock)[0];

    expect($q['subject'])->toBe('Cardiology')
        ->and($q['stem'])->toStartWith('A student faints at venepuncture.')
        ->and($q['options'][$q['correct_option']])->toBe('Tilt table test')
        ->and($q['explanation'])->toContain('**'.array_search('EEG', $q['options'], true).'. EEG**: Not epilepsy.')
        ->and($q['references'][0])->toBe(['source' => 'NICE', 'title' => 'NICE CG109: Transient loss of consciousness'])
        // The same order on every upload.
        ->and($parser->parse($mock)[0]['options'])->toBe($q['options']);
});

it('reads a JSON question block of more than a megabyte', function () {
    $item = ['topic' => 'Gait', 'stem' => str_repeat('A long case. ', 300), 'lead' => 'Which diagnosis?', 'opts' => ['NPH', 'PD'], 'ans' => 0, 'sec' => [['h' => 'Why A is correct', 'html' => '<p>Triad.</p>']]];
    $html = '<!DOCTYPE html><html><head><title>MRCP Part 1 Neurology pastpapers</title></head><body><script type="application/json" id="qdata">'
        .json_encode(array_fill(0, 400, $item)).'</script></body></html>';

    expect(strlen($html))->toBeGreaterThan(1_000_000)
        ->and(count((new HtmlQuizParser)->parse($html)))->toBe(400);
});

it('updates the same question uploaded again from a page with another title, instead of copying it', function () {
    $page = fn (string $title): string => '<!DOCTYPE html><html><head><title>MRCP Part 1 · '.$title.'</title></head><body><script>const Q=[{"t":"Opioids","s":"A woman on pethidine has a seizure. Why?","o":["Norpethidine","Morphine"],"a":0,"e":"<p>Norpethidine.</p>"}];</script></body></html>';

    htmlImport($page('Pharmacology and Therapeutics'), ['category_id' => $this->subject->id]);
    htmlImport($page('Pharmacology'), ['category_id' => $this->subject->id]);

    expect(Question::where('exam_id', $this->exam->id)->count())->toBe(1);
});

it('reads pages whose questions carry formatter functions and pictures the page draws itself', function () {
    // Regression: an arrow function inside a question (fmt: v => v + '%') stopped the whole page.
    $html = <<<'HTML'
<!doctype html><html><head><title>MRCP 2 · Haematology &amp; Oncology</title></head><body><script>
const Q=[];
Q.push(
{t:`Plasma cell disorders`,
s:`A 58-year-old man has back pain. MRI is shown. What is the most appropriate treatment?`,
img:{k:'bars',o:{rows:[['Hb',90,'','#c0182f']],fmt:v=>v===32?'0.8 g/L':v+' g/L'},cap:`Sagittal T1 MRI: a single T7 lesion.`,note:`Normal marrow is bright on T1.`,y:`MRI spine plasmacytoma`},
keep:true,o:[`Chemotherapy`,`Radiotherapy to T7`,`Surgery`],a:1,
e:`<p>Solitary plasmacytoma: <b>radiotherapy</b>.</p>`},
{t:`Coagulation`,s:`Second case?`,o:[`One`,`Two`],a:0,e:`<p>Because.</p>`, f:(x)=>{ return x*2 }}
);
</script></body></html>
HTML;
    $questions = (new HtmlQuizParser)->parse($html);

    expect($questions)->toHaveCount(2)
        ->and($questions[0]['correct_option'])->toBe('B')
        ->and($questions[0]['stem'])->toContain('*Image: Sagittal T1 MRI: a single T7 lesion.*')
        ->and($questions[0]['explanation'])->toContain('**Image explained:** Normal marrow is bright on T1.')
        ->and($questions[0]['image_links'][0]['url'])->toContain('tbm=isch&q=MRI%20spine%20plasmacytoma')
        ->and($questions[1]['options'])->toBe(['A' => 'One', 'B' => 'Two']);
});

it('reads a page that keeps its questions in a DATA object with topic codes, sets, findings and drawn ECGs', function () {
    Storage::fake('public');
    $item = fn (array $extra) => array_merge([
        'src' => 's1', 't' => 'A', 'c' => 'Anterior STEMI primary PCI', 's' => 'A man has chest pain. What next?',
        'o' => ['Aspirin alone', 'Primary PCI'], 'a' => 1, 'e' => '<p>PCI within 120 minutes.</p>', 'w' => ['Not enough.', ''],
        'm' => '', 'tbh' => '', 'img' => null, 'ix' => '', 'links' => [], 'vids' => [], 'r' => ['NICE NG185 Acute coronary syndromes'], 'labs' => '', 'n' => 1,
    ], $extra);
    $data = ['topics' => ['A' => 'Arrhythmias & ALS'], 'sources' => ['s1' => 'Set 1'], 'qs' => [
        $item(['c' => 'Patients with tachycardia and signs of shock should receive up to three synchronised DC shocks',
            'img' => ['k' => 'film', 'mod' => 'Chest X-ray', 'find' => 'Large left tension pneumothorax.'],
            'links' => [['t' => 'LITFL – real ECG examples: cardioversion', 'u' => 'https://litfl.com/?s=cardioversion'], ['t' => 'NICE CKS', 'u' => 'https://cks.nice.org.uk/']],
            'vids' => [['t' => 'cardioversion explained', 'u' => 'https://www.youtube.com/results?search_query=cardioversion']]]),
        $item(['s' => 'His ECG is shown. What is the diagnosis?', 'img' => ['k' => 'svg', 'mod' => '12-lead ECG', 'pre' => '<svg viewBox="0 0 10 10"><rect width="10" height="10"/></svg>'], 'ix' => '<div><b>Key findings:</b> ST elevation.</div>']),
    ]];
    $html = '<!doctype html><html><head><title>MRCP 2 – Cardiology</title></head><body><script>const ECG=(()=>{return {}})();'."\n".'const DATA='.json_encode($data).";\n</script></body></html>";
    $parser = new HtmlQuizParser;
    $questions = $parser->parse($html);

    expect($parser->looksLikeQuiz($html))->toBeTrue()
        ->and($questions)->toHaveCount(2)
        ->and($questions[0]['source'])->toBe('Set 1 (Arrhythmias & ALS)')
        ->and($questions[0]['stem'])->toContain('*Chest X-ray: Large left tension pneumothorax.*')
        ->and($questions[0]['key_points'])->toBe('- Patients with tachycardia and signs of shock should receive up to three synchronised DC shocks')
        ->and($questions[0]['image_links'])->toBe([['label' => 'LITFL – real ECG examples: cardioversion', 'url' => 'https://litfl.com/?s=cardioversion']])
        ->and($questions[0]['youtube_links'][0]['label'])->toBe('cardioversion explained')
        ->and($questions[1]['title'])->toBe('Anterior STEMI primary PCI')
        ->and($questions[1]['stem'])->toContain('![Diagram](')
        ->and($questions[1]['explanation'])->toContain('**Key findings:** ST elevation.');
});

it('joins a case and its helper-built lab table, and reads st as the case', function () {
    // Regression: "case" + LAB([...]) and explanations "<p>…</p>" + T([...]) lost the whole text.
    $html = <<<'HTML'
<!doctype html><html><head><title>MRCP Part 2 Mock Exam</title></head><body><script>
var QB=[];
function Q(o){ QB.push(o); }
Q({s:'Cardiology',c:'Torsades -> IV magnesium',k:'torsades de pointes',
st:`A 64-year-old woman on clarithromycin has runs of polymorphic VT with a twisting axis and a QTc of 560 ms.`+LAB([['Potassium','3.9 mmol/L','3.5–5.3'],['Magnesium','0.78 mmol/L','0.70–1.00']]),
q:'What is the most appropriate immediate treatment?',
o:['IV amiodarone','IV magnesium sulfate 2 g'],a:1,
e:`<p>Torsades: give <b>IV magnesium</b>.</p>`+T(['Step','Action'],[['1','Stop QT drugs'],['2','IV MgSO4 2 g']])});
</script></body></html>
HTML;
    [$question] = (new HtmlQuizParser)->parse($html);

    expect($question['stem'])->toContain('QTc of 560 ms')
        ->toContain("| Investigation | Result | Normal range |\n| --- | --- | --- |\n| Potassium | 3.9 mmol/L | 3.5–5.3 |")
        ->toContain('**What is the most appropriate immediate treatment?**')
        ->and($question['subject'])->toBe('Cardiology')
        ->and($question['explanation'])->toContain('IV magnesium')->toContain('| Step | Action |');
});

it('updates the MCQ of an earlier version of the same page instead of copying it', function () {
    $page = fn (string $case) => '<!doctype html><html><head><title>MRCP Part 1 – Rheumatology</title></head><body><script>const Q=['
        .json_encode(['s' => $case, 'o' => ['Gout', 'Reactive arthritis'], 'a' => 1, 'e' => '<p>Post-enteric reactive arthritis.</p>']).'];</script></body></html>';

    htmlImport($page('A 31-year-old nursery worker had bloody diarrhoea three weeks ago and now has a swollen right knee and gritty red eyes. What is the diagnosis?'), ['category_id' => $this->subject->id]);
    // The new version changes punctuation and spacing in the case: another fingerprint, the same MCQ.
    htmlImport($page('A 31-year-old nursery worker had bloody diarrhoea  three weeks ago, and now has a swollen right knee and gritty, red eyes. What is the diagnosis?'), ['category_id' => $this->subject->id]);

    expect(Question::where('exam_id', $this->exam->id)->count())->toBe(1)
        ->and(Question::first()->body)->toContain('three weeks ago, and');
});
