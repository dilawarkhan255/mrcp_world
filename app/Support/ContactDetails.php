<?php

namespace App\Support;

/**
 * The public support email, phone and office address in one place (audit 2026-12-31): an admin
 * sets them in System → Contact details; an empty field keeps the .env value (LEGAL_CONTACT_EMAIL,
 * LEGAL_PHONE, LEGAL_ADDRESS). apply() copies the saved ones over config('legal.*') at boot, so the
 * footer, Contact, About, legal pages, emails and the help chat all read the same details.
 */
final class ContactDetails
{
    /** Setting key => config('legal.*') key. */
    public const FIELDS = ['contact_email' => 'email', 'contact_phone' => 'phone', 'contact_address' => 'address'];

    public static function apply(): void
    {
        // Never bake saved values into the config cache (deploy runs optimize): a cleared field must fall back to .env.
        if (app()->runningInConsole() && in_array($_SERVER['argv'][1] ?? '', ['config:cache', 'optimize'], true)) {
            return;
        }
        foreach (self::FIELDS as $setting => $key) {
            // The .env value, kept for the admin form's placeholder.
            config(['legal.defaults.'.$key => config('legal.defaults.'.$key, config('legal.'.$key))]);
            $value = SiteSettings::string($setting);
            if ($value !== null) {
                config(['legal.'.$key => $value]);
            }
        }
    }

    /**
     * A phone number in international format, e.g. 03134488339 → +92 313 4488339 (country code
     * from WHATSAPP_COUNTRY_CODE for a leading 0). Anything that is not a plain number is kept as typed.
     */
    public static function internationalPhone(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '' || str_starts_with($raw, '[')) {
            return null;
        }
        if (preg_match('/^[+\d][\d\s().-]*$/', $raw) !== 1) {
            return $raw;
        }
        $digits = preg_replace('/\D/', '', $raw) ?? '';
        $code = preg_replace('/\D/', '', (string) config('services.community.whatsapp_country_code', '92')) ?: '92';
        if (str_starts_with($raw, '00')) {
            $digits = substr($digits, 2);
        } elseif (! str_starts_with($raw, '+')) {
            $digits = str_starts_with($digits, '0') ? $code.substr($digits, 1) : $digits;
        }
        if (strlen($digits) < 8) {
            return $raw;
        }
        // Country code (the configured one when it matches, else 2 digits), then 3 digits, then the rest.
        $cc = str_starts_with($digits, $code) ? $code : substr($digits, 0, 2);
        $national = substr($digits, strlen($cc));

        return '+'.$cc.' '.substr($national, 0, 3).' '.substr($national, 3);
    }
}
