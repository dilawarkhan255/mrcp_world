<?php

/*
|--------------------------------------------------------------------------
| Refund policy
|--------------------------------------------------------------------------
|
| Shown on /refund-policy. :service, :owner, :email, :address and :law are
| filled in from config/legal.php (App\Support\LegalText). It matches the
| Refunds section of config/terms.php and what the app does (one-off
| payments, no renewal, a full card refund closes access). This is a draft;
| have it reviewed before the site goes live.
|
*/

return [
    'summary' => 'This policy explains when you can get your money back for a :service subscription and how to ask. It is part of our Terms of use and does not affect your legal rights as a consumer.',

    'sections' => [
        [
            'title' => 'One-off payments, no automatic renewal',
            'body' => 'Each Qbank subscription is a single payment for a fixed period of access (for example 3 or 5 months). We never charge your card again on our own: a subscription does not renew automatically, so there is nothing to cancel to avoid future payments. To keep access, you buy a new period yourself.',
        ],
        [
            'title' => 'When we refund you',
            'body' => 'We give a full refund if you were charged by mistake (for example twice for the same plan), or if you paid but your subscription was never activated and we cannot give you access. We also refund you wherever the law gives you a right to a refund.',
        ],
        [
            'title' => 'When we do not refund',
            'body' => 'Before you pay, you tick a box to ask for access to start straight away and to confirm that you then lose the 14-day right to cancel that applies to online purchases. We keep a record of when you ticked it. Because access starts as soon as your subscription is activated, a subscription you have started to use is not refunded, in whole or in part, except where the law requires it. We do not refund the unused time left on a subscription, and we do not refund an account that we closed because it broke our Terms of use (for example by sharing the account or copying content).',
        ],
        [
            'title' => 'How to ask for a refund',
            'body' => 'Email us at :email within 14 days of the payment. Please include the email address of your :service account, the Qbank and plan you bought, the date and amount of the payment, and the payment reference if you have one. We reply within 5 working days.',
        ],
        [
            'title' => 'How the refund is paid',
            'body' => 'If you paid by card, the refund goes back to the same card through our payment provider, Stripe. It usually appears on your statement within 5 to 10 working days, depending on your bank. If you paid another way, we refund you the same way where we can, or agree another method with you.',
        ],
        [
            'title' => 'Your access after a refund',
            'body' => 'When a payment is refunded in full, the subscription it paid for ends and access to that Qbank closes straight away. Your account, your other subscriptions and the free demo questions stay available.',
        ],
        [
            'title' => 'Disputes and chargebacks',
            'body' => 'If something is wrong with a payment, please contact us first at :email; we can usually put it right quickly. If you open a dispute or chargeback with your bank instead, access to the Qbank may be paused until the dispute is closed.',
        ],
        [
            'title' => 'Your legal rights',
            'body' => 'Nothing in this policy limits the rights you have under the consumer law that applies to you. These terms are governed by the law of :law.',
        ],
        [
            'title' => 'Changes to this policy',
            'body' => 'We may update this policy. The date at the top shows the latest version. A change does not affect a payment made before it.',
        ],
        [
            'title' => 'Contact',
            'body' => ':service is run by :owner, :address. For refunds and payment questions, email :email.',
        ],
    ],
];
