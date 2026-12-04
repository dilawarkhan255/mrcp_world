<?php

namespace App\Filament\Support;

use App\Models\ContentImport;
use Filament\Forms;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The private HTML file field of the Textbook and Image Atlas "Upload HTML"
 * actions, and the record that queues the upload.
 */
final class ContentImportUpload
{
    public static function field(string $label, int $maxKilobytes): Forms\Components\FileUpload
    {
        return Forms\Components\FileUpload::make('paths')->label($label)
            ->disk('local')->directory(ContentImport::DIRECTORY)->visibility('private')
            ->multiple()->maxFiles(10)->maxSize($maxKilobytes)
            ->acceptedFileTypes(['text/html', 'application/xhtml+xml', 'text/plain', 'application/octet-stream'])->rules(['extensions:html,htm'])
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.html')
            ->required();
    }

    /**
     * @param  array<string, mixed>  $data  the form data: paths and the options
     * @param  list<string>  $options  the option keys to keep
     */
    public static function record(string $type, array $data, array $options): ContentImport
    {
        return ContentImport::create([
            'user_id' => auth()->id(),
            'type' => $type,
            'exam_id' => $data['exam_id'] ?? null,
            'paths' => array_values(array_map('strval', (array) $data['paths'])),
            'options' => array_intersect_key($data, array_flip($options)),
        ]);
    }
}
