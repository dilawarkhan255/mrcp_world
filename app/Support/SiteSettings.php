<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Small switches admins change in the panel, kept in `site_settings` (key → value) and cached
 * until they change. A missing table or a database hiccup gives the default.
 */
final class SiteSettings
{
    public const SEASONAL_THEMES = 'seasonal_themes_enabled';

    private const CACHE_KEY = 'site-settings';

    public static function bool(string $key, bool $default): bool
    {
        $value = self::all()[$key] ?? null;

        return $value === null ? $default : $value === '1';
    }

    public static function setBool(string $key, bool $value): void
    {
        DB::table('site_settings')->updateOrInsert(['key' => $key], ['value' => $value ? '1' : '0', 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget(self::CACHE_KEY);
    }

    public static function string(string $key): ?string
    {
        $value = trim((string) (self::all()[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    /** Saves a text setting; an empty value removes it (the default comes back). */
    public static function setString(string $key, ?string $value): void
    {
        $value = trim((string) $value);
        if ($value === '') {
            DB::table('site_settings')->where('key', $key)->delete();
        } else {
            DB::table('site_settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        }
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, string|null> */
    private static function all(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn (): array => Schema::hasTable('site_settings')
                ? DB::table('site_settings')->pluck('value', 'key')->map(fn ($value) => $value === null ? null : (string) $value)->all()
                : []);
        } catch (Throwable) {
            return [];
        }
    }
}
