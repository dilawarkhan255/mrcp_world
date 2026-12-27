<?php

/*
|--------------------------------------------------------------------------
| Legal details
|--------------------------------------------------------------------------
|
| The owner details used by the Terms of use and the Privacy notice. Set
| them in .env before the site goes live; until then the pages show the
| bracketed placeholders, so nothing is published with invented details.
| Both texts are drafts and should be reviewed by a lawyer.
|
*/

return [
    'service' => env('APP_NAME', 'MRCP World'),
    'owner' => env('LEGAL_OWNER_NAME') ?: '[OWNER OR COMPANY NAME]',
    // The person who owns the site (owner's instruction, 2026-12-18): named in the Terms, the
    // Privacy notice ("Who is responsible"), the Refund policy and the About page. Empty: not shown.
    'owner_person' => env('LEGAL_OWNER_PERSON', 'Dr. Tanveer Ahmed'),
    // The doctors who write and check the MCQs, shown on the About page: ['name' => '…', 'role' => '…'].
    // TODO (owner): add real names and qualifications, each with the person's permission. Empty: not shown.
    'content_team' => [],
    'address' => env('LEGAL_ADDRESS') ?: '[POSTAL ADDRESS]',
    'email' => env('LEGAL_CONTACT_EMAIL') ?: '[CONTACT EMAIL]',
    // Shown on the Contact page for direct contact (empty: the phone card is hidden).
    'phone' => env('LEGAL_PHONE', ''),
    'governing_law' => env('LEGAL_GOVERNING_LAW') ?: '[COUNTRY WHOSE LAW APPLIES]',
    'updated' => env('LEGAL_UPDATED_AT', '18 December 2026'),

    /*
    | Social pages shown as icons in the footer and as sameAs in the home page's
    | Organization data (App\Support\SocialLinks). An unset link is hidden; only
    | full https:// addresses are used. Never put a made-up page here.
    */
    'social' => [
        // The owner's page (given 2026-12-27); SOCIAL_FACEBOOK_URL replaces it.
        'facebook' => env('SOCIAL_FACEBOOK_URL', 'https://www.facebook.com/profile.php?id=61598223686615'),
        // The owner's page (given 2026-12-26); SOCIAL_INSTAGRAM_URL replaces it.
        'instagram' => env('SOCIAL_INSTAGRAM_URL', 'https://www.instagram.com/mrcp.world/'),
        'linkedin' => env('SOCIAL_LINKEDIN_URL'),
    ],

    /*
    | How students pay (App\Support\CardPayments): the Terms (:payment_terms), the
    | Privacy notice (:payment_privacy) and the Refund policy (:refund_method) show
    | the Stripe text when card payments are on, otherwise the manual text.
    */
    'payments' => [
        'stripe' => [
            'terms' => 'You can pay by card on the secure payment page of our payment provider, Stripe, or another way we offer.',
            'privacy' => 'Card payments are handled by Stripe on its own secure payment page. Your card details go to Stripe, not to us; Stripe tells us whether the payment succeeded, and we keep the payment IDs, the amount and the date with your subscription. Stripe processes your payment under its own privacy policy.',
            'refund' => 'If you paid by card, the refund goes back to the same card through our payment provider, Stripe. It usually appears on your statement within 5 to 10 working days, depending on your bank.',
        ],
        'manual' => [
            'terms' => 'You pay the way shown on the subscription page, then enter your payment reference.',
            'privacy' => 'You pay outside the site and give us a payment reference; we keep that reference, the amount and the date with your subscription.',
            'refund' => '',
        ],
    ],
];
