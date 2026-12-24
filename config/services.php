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
        // "Add promotion code" on the Stripe payment page; the codes are made in the Stripe dashboard.
        'promotion_codes' => (bool) env('STRIPE_PROMOTION_CODES', true),
    ],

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
        // The floating WhatsApp chat button on the landing page: this number, else
        // LEGAL_PHONE; a local number (leading 0) gets this country code.
        'whatsapp_number' => env('WHATSAPP_NUMBER'),
        'whatsapp_country_code' => env('WHATSAPP_COUNTRY_CODE', '92'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // "Continue with Google" on the login and sign-up pages (laravel/socialite). Off until both keys are
    // set: the owner makes an OAuth client in Google Cloud with the redirect URL below.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

];
