<?php

namespace App\Models;

use App\Support\SeasonalThemes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line of the seasonal theme calendar (System → Seasonal themes): which look the
 * public pages get between two dates. Yearly lines repeat on the same days every year.
 *
 * @property int $id
 * @property string $name
 * @property string $theme
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property bool $repeats_yearly
 * @property bool $is_active
 * @property string|null $notes
 * @property string|null $message
 */
class SeasonalTheme extends Model
{
    /** Theme => label, the first wins when two lines cover the same day (a festival beats the season). */
    public const THEMES = [
        'eid' => 'Eid (emerald and gold: crescent, lanterns, golden lights, "Eid Mubarak")',
        'ramadan' => 'Ramadan (night blue and gold: crescent, lanterns, golden lights, "Ramadan Mubarak")',
        'new-year' => 'New Year (navy and gold: fireworks, sparkles, "Happy New Year")',
        'christmas' => 'Christmas (red and gold: lit tree, Santa, coloured lights, snow, "Merry Christmas")',
        'winter' => 'Winter (icy blue: falling snow)',
        'autumn' => 'Autumn (orange: falling leaves)',
        'summer' => 'Summer (warm gold: the sun)',
        'spring' => 'Spring (blossom pink: falling petals)',
    ];

    protected $fillable = ['name', 'theme', 'starts_on', 'ends_on', 'repeats_yearly', 'is_active', 'message', 'notes'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'repeats_yearly' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // The public pages pick up a change at once.
        static::saved(fn () => SeasonalThemes::forget());
        static::deleted(fn () => SeasonalThemes::forget());
    }

    /** Whether the line covers this day (yearly lines by day and month, also across New Year). */
    public function covers(Carbon $day): bool
    {
        if (! $this->repeats_yearly) {
            return $day->toDateString() >= $this->starts_on->toDateString() && $day->toDateString() <= $this->ends_on->toDateString();
        }
        $today = $day->format('md');
        $start = $this->starts_on->format('md');
        $end = $this->ends_on->format('md');

        return $start <= $end ? ($today >= $start && $today <= $end) : ($today >= $start || $today <= $end);
    }
}
