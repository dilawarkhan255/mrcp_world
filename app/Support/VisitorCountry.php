<?php

namespace App\Support;

use Closure;
use Locale;
use MaxMind\Db\Reader;

/**
 * The visitor's country from their IP address, read from the MaxMind database on our own server
 * (config('visitors.geoip_databases')): the address never leaves the server and is not stored.
 */
final class VisitorCountry
{
    private static ?Closure $fake = null;

    /** Tests: answer every lookup with this resolver (null to stop). */
    public static function fake(?Closure $resolver): void
    {
        self::$fake = $resolver;
    }

    /** ISO code such as "GB", or null when unknown (private address, no database). */
    public static function of(?string $ip): ?string
    {
        if (self::$fake !== null) {
            return self::code((self::$fake)($ip));
        }
        if ($ip === null || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return null;
        }
        foreach ((array) config('visitors.geoip_databases', []) as $path) {
            if (! is_string($path) || ! is_readable($path)) {
                continue;
            }
            try {
                $reader = new Reader($path);
                $record = $reader->get($ip);
                $reader->close();
            } catch (\Throwable) {
                continue;
            }

            return self::code(is_array($record) ? ($record['country']['iso_code'] ?? $record['registered_country']['iso_code'] ?? null) : null);
        }

        return null;
    }

    public static function name(?string $code): string
    {
        if ($code === null) {
            return 'Unknown';
        }
        $name = class_exists(Locale::class) ? Locale::getDisplayRegion('-'.$code, 'en') : '';

        return $name !== '' && $name !== $code ? $name : $code;
    }

    private static function code(mixed $code): ?string
    {
        return is_string($code) && preg_match('/^[A-Za-z]{2}$/', $code) === 1 ? strtoupper($code) : null;
    }
}
