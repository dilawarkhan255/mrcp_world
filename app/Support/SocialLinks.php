<?php

namespace App\Support;

/**
 * The site's social pages (config/legal.php 'social', SOCIAL_*_URL in .env): only the ones set
 * to a full https:// address, in a fixed order. Shown in the footer and as Organization sameAs.
 */
class SocialLinks
{
    public const NETWORKS = ['facebook', 'instagram', 'linkedin', 'youtube'];

    /** @return array<string, string> network => https URL */
    public static function all(): array
    {
        $links = [];
        foreach (self::NETWORKS as $network) {
            $url = trim((string) config('legal.social.'.$network));
            if ($url !== '' && str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL)) {
                $links[$network] = $url;
            }
        }

        return $links;
    }
}
