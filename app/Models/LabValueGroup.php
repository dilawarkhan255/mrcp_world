<?php

namespace App\Models;

use App\Support\LabValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of normal lab values (Full blood count, Liver function…), edited in Content → Lab values.
 *
 * @property int $id
 * @property string $title
 * @property int $sort_order
 */
class LabValueGroup extends Model
{
    protected $fillable = ['title', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => LabValues::forget());
        static::deleted(fn () => LabValues::forget());
    }

    /** @return HasMany<LabValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(LabValue::class)->orderBy('sort_order')->orderBy('id');
    }
}
