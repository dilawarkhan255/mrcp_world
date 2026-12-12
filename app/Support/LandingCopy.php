<?php

namespace App\Support;

/**
 * The landing page copy shared by the Vue page and the server HTML for search engines
 * (resources/js/content/landing-copy.json), so both always say the same thing.
 */
final class LandingCopy
{
    /** @var array<string, mixed>|null */
    private static ?array $copy = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$copy === null) {
            $json = @file_get_contents(resource_path('js/content/landing-copy.json'));
            $decoded = is_string($json) ? json_decode($json, true) : null;
            self::$copy = is_array($decoded) ? $decoded : [];
        }

        return self::$copy;
    }

    /** One value by dot path, such as "hero.title". */
    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(self::all(), $key, $default);
    }

    /**
     * The FAQ, each answer with its link label added, as a reader sees it.
     *
     * @return list<array{q: string, a: string, href: string|null}>
     */
    public static function faq(): array
    {
        $items = [];
        foreach ((array) self::get('faq.items', []) as $item) {
            if (! is_array($item) || ! isset($item['q'], $item['a'])) {
                continue;
            }
            $items[] = ['q' => (string) $item['q'], 'a' => (string) $item['a'], 'href' => isset($item['link']['href']) ? (string) $item['link']['href'] : null];
        }

        return $items;
    }
}
