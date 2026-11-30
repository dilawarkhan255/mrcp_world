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
    'address' => env('LEGAL_ADDRESS') ?: '[POSTAL ADDRESS]',
    'email' => env('LEGAL_CONTACT_EMAIL') ?: '[CONTACT EMAIL]',
    // Shown on the Contact page for direct contact (empty: the phone card is hidden).
    'phone' => env('LEGAL_PHONE', ''),
    'governing_law' => env('LEGAL_GOVERNING_LAW') ?: '[COUNTRY WHOSE LAW APPLIES]',
    'updated' => env('LEGAL_UPDATED_AT', '23 November 2026'),

    /*
    | How students pay, per card provider (App\Support\CardPayments): the Terms
    | (:payment_terms), the Privacy notice (:payment_privacy) and the Refund policy
    | (:refund_method) show the text of the provider that is switched on. The
    | Paddle wording is the reseller notice Paddle asks its sellers to publish.
    */
    'payments' => [
        'paddle' => [
            'terms' => 'Our order process is conducted by our online reseller Paddle.com. Paddle.com is the Merchant of Record for all our orders. Paddle provides all customer service inquiries and handles returns. You pay on Paddle\'s secure checkout (card, PayPal, Apple Pay or Google Pay), and Paddle\'s buyer terms also apply to your purchase.',
            'privacy' => 'Payments are handled by Paddle.com, our online reseller and Merchant of Record, on its own secure checkout. Your card or PayPal details go to Paddle, not to us; Paddle tells us whether the payment succeeded, and we keep the transaction ID, the amount and the date with your subscription. Paddle processes your name, email address, country and payment details as an independent controller under its own privacy policy, including for tax and fraud checks.',
            'refund' => 'Because Paddle.com is the Merchant of Record for your order, Paddle processes refunds and returns. Ask us at :email, or contact Paddle through the link in your receipt email (paddle.net). The refund goes back to the payment method you used, usually within 5 to 10 working days, depending on your bank.',
        ],
        'stripe' => [
            'terms' => 'You can pay by card on the secure payment page of our payment provider, Stripe, or another way we offer.',
            'privacy' => 'Card payments are handled by Stripe on its own secure payment page. Your card details go to Stripe, not to us; Stripe tells us whether the payment succeeded, and we keep the payment IDs, the amount and the date with your subscription. Stripe processes your payment under its own privacy policy.',
            'refund' => 'If you paid by card, the refund goes back to the same card through our payment provider, Stripe. It usually appears on your statement within 5 to 10 working days, depending on your bank.',
        ],
        'payfast' => [
            'terms' => 'You can pay by card through our payment provider, PayFast (Pakistan), or another way we offer. Card payments are charged in Pakistani rupees; your bank converts the amount from your own currency and may add a fee.',
            'privacy' => 'Card payments are processed by PayFast (Pakistan). The card details you type are sent straight to PayFast and are never stored by us; PayFast tells us whether the payment succeeded, and we keep the transaction ID, the amount and the date with your subscription. PayFast processes your payment under its own privacy policy.',
            'refund' => 'If you paid by card, the refund goes back to the same card through our payment provider, PayFast. It usually appears on your statement within 5 to 10 working days, depending on your bank.',
        ],
        'manual' => [
            'terms' => 'You pay the way shown on the subscription page, then enter your payment reference.',
            'privacy' => 'You pay outside the site and give us a payment reference; we keep that reference, the amount and the date with your subscription.',
            'refund' => '',
        ],
    ],
];
