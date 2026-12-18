<?php

namespace App\Support;

/**
 * Fills the owner details from config/legal.php into the Terms of use, the
 * Privacy notice and the Refund policy (:service, :owner, :email, :address, :law),
 * so the texts, on the site and in the admin panel, show the same details. The
 * company number, place of registration and "Registered office" label are left out.
 */
class LegalText
{
    /**
     * A legal document from config: its summary and sections, filled in.
     *
     * @return array{summary: string, sections: list<array{title: string, body: string}>, updated: string}
     */
    public static function document(string $key): array
    {
        $sections = [];
        foreach ((array) config($key.'.sections') as $section) {
            $sections[] = ['title' => self::fill((string) ($section['title'] ?? '')), 'body' => trim(self::fill((string) ($section['body'] ?? '')))];
        }

        return [
            'summary' => self::fill((string) config($key.'.summary')),
            'sections' => $sections,
            'updated' => (string) config('legal.updated'),
        ];
    }

    public static function fill(string $text): string
    {
        // First the payment wording of the card provider that is on (it may hold :email), then the owner details.
        $payments = (array) config('legal.payments.'.(CardPayments::provider() ?? 'manual'), (array) config('legal.payments.manual'));
        $text = strtr($text, [
            ':payment_terms' => (string) ($payments['terms'] ?? ''),
            ':payment_privacy' => (string) ($payments['privacy'] ?? ''),
            ':refund_method' => (string) ($payments['refund'] ?? ''),
        ]);

        return strtr($text, [
            ':service' => (string) config('legal.service'),
            ':owner_sentence' => self::ownerSentence(),
            ':owner' => self::ownerName(),
            ':email' => (string) config('legal.email'),
            ':address' => self::address(),
            ':law' => (string) config('legal.governing_law'),
        ]);
    }

    /** " The owner is Dr. …" (with a leading space), or nothing when no person is set. */
    public static function ownerSentence(): string
    {
        $person = trim((string) config('legal.owner_person'));

        return $person === '' ? '' : ' The owner is '.$person.'.';
    }

    /**
     * The owner's name only (LEGAL_OWNER_NAME), without the company number or the
     * place of registration ("MRCPWORLD LTD, a company registered in England and
     * Wales (company number 123)" → "MRCPWORLD LTD"): the owner's choice.
     */
    public static function ownerName(): string
    {
        $owner = (string) config('legal.owner');
        $owner = (string) preg_replace('/\(\s*(?:registered\s+)?company\s+(?:number|no\.?|reg(?:istration)?\.?\s*(?:number|no\.?)?)\b[^)]*\)/iu', '', $owner);
        $owner = (string) preg_replace('/,?\s*(?:a\s+)?(?:private\s+limited\s+)?company\s+registered\s+in\b.*$/iu', '', $owner);
        $owner = (string) preg_replace('/,?\s*(?:registered\s+)?company\s+(?:number|no\.?)\s*:?\s*\w+/iu', '', $owner);

        return trim($owner, " \t,;") ?: (string) config('legal.owner');
    }

    /** The address (LEGAL_ADDRESS) without a "Registered office:" label. */
    public static function address(): string
    {
        $address = (string) config('legal.address');

        return trim((string) preg_replace('/^\s*registered\s+office\s*[:\-–]\s*/iu', '', $address)) ?: $address;
    }
}
