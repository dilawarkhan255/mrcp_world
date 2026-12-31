<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['exam_id', 'name', 'slug', 'sort_order', 'is_hidden'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_hidden' => 'boolean'];
    }

    /**
     * Subjects students and visitors may see (not a test subject or the upload bin).
     *
     * @param  Builder<Category>  $query
     */
    public function scopeShown(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_hidden'), false);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (Exam::whereKey($category->exam_id)->whereNotNull('content_exam_id')->exists()) {
                throw ValidationException::withMessages(['exam_id' => 'This exam shares another exam\'s question bank. Add the subject to that exam instead.']);
            }
        });
        static::updating(function (Category $category) {
            if ($category->isDirty('exam_id') && $category->questions()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['exam_id' => 'A category containing questions cannot be moved to another exam.']);
            }
        });
    }

    /** @return BelongsTo<Exam, $this> */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }
}
