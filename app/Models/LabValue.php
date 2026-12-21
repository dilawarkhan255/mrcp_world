<?php

namespace App\Models;

use App\Support\LabValues;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One normal lab value: test, range and unit, inside a LabValueGroup.
 *
 * @property int $id
 * @property int $lab_value_group_id
 * @property string $test
 * @property string $range
 * @property string|null $unit
 * @property int $sort_order
 */
class LabValue extends Model
{
    protected $fillable = ['lab_value_group_id', 'test', 'range', 'unit', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => LabValues::forget());
        static::deleted(fn () => LabValues::forget());
    }

    /** @return BelongsTo<LabValueGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LabValueGroup::class, 'lab_value_group_id');
    }
}
