<?php

namespace App\Support;

/** Where a visit came from, in words an admin knows: Google, WhatsApp, Direct… */
final class VisitSource
{
    public const DIRECT = 'Direct';

    /** Referrer host endings and utm_source words, by source. */
    private const SOURCES = [
        'Google' => ['google.', 'googleusercontent.com', 'google'],
        'Bing' => ['bing.com', 'bing'],
        'DuckDuckGo' => ['duckduckgo.com', 'duckduckgo'],
        'Yahoo' => ['yahoo.', 'yahoo'],
        'Facebook' => ['facebook.com', 'fb.com', 'fb.me', 'facebook', 'fb'],
        'Instagram' => ['instagram.com', 'instagram', 'ig'],
        'WhatsApp' => ['whatsapp.com', 'wa.me', 'whatsapp'],
        'YouTube' => ['youtube.com', 'youtu.be', 'youtube'],
        'LinkedIn' => ['linkedin.com', 'lnkd.in', 'linkedin'],
        'X (Twitter)' => ['twitter.com', 't.co', 'x.com', 'twitter'],
        'Reddit' => ['reddit.com', 'reddit'],
        'Telegram' => ['telegram.org', 't.me', 'telegram'],
        'TikTok' => ['tiktok.com', 'tiktok'],
        'ChatGPT' => ['chatgpt.com', 'openai.com', 'chatgpt'],
        'Email' => ['mail.google.com', 'outlook.live.com', 'mail.yahoo.com', 'email', 'newsletter'],
    ];

    /**
     * @return array{source: string, referrer_host: string|null}
     */
    public static function from(?string $referrer, ?string $utmSource, string $ownHost): array
    {
        $host = self::host($referrer);
        $own = self::host('https://'.$ownHost);
        if ($host !== null && ($host === $own || str_ends_with($host, '.'.$own))) {
            $host = null; // A page of our own site.
        }
        $utm = $utmSource !== null ? strtolower(trim($utmSource)) : '';
        if ($utm !== '') {
            foreach (self::SOURCES as $source => $marks) {
                if (in_array($utm, $marks, true)) {
                    return ['source' => $source, 'referrer_host' => $host];
                }
            }
        }
        if ($host !== null) {
            // Email first: webmail lives on the search engines' domains.
            foreach (['Email' => self::SOURCES['Email']] + self::SOURCES as $source => $marks) {
                foreach ($marks as $mark) {
                    if (str_contains($mark, '.') && ($host === $mark || str_ends_with($host, '.'.$mark) || (str_ends_with($mark, '.') && (str_starts_with($host, $mark) || str_contains($host, '.'.$mark))))) {
                        return ['source' => $source, 'referrer_host' => $host];
                    }
                }
            }

            return ['source' => mb_substr($host, 0, 40), 'referrer_host' => $host];
        }
        if ($utm !== '') {
            return ['source' => mb_substr(ucfirst($utm), 0, 40), 'referrer_host' => null];
        }

        return ['source' => self::DIRECT, 'referrer_host' => null];
    }

    private static function host(?string $url): ?string
    {
        $host = $url !== null ? parse_url($url, PHP_URL_HOST) : null;
        if (! is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower($host);

        return mb_substr(str_starts_with($host, 'www.') ? substr($host, 4) : $host, 0, 120);
    }
}
