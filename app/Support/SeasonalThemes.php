<?php

namespace App\Support;

use App\Models\SeasonalTheme;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The seasonal look of the public pages today (shared prop `season`, components/landing/SeasonalTheme.vue):
 * the calendar in System → Seasonal themes decides, by UK date; a festival beats the season
 * (SeasonalTheme::THEMES order). The On/Off switch on that page (SiteSettings::SEASONAL_THEMES) and
 * SEASONAL_THEMES=false switch every theme off without changing the calendar.
 */
final class SeasonalThemes
{
    private const CACHE_KEY = 'seasonal-theme:';

    /** @return array{theme: string, name: string, year: int, message: string|null}|null */
    public static function current(?Carbon $now = null): ?array
    {
        if (! self::enabled()) {
            return null;
        }
        $day = ($now ?? now())->copy()->setTimezone('Europe/London')->startOfDay();

        $version = (int) Cache::get(self::CACHE_KEY.'version', 0);

        return Cache::remember(self::CACHE_KEY.$version.':'.$day->toDateString(), now()->addMinutes(30), fn (): array|false => self::pick($day)) ?: null;
    }

    /** The admin's On/Off switch (on until first turned off) and the SEASONAL_THEMES setting. */
    public static function enabled(): bool
    {
        return (bool) config('student.seasonal_themes', true) && self::switchedOn();
    }

    /** The admin's switch alone (the dashboard button and the Seasonal themes page show it). */
    public static function switchedOn(): bool
    {
        return SiteSettings::bool(SiteSettings::SEASONAL_THEMES, true);
    }

    /**
     * Flips the admin's switch, the calendar unchanged, and shows one short alert that says
     * the new state (it closes by itself after 3 seconds). Returns the new state.
     */
    public static function toggle(): bool
    {
        $on = ! self::switchedOn();
        SiteSettings::setBool(SiteSettings::SEASONAL_THEMES, $on);
        self::forget();

        $alert = Notification::make()->duration(3000)
            ->title($on ? 'Seasonal themes are ON' : 'Seasonal themes are OFF')
            ->body($on ? 'The public pages follow the calendar again.' : 'The public pages have their normal look. The calendar is kept.');
        ($on ? $alert->success() : $alert->icon('heroicon-o-no-symbol')->iconColor('gray'))->send();

        return $on;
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
