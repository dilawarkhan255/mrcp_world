<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Challenge a friend: the same MCQs for everyone who opens the link (App\Services\Challenges). */
class Challenge extends Model
{
    protected $fillable = ['token', 'user_id', 'exam_id', 'category_id', 'question_ids'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['question_ids' => 'array'];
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

    /** @return HasMany<ChallengeEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(ChallengeEntry::class);
    }
}
