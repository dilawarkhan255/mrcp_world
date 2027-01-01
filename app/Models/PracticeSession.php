<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticeSession extends Model
{
    public const MODE_PRACTICE = 'practice';

    public const MODE_MOCK = 'mock';

    public const MODE_REVIEW = 'review';

    /** @var list<string> */
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime', 'started_at' => 'datetime', 'expires_at' => 'datetime',
            'full_exam_id' => 'integer', 'paper' => 'integer',
            'strict' => 'boolean', 'strict_warnings' => 'integer', 'strict_left_at' => 'datetime', 'failed_at' => 'datetime',
        ];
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

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<PastPaper, $this> */
    public function pastPaper(): BelongsTo
    {
        return $this->belongsTo(PastPaper::class);
    }

    /** @return HasMany<PracticeItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PracticeItem::class);
    }

    /** Part of a full exam (Paper 1 + Paper 2): full_exam_id is the id of its Paper 1. */
    public function isFullExamPaper(): bool
    {
        return $this->full_exam_id !== null;
    }

    public function isMock(): bool
    {
        return $this->mode === self::MODE_MOCK;
    }

    /** A running mock keeps every answer's right or wrong hidden until it closes. */
    public function hidesAnswers(): bool
    {
        return $this->mode === self::MODE_MOCK && $this->completed_at === null;
    }

    /**
     * Leave out the answers of running mocks from a query on sessions (`$table` is the sessions
     * table or its alias): otherwise a score, the review queue or a chart tells the student
     * mid-mock whether an answer was right (2027-01-01). They count once the mock closes.
     *
     * @template TQuery of \Illuminate\Database\Query\Builder|\Illuminate\Database\Eloquent\Builder<self>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function revealedOnly($query, string $table = 'ps')
    {
        return $query->where(fn ($shown) => $shown->where($table.'.mode', '!=', self::MODE_MOCK)->orWhereNotNull($table.'.completed_at'));
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Seconds left before the mock closes, never negative. */
    public function remainingSeconds(): int
    {
        if ($this->expires_at === null) {
            return 0;
        }

        return (int) max(0, now()->diffInSeconds($this->expires_at, false));
    }
}
