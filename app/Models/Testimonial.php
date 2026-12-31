<?php

namespace App\Models;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A real student review, entered by an admin with the student's permission (never invented).
 * The home page shows the published ones; with none the section is hidden.
 *
 * @property int $id
 * @property string $name
 * @property string|null $detail
 * @property string $quote
 * @property bool $is_published
 * @property int $sort_order
 */
class Testimonial extends Model
{
    protected $fillable = ['name', 'detail', 'quote', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => PublicCache::flush());
        static::deleted(fn () => PublicCache::flush());
    }

    /** @param  Builder<Testimonial>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return list<array{name: string, detail: string, quote: string}> the published reviews for the home page */
    public static function forLanding(): array
    {
        return PublicCache::remember('landing-testimonials', fn (): array => self::published()->orderBy('sort_order')->orderBy('id')->limit(9)->get()
            ->map(fn (self $item): array => ['name' => $item->name, 'detail' => (string) $item->detail, 'quote' => $item->quote])->all());
    }
}
