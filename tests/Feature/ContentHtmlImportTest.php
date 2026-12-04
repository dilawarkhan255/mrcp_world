<?php

use App\Filament\Resources\AtlasImageResource\Pages\ManageAtlasImages;
use App\Filament\Resources\TextbookChapterResource\Pages\ManageTextbookChapters;
use App\Jobs\ImportAtlasHtml;
use App\Jobs\ImportTextbookHtml;
use App\Models\AtlasImage;
use App\Models\Category;
use App\Models\ContentImport;
use App\Models\Exam;
use App\Models\Qbank;
use App\Models\TextbookChapter;
use App\Models\User;
use App\Services\AtlasHtmlParser;
use App\Services\TextbookHtmlParser;
use App\Support\QuestionContent;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    $this->qbank = Qbank::create(['name' => 'Qbank 1', 'slug' => 'qbank-1']);
    $this->exam = Exam::factory()->create(['qbank_id' => $this->qbank->id]);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

/** Queues nothing: stores the fixture privately and runs the import job at once. */
function contentImport(string $type, string $fixture, array $options = [], array $extra = []): ContentImport
{
    $path = ContentImport::DIRECTORY.'/'.$fixture;
    Storage::disk('local')->put($path, (string) file_get_contents(base_path('tests/fixtures/'.$fixture)));
    $import = ContentImport::create(array_merge([
        'user_id' => test()->admin->id, 'type' => $type, 'exam_id' => test()->exam->id, 'paths' => [$path], 'options' => $options,
    ], $extra));
    $type === ContentImport::TEXTBOOK
        ? (new ImportTextbookHtml($import->id))->handle(new TextbookHtmlParser)
        : (new ImportAtlasHtml($import->id))->handle(new AtlasHtmlParser);

    return $import->refresh();
}

it('turns an Extended Textbook HTML file into chapters with their subjects', function () {
    $cardiology = Category::create(['exam_id' => $this->exam->id, 'name' => 'Cardiology', 'slug' => 'cardiology']);
    $haematology = Category::create(['exam_id' => $this->exam->id, 'name' => 'Haematology & Oncology', 'slug' => 'haematology']);

    $import = contentImport(ContentImport::TEXTBOOK, 'textbook-sections.html', ['publish' => true]);
    expect($import->status)->toBe('completed')->and($import->imported)->toBe(4)
        // A part no subject matches is reported, and its chapter is kept without a subject.
        ->and(implode(' ', $import->errors ?? []))->toContain('Space medicine');

    $acs = TextbookChapter::where('slug', 'chapter-1-acute-coronary-syndromes')->firstOrFail();
    expect($acs->title)->toBe('Chapter 1: Acute coronary syndromes')
        ->and($acs->category_id)->toBe($cardiology->id)
        ->and($acs->sort_order)->toBe(1)
        ->and($acs->is_published)->toBeTrue()
        ->and($acs->summary)->toBe('Acute coronary syndromes include STEMI, NSTEMI and unstable angina.')
        ->and($acs->body)->toContain('### Management')->toContain('- Aspirin 300 mg')->toContain('| GRACE | Risk in NSTEMI |')
        ->toMatch('#!\[ECG of an inferior STEMI\]\(/storage/textbook-images/[0-9a-f]{40}\.png\)#')
        ->toMatch('#!\[Diagram\]\(/storage/question-diagrams/[0-9a-f]{40}\.svg\)#')
        // Menus, search boxes and scripts are not part of a chapter.
        ->not->toContain('SHOULD NOT APPEAR')->not->toContain('Contents')->not->toContain('Search the textbook');
    expect(Storage::disk('public')->files('textbook-images'))->toHaveCount(1);
    // "Haematology & immunology" finds the Haematology & Oncology subject.
    expect(TextbookChapter::where('slug', 'chapter-30-anaemia')->value('category_id'))->toBe($haematology->id)
        ->and(TextbookChapter::where('slug', 'chapter-90-zero-gravity')->value('category_id'))->toBeNull();
    expect(QuestionContent::html($acs->body))->toContain('<h3>Management</h3>')->toContain('<img src="/storage/textbook-images/');

    // Uploading again updates the same chapters.
    $acs->update(['body' => 'Edited']);
    contentImport(ContentImport::TEXTBOOK, 'textbook-sections.html');
    expect(TextbookChapter::count())->toBe(4)->and($acs->refresh()->body)->toContain('Primary PCI');
});

it('reads textbook files whose chapters are only headings, and can put every chapter in one subject', function () {
    // Numbered like the live subjects: the number is ignored when matching a part.
    $gastro = Category::create(['exam_id' => $this->exam->id, 'name' => '1-Gastroenterology and Hepatology', 'slug' => 'gastro']);
    $rheum = Category::create(['exam_id' => $this->exam->id, 'name' => 'Rheumatology', 'slug' => 'rheumatology']);

    $import = contentImport(ContentImport::TEXTBOOK, 'textbook-headings.html');
    expect($import->imported)->toBe(3);
    $coeliac = TextbookChapter::where('slug', 'chapter-20-coeliac-disease')->firstOrFail();
    expect($coeliac->category_id)->toBe($gastro->id)
        ->and($coeliac->is_published)->toBeFalse()
        ->and($coeliac->body)->toContain('### Complications')->toContain('T-cell lymphoma')->not->toContain('Wilson')
        ->and(TextbookChapter::where('slug', 'chapter-70-gout')->value('category_id'))->toBe($rheum->id);

    contentImport(ContentImport::TEXTBOOK, 'textbook-headings.html', ['category_id' => $rheum->id]);
    expect(TextbookChapter::where('category_id', $rheum->id)->count())->toBe(3)->and(TextbookChapter::count())->toBe(3);
});

it('turns an Image Atlas HTML file with picture data into atlas images', function () {
    Http::fake(['upload.wikimedia.org/*' => Http::response(base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'), 200, ['Content-Type' => 'image/gif'])]);

    $import = contentImport(ContentImport::ATLAS, 'atlas-data.html', ['qbank_id' => $this->qbank->id, 'license' => 'own', 'download' => true]);
    expect($import->status)->toBe('completed')->and($import->total)->toBe(4)->and($import->imported)->toBe(3)->and($import->rejected)->toBe(1)
        ->and(implode(' ', $import->errors ?? []))->toContain('Broken picture');

    $ami = AtlasImage::where('diagnosis', 'Acute mesenteric ischaemia')->firstOrFail();
    expect($ami->title)->toBe('Acute mesenteric ischaemia (axial CT)')
        ->and($ami->subject)->toBe('Gastroenterology')
        ->and($ami->description)->toBe('Pneumatosis intestinalis and portal venous gas.')
        ->and($ami->license)->toBe('cc-by-nc')
        ->and($ami->attribution)->toBe('Case courtesy of Dr A, Radiopaedia.org')
        ->and($ami->source_url)->toBe('https://radiopaedia.org/cases/1')
        ->and($ami->source_name)->toBe('radiopaedia.org')
        ->and($ami->qbank_id)->toBe($this->qbank->id)
        // Not confirmed in the upload: drafts.
        ->and($ami->copyright_confirmed)->toBeFalse()->and($ami->is_published)->toBeFalse()
        ->and($ami->image_path)->toStartWith('atlas/');
    Storage::disk('public')->assertExists($ami->image_path);
    expect(AtlasImage::where('title', 'Psoriasis plaques')->value('license'))->toBe('cc0');
    // The web picture was downloaded and keeps its address as the source.
    expect(AtlasImage::where('title', 'Gout tophi')->value('source_url'))->toBe('https://upload.wikimedia.org/gout.png');

    // Again, confirmed and published: the same images are updated, not duplicated.
    contentImport(ContentImport::ATLAS, 'atlas-data.html', ['license' => 'own', 'confirm' => true, 'publish' => true, 'download' => true]);
    expect(AtlasImage::count())->toBe(3)
        ->and(AtlasImage::where('is_published', true)->count())->toBe(3);
});

it('reads atlas figures with captions, takes the subject from the heading above, and can skip downloads', function () {
    $import = contentImport(ContentImport::ATLAS, 'atlas-figures.html', ['download' => false]);
    expect($import->imported)->toBe(2);
    $bell = AtlasImage::where('title', 'Bell palsy')->firstOrFail();
    expect($bell->diagnosis)->toBe('Bell palsy')->and($bell->subject)->toBe('Neurology')->and($bell->description)->toBe('forehead involved, unlike a stroke');
    $ptx = AtlasImage::where('title', 'Pneumothorax')->firstOrFail();
    expect($ptx->subject)->toBe('Respiratory')->and($ptx->description)->toBe('visible lung edge')
        ->and($ptx->source_url)->toBe('https://commons.wikimedia.org/wiki/File:Pneumothorax.png');

    Http::fake();
    $skipped = contentImport(ContentImport::ATLAS, 'atlas-data.html', ['download' => false]);
    expect($skipped->rejected)->toBe(2)->and(implode(' ', $skipped->errors ?? []))->toContain('downloading was turned off');
    Http::assertNothingSent();
});

it('carries on a long atlas upload from the picture where it stopped', function () {
    Http::fake();
    $import = contentImport(ContentImport::ATLAS, 'atlas-data.html', ['download' => false], ['status' => 'processing', 'processed' => 1]);
    // The first picture was done in an earlier turn: only the others are read now.
    expect($import->processed)->toBe(4)->and(AtlasImage::where('title', 'like', 'Acute%')->exists())->toBeFalse()
        ->and(AtlasImage::where('title', 'Psoriasis plaques')->exists())->toBeTrue();
});

it('offers the HTML uploads in the admin panel and queues them', function () {
    Queue::fake();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($this->admin);

    Livewire::test(ManageTextbookChapters::class)->assertActionVisible('uploadHtml')
        ->callAction('uploadHtml', data: ['exam_id' => $this->exam->id, 'paths' => [UploadedFile::fake()->createWithContent('textbook.html', '<h2>Chapter 1: A</h2><p>B</p>')], 'publish' => true])
        ->assertHasNoActionErrors();
    $textbook = ContentImport::where('type', ContentImport::TEXTBOOK)->firstOrFail();
    expect($textbook->exam_id)->toBe($this->exam->id)->and($textbook->option('publish'))->toBeTrue()->and($textbook->paths[0])->toStartWith('content-imports/');
    Queue::assertPushed(ImportTextbookHtml::class, fn (ImportTextbookHtml $job): bool => $job->importId === $textbook->id);

    Livewire::test(ManageAtlasImages::class)->assertActionVisible('uploadHtml')
        ->callAction('uploadHtml', data: ['paths' => [UploadedFile::fake()->createWithContent('atlas.html', '<img src="https://example.com/a.png">')], 'license' => 'own', 'confirm' => true])
        ->assertHasNoActionErrors();
    $atlas = ContentImport::where('type', ContentImport::ATLAS)->firstOrFail();
    expect($atlas->option('license'))->toBe('own')->and($atlas->option('confirm'))->toBeTrue();
    Queue::assertPushed(ImportAtlasHtml::class);

    // Students cannot reach either page.
    $student = User::factory()->create();
    $student->assignRole('student');
    $this->actingAs($student)->get('/admin/textbook-chapters')->assertForbidden();
});

it('finds atlas images by every word of an MCQ search, in any order', function () {
    // Regression: the whole search had to appear as one phrase, so MCQ links found nothing.
    $live = ['license' => 'own', 'copyright_confirmed' => true, 'is_published' => true];
    AtlasImage::create(['title' => 'Acute mesenteric ischaemia (axial CT)', 'image_path' => 'atlas/a.png', ...$live]);
    AtlasImage::create(['title' => 'Acute pancreatitis', 'description' => 'Peripancreatic fat stranding on axial CT', 'image_path' => 'atlas/b.png', ...$live]);
    $student = User::factory()->create();
    grantAccess($student, $this->qbank);
    $this->actingAs($student)->post('/exam', ['exam_id' => $this->exam->id]);

    $this->get('/image-atlas?q='.rawurlencode('Acute mesenteric ischaemia axial'))->assertInertia(fn (Assert $page) => $page
        ->has('images.data', 1)->where('images.data.0.title', 'Acute mesenteric ischaemia (axial CT)'));
    $this->get('/image-atlas?q='.rawurlencode('axial CT of the acute'))->assertInertia(fn (Assert $page) => $page->has('images.data', 2));
});

it('reads textbook part banners, two-part chapter headings and the page colours of its diagrams', function () {
    $chapters = (new TextbookHtmlParser)->parse((string) file_get_contents(base_path('tests/fixtures/textbook-part-banners.html')));

    expect(array_column($chapters, 'title'))->toBe(['Chapter 1: Acute coronary syndromes', 'Chapter 2: Atrial fibrillation', 'Chapter 3: Eczema'])
        // The <header id="part-…"> banner names the part, though other headers are dropped.
        ->and(array_column($chapters, 'part'))->toBe(['Cardiology', 'Cardiology', 'Dermatology'])
        ->and($chapters[0]['body'])->not->toContain('SHOULD NOT APPEAR')->not->toContain('Search the textbook');

    $diagrams = Storage::disk('public')->files('question-diagrams');
    expect($diagrams)->toHaveCount(1);
    // Saved as an image, the diagram keeps the colours of the page's light theme and of its part.
    expect(Storage::disk('public')->get($diagrams[0]))->not->toContain('var(')
        ->toContain('fill="#1B2233"')->toContain('fill="#C1263F"')->toContain('stroke="#D32F2F"')->toContain('stroke="#123456"');
});

it('reads an atlas whose pictures are kept in separate blocks next to a list of their details', function () {
    $import = contentImport(ContentImport::ATLAS, 'atlas-blocks.html', ['qbank_id' => $this->qbank->id, 'license' => 'own']);
    // The third entry has no picture block, so it is not a picture.
    expect($import->status)->toBe('completed')->and($import->total)->toBe(2)->and($import->imported)->toBe(2);

    $block = AtlasImage::where('diagnosis', 'Bifascicular block: RBBB + left anterior fascicular block')->firstOrFail();
    expect($block->title)->toBe('Bifascicular block: RBBB + left anterior fascicular block')
        // The section key "ecg" is named by the page's section list.
        ->and($block->subject)->toBe('ECG')
        ->and($block->description)->toBe("• Broad QRS with RSR′ in V1\n• Left axis deviation\n\nExam pearl: RBBB + LAFB + 1st-degree AV block is called 'trifascicular'.")
        ->and($block->image_path)->toStartWith('atlas/');
    Storage::disk('public')->assertExists($block->image_path);
    expect(AtlasImage::where('diagnosis', 'Constrictive pericarditis (chest X-ray)')->value('description'))
        ->toBe("• Pericardial calcification\n\nSource correction: Calcification is not clearly visible on this PA film.")
        ->and(AtlasImage::where('subject', 'X-ray')->count())->toBe(1);

    // Uploading again updates the same pictures.
    contentImport(ContentImport::ATLAS, 'atlas-blocks.html', ['qbank_id' => $this->qbank->id]);
    expect(AtlasImage::count())->toBe(2);
});
