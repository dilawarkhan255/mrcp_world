<?php

namespace App\Support;

use App\Models\SeasonalTheme;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The seasonal look of the public pages today (shared prop `season`, components/landing/SeasonalTheme.vue):
 * the calendar in System → Seasonal themes decides, by UK date; a festival beats the season
 * (SeasonalTheme::THEMES order). SEASONAL_THEMES=false switches every theme off.
 */
final class SeasonalThemes
{
    private const CACHE_KEY = 'seasonal-theme:';

    /** @return array{theme: string, name: string, year: int, message: string|null}|null */
    public static function current(?Carbon $now = null): ?array
    {
        if (! config('student.seasonal_themes', true)) {
            return null;
        }
        $day = ($now ?? now())->copy()->setTimezone('Europe/London')->startOfDay();

        $version = (int) Cache::get(self::CACHE_KEY.'version', 0);

        return Cache::remember(self::CACHE_KEY.$version.':'.$day->toDateString(), now()->addMinutes(30), fn (): array|false => self::pick($day)) ?: null;
    }

    /** After an edit of the calendar: every cached day is read again. */
    public static function forget(): void
    {
        Cache::forever(self::CACHE_KEY.'version', (int) Cache::get(self::CACHE_KEY.'version', 0) + 1);
    }

    /** @return array{theme: string, name: string, year: int, message: string|null}|false False (not null) so the cache keeps "no theme" too. */
    private static function pick(Carbon $day): array|false
    {
        try {
            if (! Schema::hasTable('seasonal_themes')) {
                return false;
            }
            $order = array_flip(array_keys(SeasonalTheme::THEMES));
            $line = SeasonalTheme::where('is_active', true)->get()
                ->filter(fn (SeasonalTheme $line): bool => isset($order[$line->theme]) && $line->covers($day))
                ->sortBy(fn (SeasonalTheme $line): int => $order[$line->theme])
                ->first();
        } catch (Throwable) {
            // A missing table or a database hiccup only means no decoration.
            return false;
        }

        // "year": the year a New Year theme greets (2027 from 31 December 2026).
        return $line === null ? false : [
            'theme' => $line->theme,
            'name' => $line->name,
            'year' => (int) ($day->month === 12 ? $day->year + 1 : $day->year),
            'message' => filled($line->message) ? trim((string) $line->message) : null,
        ];
    }
}
