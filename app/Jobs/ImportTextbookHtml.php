<?php

namespace App\Jobs;

use App\Models\Category;
use App\Models\ContentImport;
use App\Models\TextbookChapter;
use App\Models\User;
use App\Services\TextbookHtmlParser;
use App\Support\Notify;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns uploaded Extended Textbook HTML files into chapters of one exam
 * (App\Services\TextbookHtmlParser reads them; no script is run). A chapter's
 * subject comes from its part ("Part 4: Gastroenterology & hepatology"), matched
 * loosely to the exam's subjects, unless the upload names one subject for all.
 * A chapter keeps the id from the file as its address, so uploading the file
 * again updates the same chapters.
 */
class ImportTextbookHtml implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 2;

    public const MAX_BYTES = 100 * 1024 * 1024;

    public function __construct(public int $importId)
    {
        $this->onQueue('imports');
    }

    public function handle(TextbookHtmlParser $parser): void
    {
        $import = ContentImport::find($this->importId);
        if ($import === null || $import->status === 'completed' || $import->type !== ContentImport::TEXTBOOK) {
            return;
        }
        $user = User::find($import->user_id);
        if (! $user?->can('create', TextbookChapter::class) || $import->exam_id === null) {
            $this->finish($import, 'failed', 'The uploader can no longer add textbook chapters.');

            return;
        }
        $import->update(['status' => 'processing']);
        ini_set('memory_limit', '1536M');

        $categories = Category::where('exam_id', $import->exam_id)->pluck('name', 'id')
            // A numbered subject ("1-Gastroenterology and Hepatology") matches its name without the number.
            ->map(fn (string $name): string => ImportQuestionsFromPdf::subjectKey(preg_replace('/^\s*\d+\s*[-.):]\s*/u', '', $name) ?? $name))->all();
        $forced = $import->option('category_id') !== null ? (int) $import->option('category_id') : null;
        $publish = (bool) $import->option('publish', false);
        $errors = [];
        $total = $imported = 0;
        $unmatched = [];

        foreach ($import->paths as $path) {
            $disk = Storage::disk('local');
            if (! $disk->exists($path) || $disk->size($path) > self::MAX_BYTES) {
                $errors[] = basename($path).': the file is missing or larger than 100 MB.';

                continue;
            }
            $chapters = $parser->parse((string) $disk->get($path));
            if ($chapters === []) {
                $errors[] = basename($path).': no chapters found. Chapters need a heading such as "Chapter 1: …" or an id such as chapter-1-….';

                continue;
            }
            foreach ($chapters as $index => $data) {
                $total++;
                $category = $forced ?? $this->subject($data['part'], $categories);
                if ($category === null && $data['part'] !== '') {
                    $unmatched[$data['part']] = true;
                }
                $chapter = TextbookChapter::firstOrNew(['exam_id' => $import->exam_id, 'slug' => $data['key']]);
                $chapter->fill([
                    'title' => $data['title'],
                    'summary' => $data['summary'] !== '' ? $data['summary'] : $chapter->summary,
                    'body' => $data['body'],
                    'category_id' => $category ?? $chapter->category_id,
                    'sort_order' => $data['number'] ?? ($index + 1),
                    'is_published' => $publish || (bool) $chapter->is_published,
                ]);
                try {
                    $chapter->save();
                    $imported++;
                } catch (Throwable $exception) {
                    $errors[] = Str::limit($data['title'], 80).': '.Str::limit($exception->getMessage(), 200);
                }
            }
        }
        if ($unmatched !== []) {
            $errors[] = 'No subject of this exam matches these parts, so their chapters have no subject (choose one in Edit): '.implode(', ', array_keys($unmatched)).'.';
        }

        $import->fill(['total' => $total, 'processed' => $total, 'imported' => $imported, 'rejected' => $total - $imported, 'errors' => array_slice($errors, 0, 100)]);
        $this->finish($import, $imported > 0 ? 'completed' : 'failed', $imported > 0 ? null : ($errors[0] ?? 'No chapters found.'));
    }

    /**
     * The subject of a part: the same name ("&" or "and", case and punctuation
     * aside), else the first named subject in it ("Haematology & immunology" →
     * Haematology & Oncology).
     *
     * @param  array<int, string>  $categories  subject keys by id
     */
    private function subject(string $part, array $categories): ?int
    {
        if ($part === '') {
            return null;
        }
        $exact = array_search(ImportQuestionsFromPdf::subjectKey($part), $categories, true);
        if ($exact !== false) {
            return (int) $exact;
        }
        foreach (preg_split('/\s*(?:,|&|\/|\band\b)\s*/iu', $part) ?: [] as $piece) {
            $key = ImportQuestionsFromPdf::subjectKey($piece);
            if (strlen($key) < 4) {
                continue;
            }
            foreach ($categories as $id => $category) {
                if (str_starts_with($category, $key) || str_starts_with($key, $category)) {
                    return (int) $id;
                }
            }
        }

        return null;
    }

    private function finish(ContentImport $import, string $status, ?string $failure): void
    {
        $import->fill(['status' => $status, 'failure' => $failure])->save();
        $user = User::find($import->user_id);
        if ($user === null) {
            return;
        }
        $body = $status === 'completed'
            ? $import->imported.' chapters saved'.($import->rejected > 0 ? ', '.$import->rejected.' not saved' : '').'.'.($import->errors ? ' '.Str::limit(implode(' ', $import->errors), 400) : '')
            : (string) $failure;
        Notify::staff([$user], ($status === 'completed' ? 'Textbook upload finished' : 'Textbook upload failed').' (#'.$import->id.')', $body, '/admin/textbook-chapters', 'heroicon-o-book-open', $status === 'completed' ? 'success' : 'danger');
    }

    public function failed(?Throwable $exception): void
    {
        $import = ContentImport::find($this->importId);
        if ($import !== null) {
            $this->finish($import, 'failed', 'The textbook upload stopped. Upload the file again: chapters already saved are updated, not duplicated.');
        }
    }
}
