<?php

namespace App\Jobs;

use App\Models\AtlasImage;
use App\Models\ContentImport;
use App\Models\User;
use App\Services\AtlasHtmlParser;
use App\Support\EmbeddedImage;
use App\Support\Notify;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns uploaded Image Atlas HTML files into atlas images
 * (App\Services\AtlasHtmlParser reads them; no script is run). Pictures written
 * into the page are saved directly; pictures at a web address are downloaded
 * when the upload allows it. A picture is found again by its content, so
 * uploading the file again updates the same images. Work is done in turns of
 * a few minutes: a long upload (many downloads) carries on in a new job from
 * where it stopped, so it never outlives the worker.
 */
class ImportAtlasHtml implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 3;

    public const MAX_BYTES = 512 * 1024 * 1024;

    /** Seconds of work per turn. */
    public const TURN_SECONDS = 240;

    private const LICENSES = [
        '/cc0|public\s*domain/i' => 'cc0',
        '/by[-\s]*nc/i' => 'cc-by-nc',
        '/by[-\s]*sa/i' => 'cc-by-sa',
        '/cc[-\s]*by|creative\s*commons\s*attribution/i' => 'cc-by',
        '/permission/i' => 'permission',
        '/^own\b|our own/i' => 'own',
    ];

    public function __construct(public int $importId)
    {
        $this->onQueue('imports');
    }

    public function handle(AtlasHtmlParser $parser): void
    {
        $started = microtime(true);
        $import = ContentImport::find($this->importId);
        if ($import === null || in_array($import->status, ['completed', 'failed'], true) || $import->type !== ContentImport::ATLAS) {
            return;
        }
        $user = User::find($import->user_id);
        if (! $user?->can('create', AtlasImage::class)) {
            $this->finish($import, 'failed', 'The uploader can no longer add atlas images.');

            return;
        }
        $import->update(['status' => 'processing']);
        ini_set('memory_limit', '1536M');

        $errors = $import->errors ?? [];
        // Pictures are numbered across all files; those before $import->processed were done in an earlier turn.
        $index = 0;
        foreach ($import->paths as $path) {
            $disk = Storage::disk('local');
            if (! $disk->exists($path) || $disk->size($path) > self::MAX_BYTES) {
                if ($import->processed === 0) {
                    $errors[] = basename($path).': the file is missing or larger than 512 MB.';
                }

                continue;
            }
            $html = (string) $disk->get($path);
            $found = 0;
            foreach ($parser->items($html) as $item) {
                $found++;
                $index++;
                if ($index <= $import->processed) {
                    continue;
                }
                if (microtime(true) - $started > self::TURN_SECONDS) {
                    // Carry on in a new job from this picture.
                    $import->errors = array_slice($errors, 0, 100);
                    $import->total = max($import->total, $index);
                    $import->save();
                    self::dispatch($import->id);

                    return;
                }
                $error = $this->save($item, $index, $import);
                if ($error === null) {
                    $import->imported++;
                } else {
                    $import->rejected++;
                    $errors[] = $error;
                }
                $import->processed = $index;
                if ($index % 25 === 0) {
                    $import->errors = array_slice($errors, 0, 100);
                    $import->save();
                }
            }
            unset($html);
            if ($found === 0) {
                $errors[] = basename($path).': no pictures found.';
            }
        }
        $import->total = $index;
        if ($index === 0) {
            $import->errors = array_values(array_unique($errors));
            $this->finish($import, 'failed', $errors[0] ?? 'No pictures found.');

            return;
        }

        $import->errors = array_slice($errors, 0, 100);
        $this->finish($import, $import->imported > 0 ? 'completed' : 'failed', $import->imported > 0 ? null : ($errors[0] ?? 'No picture could be saved.'));
    }

    /**
     * Saves one picture; returns why it was skipped, or null.
     *
     * @param  array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}  $item
     */
    private function save(array $item, int $number, ContentImport $import): ?string
    {
        $label = 'Picture '.$number.($item['title'] !== '' ? ' ('.Str::limit($item['title'], 60).')' : '');
        $isData = str_starts_with(strtolower(substr($item['src'], 0, 11)), 'data:image/');
        if (! $isData && ! $import->option('download', true)) {
            return $label.': a web address, and downloading was turned off.';
        }
        $path = $isData ? EmbeddedImage::fromDataUri($item['src'], AtlasImage::DIRECTORY) : EmbeddedImage::fromUrl($item['src'], AtlasImage::DIRECTORY);
        if ($path === null) {
            return $label.': '.($isData ? 'not a JPEG, PNG, GIF or WebP picture (or over 15 MB).' : 'could not be downloaded as a JPEG, PNG, GIF or WebP picture.');
        }

        $licence = $this->licence($item['license']) ?? (string) $import->option('license', 'unknown');
        $confirm = (bool) $import->option('confirm', false) && $licence !== 'unknown';
        $title = $item['title'] !== '' ? $item['title'] : ($item['diagnosis'] !== '' ? $item['diagnosis'] : 'Atlas image '.$number);
        if ($item['modality'] !== '' && stripos($title, $item['modality']) === false && mb_strlen($item['modality']) <= 40) {
            $title .= ' ('.$item['modality'].')';
        }
        $sourceUrl = preg_match('#^https?://#i', $item['source']) === 1 ? $item['source'] : (! $isData ? $item['src'] : (string) $import->option('source_url', ''));

        $image = AtlasImage::where('image_path', $path)->first() ?? new AtlasImage(['image_path' => $path]);
        $image->fill([
            'qbank_id' => $import->option('qbank_id'),
            'title' => Str::limit($title, 250, ''),
            'diagnosis' => $item['diagnosis'] !== '' ? Str::limit($item['diagnosis'], 250, '') : $image->diagnosis,
            'subject' => Str::limit((string) ($import->option('subject') ?: $item['subject']), 100, '') ?: $image->subject,
            'description' => $item['description'] !== '' ? $item['description'] : $image->description,
            'source_name' => Str::limit((string) ($import->option('source_name') ?: ($sourceUrl !== '' ? parse_url($sourceUrl, PHP_URL_HOST) : '')), 250, '') ?: $image->source_name,
            'source_url' => $sourceUrl !== '' ? Str::limit($sourceUrl, 2048, '') : $image->source_url,
            'license' => $licence === 'unknown' && $image->exists ? $image->license : $licence,
            'attribution' => Str::limit($item['credit'] !== '' ? $item['credit'] : (string) $import->option('attribution', ''), 500, '') ?: $image->attribution,
        ]);
        if ($confirm) {
            $image->copyright_confirmed = true;
        }
        $image->is_published = (bool) $import->option('publish', false) && $image->copyright_confirmed && $image->license !== 'unknown'
            ? true : (bool) $image->is_published;
        try {
            $image->save();
        } catch (Throwable $exception) {
            return $label.': '.Str::limit($exception->getMessage(), 200);
        }

        return null;
    }

    /** The licence key of a licence written in the page ("CC BY-SA 4.0" → cc-by-sa), or null. */
    private function licence(string $text): ?string
    {
        if ($text === '') {
            return null;
        }
        if (array_key_exists(strtolower($text), AtlasImage::LICENSES)) {
            return strtolower($text);
        }
        foreach (self::LICENSES as $pattern => $key) {
            if (preg_match($pattern, $text) === 1) {
                return $key;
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
            ? $import->imported.' of '.$import->total.' pictures saved'.($import->rejected > 0 ? ', '.$import->rejected.' skipped' : '').'. '
                .((bool) $import->option('confirm', false) ? '' : 'They are drafts: confirm the copyright before publishing.')
            : (string) $failure;
        Notify::staff([$user], ($status === 'completed' ? 'Image Atlas upload finished' : 'Image Atlas upload failed').' (#'.$import->id.')', $body, '/admin/atlas-images', 'heroicon-o-photo', $status === 'completed' ? 'success' : 'danger');
    }

    public function failed(?Throwable $exception): void
    {
        $import = ContentImport::find($this->importId);
        if ($import !== null) {
            $this->finish($import, 'failed', 'The atlas upload stopped. Upload the file again: pictures already saved are updated, not duplicated.');
        }
    }
}
