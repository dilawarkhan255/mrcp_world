<?php

namespace App\Support;

/**
 * Optional trust details of the About page (audit 2026-12-31), edited in System → About page:
 * the owner's qualifications and the doctors who review the MCQs. Empty = the section is hidden.
 * Never fill these with invented names or qualifications.
 */
final class AboutDetails
{
    public const QUALIFICATIONS = 'about_owner_qualifications';

    public const REVIEWERS = 'about_reviewers';

    public static function qualifications(): string
    {
        return (string) SiteSettings::string(self::QUALIFICATIONS);
    }

    /** @return list<array{name: string, role: string}> the saved reviewers, then any in config('legal.content_team') */
    public static function reviewers(): array
    {
        $saved = json_decode((string) SiteSettings::string(self::REVIEWERS), true);

        return collect(array_merge(is_array($saved) ? $saved : [], (array) config('legal.content_team')))
            ->filter(fn ($person): bool => is_array($person) && trim((string) ($person['name'] ?? '')) !== '')
            ->map(fn (array $person): array => ['name' => trim((string) $person['name']), 'role' => trim((string) ($person['role'] ?? ''))])
            ->unique('name')->values()->all();
    }

    /** @param  list<array{name?: string|null, role?: string|null}>  $reviewers */
    public static function save(?string $qualifications, array $reviewers): void
    {
        SiteSettings::setString(self::QUALIFICATIONS, $qualifications);
        $clean = collect($reviewers)
            ->map(fn (array $person): array => ['name' => trim((string) ($person['name'] ?? '')), 'role' => trim((string) ($person['role'] ?? ''))])
            ->filter(fn (array $person): bool => $person['name'] !== '')->values()->all();
        SiteSettings::setString(self::REVIEWERS, $clean === [] ? null : (string) json_encode($clean));
    }
}
