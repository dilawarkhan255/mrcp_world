<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache of the data many pages read on every load: the home page and exam pages
 * (totals, subjects, plans, the sample MCQ) and the student sidebar's subjects with their counts.
 * Kept TTL_MINUTES at most; flush() (a new version, so every key is fresh) runs when an admin
 * changes a plan, Qbank, exam, subject, paper, chapter, picture or an MCQ that students see
 * (AppServiceProvider), and on stats:refresh.
 */
final class PublicCache
{
    public const TTL_MINUTES = 10;

    private const VERSION_KEY = 'public-cache:version';

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, Closure $callback): mixed
    {
        // Wrapped, so a null or empty result is cached too instead of being worked out again.
        $stored = Cache::remember('public-cache:'.self::version().':'.$key, now()->addMinutes(self::TTL_MINUTES), fn (): array => ['value' => $callback()]);

        return $stored['value'];
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 0);
    }
}
