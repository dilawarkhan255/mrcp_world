<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * An HTML upload for the Extended Textbook or the Image Atlas, read in the queue.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $type textbook | atlas
 * @property int|null $exam_id
 * @property list<string> $paths private files in content-imports/
 * @property array<string, mixed>|null $options
 * @property string $status pending | processing | completed | failed
 * @property int $total
 * @property int $processed
 * @property int $imported
 * @property int $rejected
 * @property list<string>|null $errors
 * @property string|null $failure
 */
class ContentImport extends Model
{
    public const TEXTBOOK = 'textbook';

    public const ATLAS = 'atlas';

    public const DIRECTORY = 'content-imports';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paths' => 'array', 'options' => 'array', 'errors' => 'array'];
    }

    protected static function booted(): void
    {
        static::saving(function (ContentImport $import) {
            foreach ($import->paths as $path) {
                if (! str_starts_with($path, self::DIRECTORY.'/') || str_contains($path, '..')) {
                    throw ValidationException::withMessages(['paths' => 'Select a private content import file.']);
                }
            }
            if (! in_array($import->type, [self::TEXTBOOK, self::ATLAS], true)) {
                throw ValidationException::withMessages(['type' => 'Unknown upload type.']);
            }
        });
        // A deleted upload record takes its private files with it.
        static::deleted(function (ContentImport $import) {
            Storage::disk('local')->delete(array_values(array_filter($import->paths, fn (string $path): bool => str_starts_with($path, self::DIRECTORY.'/'))));
        });
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
