<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    /*
    | The AI tutor (Claude). Without a key the AI buttons stay hidden and the
    | rule-based study plan is used. daily_limit is per student.
    */
    // Card payments with Stripe Checkout (App\Services\StripeCheckout). Off without the secret key.
    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    /*
    | Card payments with PayFast Pakistan's direct API (App\Services\PayfastCheckout).
    | On when the merchant id, secured key and base URL are set. The student types
    | the card on our page and the server sends it to PayFast; it is never stored.
    | Plan prices are in GBP: pkr_per_gbp converts them to the PKR amount charged.
    | card_provider picks Stripe or PayFast when both are configured.
    */
    'payfast' => [
        'merchant_id' => env('PAYFAST_MERCHANT_ID'),
        'secured_key' => env('PAYFAST_SECURED_KEY'),
        'hash_key' => env('PAYFAST_HASH_KEY'),
        'hash_separator' => env('PAYFAST_HASH_SEPARATOR', ''),
        'base_url' => rtrim((string) env('PAYFAST_BASE_URL', ''), '/'),
        'currency' => strtoupper((string) env('PAYFAST_CURRENCY', 'PKR')),
        'pkr_per_gbp' => (float) env('PAYFAST_PKR_PER_GBP', 0),
        'timeout' => (int) env('PAYFAST_TIMEOUT', 30),
    ],

    'card_provider' => env('PAYMENT_CARD_PROVIDER'),

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'daily_limit' => (int) env('AI_TUTOR_DAILY_LIMIT', 20),
    ],

    /*
    | Public community links shown in the landing footer and student sidebar.
    | Leave empty to hide a link.
    */
    'community' => [
        'whatsapp_url' => env('COMMUNITY_WHATSAPP_URL'),
        'play_store_url' => env('COMMUNITY_PLAY_STORE_URL'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
