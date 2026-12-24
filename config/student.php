<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Student sidebar, top to bottom.
    |--------------------------------------------------------------------------
    | Each item: title, icon (lucide-vue-next name), href (null for a parent
    | that only groups children), optional match (extra paths that keep the
    | item active) and optional children. Subjects of the current exam are
    | appended to "Question Bank" by App\Support\StudentNavigation.
    */
    'navigation' => [
        ['title' => 'Dashboard', 'icon' => 'LayoutGrid', 'href' => '/dashboard'],
        ['title' => 'My Notes', 'icon' => 'Bookmark', 'href' => '/revision/notes', 'match' => ['/revision/bookmarks'], 'subscription' => true],
        ['title' => 'Search MCQs', 'icon' => 'Search', 'href' => '/questions/search', 'subscription' => true],
        ['title' => 'Question Bank', 'icon' => 'ListChecks', 'href' => null, 'subjects' => true, 'children' => [
            // A practice session (and the sessions list) belongs to the question bank, not the dashboard.
            ['title' => 'Main MCQ Bank', 'icon' => 'Library', 'href' => '/questions/bank', 'match' => ['/questions/sessions']],
        ]],
        ['title' => 'Past Papers', 'icon' => 'FileClock', 'href' => '/questions/past-papers', 'subscription' => true],
        ['title' => 'Extended Textbook', 'icon' => 'BookOpen', 'href' => '/textbooks', 'match' => ['/textbooks/'], 'subscription' => true],
        ['title' => 'Image Atlas', 'icon' => 'Images', 'href' => '/image-atlas', 'subscription' => true],
        ['title' => 'Lab Values', 'icon' => 'FlaskConical', 'href' => '/lab-values', 'subscription' => true],
        // Facts with spaced repetition, the facts answered so far, and the AI tutor with saved conversations.
        ['title' => 'Knowledge Tutor', 'icon' => 'GraduationCap', 'href' => null, 'children' => [
            ['title' => 'Knowledge Tutor', 'icon' => 'Zap', 'href' => '/tutor', 'match' => ['/tutor/study'], 'subscription' => true],
            ['title' => 'Review Facts', 'icon' => 'History', 'href' => '/tutor/facts', 'subscription' => true],
            ['title' => 'AI Tutor', 'icon' => 'Sparkles', 'href' => '/tutor/ai', 'match' => ['/tutor/ai/'], 'subscription' => true],
        ]],
        ['title' => 'Review Questions', 'icon' => 'RotateCcw', 'href' => '/questions/review', 'subscription' => true],
        // A heading, not a link: the items below it are grouped under "More".
        ['title' => 'More', 'section' => 'More'],
        ['title' => 'Mock Tests', 'icon' => 'ClipboardList', 'href' => '/questions/mocks', 'subscription' => true],
        ['title' => 'Performance', 'icon' => 'TrendingUp', 'href' => '/questions/performance'],
        ['title' => 'Leaderboard', 'icon' => 'Trophy', 'href' => '/leaderboard', 'subscription' => true],
        ['title' => 'Challenge a Friend', 'icon' => 'Swords', 'href' => '/challenges', 'subscription' => true],
        ['title' => 'AI Study Plan', 'icon' => 'Sparkles', 'href' => '/study-plan', 'subscription' => true],
        ['title' => 'Mistake Coach', 'icon' => 'Crosshair', 'href' => '/coach', 'subscription' => true],
        ['title' => 'Subscription', 'icon' => 'CreditCard', 'href' => '/subscription'],
        ['title' => 'Feedback', 'icon' => 'MessageSquare', 'href' => '/feedback'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages not built yet: href => title. Each one is registered as a route
    | that renders the "Coming soon" placeholder.
    |--------------------------------------------------------------------------
    */
    'placeholders' => [],

    /*
    |--------------------------------------------------------------------------
    | Live image searches shown after a question is answered. {q} is replaced
    | by the question's URL-encoded search term. Change a URL here if a site
    | changes its search address.
    |--------------------------------------------------------------------------
    */
    'image_search' => [
        'radiopaedia' => ['label' => 'Radiopaedia', 'url' => 'https://radiopaedia.org/search?q={q}&scope=all'],
        'dermnet' => ['label' => 'DermNet', 'url' => 'https://dermnetnz.org/search?q={q}'],
        'litfl' => ['label' => 'Life in the Fast Lane', 'url' => 'https://litfl.com/?s={q}'],
        'eyewiki' => ['label' => 'EyeWiki', 'url' => 'https://eyewiki.org/w/index.php?search={q}'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Manual payment until a payment gateway is added. Shown on the
    | subscription page above the request form.
    |--------------------------------------------------------------------------
    */
    'subscription' => [
        'payment_instructions' => env('SUBSCRIPTION_PAYMENT_INSTRUCTIONS') ?: 'Pay the plan price through the payment method the MRCPWorld team gave you (ask in the WhatsApp group if you do not have it), then enter your payment reference below. Access opens once the team confirms the payment.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Leaderboard: students who opted in, ranked by correct first answers,
    | then accuracy. The week starts on Monday 00:00 in the timezone below.
    |--------------------------------------------------------------------------
    */
    'leaderboard' => [
        'min_answers' => 20,
        'size' => 50,
        'cache_minutes' => 10,
        'timezone' => 'Europe/London',
    ],

    /*
    |--------------------------------------------------------------------------
    | Study plan, built from the student's own answers (no AI service).
    |--------------------------------------------------------------------------
    */
    'study_plan' => [
        'daily_questions' => 30,
        'subjects_per_day' => 3,
        'weak_subjects' => 3,
        'min_answers' => 10,
        'days' => 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Copy protection on every page, for students and guests: copying, cutting,
    | selecting, dragging, the context menu and printing are blocked. Content staff are never protected.
    | The watermark (the signed-in student's email and ID over the page) is off since 2026-12-12 (owner's
    | choice: it spoils the page); CONTENT_WATERMARK=true turns it back on. This deters copying; it cannot
    | stop screenshots.
    |--------------------------------------------------------------------------
    */
    // Seasonal looks of the public pages (System → Seasonal themes, App\Support\SeasonalThemes); false: none.
    'seasonal_themes' => (bool) env('SEASONAL_THEMES', true),

    'protection' => [
        'enabled' => (bool) env('CONTENT_PROTECTION', true),
        'watermark' => (bool) env('CONTENT_WATERMARK', false),
        // Scraping detection (App\Http\Middleware\WatchContentReads): a student who opens more MCQ,
        // textbook or tutor pages than this in an hour is paused for `pause_minutes`; over the daily
        // number, until the end of the day (UTC). Each pause is logged and the staff are told in the bell.
        // About two page loads per MCQ answered, so 600 an hour is ~300 MCQs an hour.
        'reads_per_hour' => (int) env('CONTENT_READS_PER_HOUR', 600),
        'reads_per_day' => (int) env('CONTENT_READS_PER_DAY', 2000),
        'pause_minutes' => (int) env('CONTENT_PAUSE_MINUTES', 30),
    ],

    // Refer a friend (App\Services\Referrals): when a student who signed up with a friend's link pays by
    // card for the first time, the friend gets this many free days (owner's choice: one month on 2026-12-21, 15 days since 2026-12-24).
    'referrals' => [
        'enabled' => (bool) env('REFERRALS', true),
        'days' => (int) env('REFERRAL_DAYS', 15),
    ],

    // One account, one person (App\Services\DeviceGuard, owner's choice 2026-12-22): a student account
    // works on `limit` devices (one at a time); a further device is blocked until the student removes one
    // (at most `removals_per_month` in 30 days). An account is flagged as possibly shared after sign-ins
    // from `flag_countries` countries in 30 days or `flag_blocked` blocked devices in 7 days.
    'devices' => [
        'enabled' => (bool) env('DEVICE_LIMIT', true),
        'limit' => (int) env('DEVICE_LIMIT_COUNT', 2),
        'removals_per_month' => (int) env('DEVICE_REMOVALS_PER_MONTH', 2),
        'flag_countries' => 3,
        'flag_blocked' => 3,
    ],

    // The visitor help chat on the public pages (App\Services\HelpChat, 2026-12-21): Claude answers
    // about the site from its own facts; needs ANTHROPIC_API_KEY. Limits keep the cost small.
    'help_chat' => [
        'enabled' => (bool) env('HELP_CHAT', true),
        'per_visitor_daily' => (int) env('HELP_CHAT_PER_VISITOR', 15),
        'daily_total' => (int) env('HELP_CHAT_DAILY_TOTAL', 300),
        'per_chat' => 30,
    ],

    'mocks' => [
        'presets' => [
            ['title' => 'Quick check', 'questions' => 10, 'minutes' => 10],
            ['title' => 'Short mock', 'questions' => 20, 'minutes' => 30],
            ['title' => 'Full mock', 'questions' => 40, 'minutes' => 90],
        ],
        'max_questions' => 100,
        'max_minutes' => 180,
    ],
];
