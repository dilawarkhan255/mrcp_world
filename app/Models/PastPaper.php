<?php

namespace App\Models;

use App\Support\SubjectNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PastPaper extends Model
{
    /** @var list<string> */
    protected $fillable = ['exam_id', 'title', 'slug', 'year', 'sitting', 'description', 'image_path', 'is_published'];

    public const IMAGE_DISK = 'public';

    public const IMAGE_DIRECTORY = 'past-papers';

    /** Years typed as a stand-in when a set has no real sitting (uploads used 1900, one form 2000). */
    public const PLACEHOLDER_YEARS = [1900, 2000];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'year' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (PastPaper $paper) {
            if ($paper->image_path !== null && (! str_starts_with($paper->image_path, self::IMAGE_DIRECTORY.'/') || str_contains($paper->image_path, '..'))) {
                throw ValidationException::withMessages(['image_path' => 'Upload the cover image through the paper form.']);
            }
            if (Exam::whereKey($paper->exam_id)->whereNotNull('content_exam_id')->exists()) {
                throw ValidationException::withMessages(['exam_id' => 'This exam shares another exam\'s question bank. Add the paper to that exam instead.']);
            }
        });
        static::updating(function (PastPaper $paper) {
            if ($paper->isDirty('exam_id') && ($paper->questions()->withTrashed()->exists() || QuestionImport::where('past_paper_id', $paper->id)->exists() || PracticeSession::where('past_paper_id', $paper->id)->exists())) {
                throw ValidationException::withMessages(['exam_id' => 'A paper with content or sessions cannot be moved to another exam.']);
            }
        });
    }

    /** Public address of the cover image, or null. */
    public function imageUrl(): ?string
    {
        return $this->image_path === null ? null : Storage::disk(self::IMAGE_DISK)->url($this->image_path);
    }

    /**
     * The real year of the sitting: the year field when it is a real one, else a year in the
     * title ("MRCP 1 September 2026 past paper"), else null (a subject-wise set).
     */
    public function realYear(): ?int
    {
        $latest = (int) now()->year + 1;
        $real = fn (int $year): bool => $year >= 1990 && $year <= $latest && ! in_array($year, self::PLACEHOLDER_YEARS, true);
        if ($real((int) $this->year)) {
            return (int) $this->year;
        }
        if (preg_match_all('/\b((?:19|20)\d{2})\b/u', (string) $this->title, $matches) > 0) {
            foreach ($matches[1] as $year) {
                if ($real((int) $year)) {
                    return (int) $year;
                }
            }
        }

        return null;
    }

    /** A real dated past paper, not a subject-wise set of past paper MCQs. */
    public function isDated(): bool
    {
        return $this->realYear() !== null;
    }

    /**
     * The title shown to students: no list number ("01-"), British spelling, and a subject set
     * loses its "past paper(s)" ending ("02-Neurology pastpapers" → "Neurology"). The stored title stays.
     */
    public function displayTitle(): string
    {
        $title = SubjectNames::tidy((string) $this->title)['name'];
        if (! $this->isDated()) {
            $title = trim((string) preg_replace('/[\s,\-:]*\bpast\s*papers?\s*$/iu', '', $title));
        }

        return $title !== '' ? $title : (string) $this->title;
    }

    /**
     * Published papers with at least one published MCQ, split into real dated papers and
     * subject sets, per exam id.
     *
     * @param  iterable<int>  $examIds
     * @return array{papers: int, sets: int}
     */
    public static function counts(iterable $examIds): array
    {
        $ids = collect($examIds)->map(fn ($id): int => (int) $id)->unique()->values();
        $papers = self::where('is_published', true)->whereIn('exam_id', $ids)
            ->whereHas('questions', fn ($query) => $query->where('is_published', true))
            ->get(['id', 'title', 'year']);
        $dated = $papers->filter(fn (PastPaper $paper): bool => $paper->isDated())->count();

        return ['papers' => $dated, 'sets' => $papers->count() - $dated];
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
