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
        // Grouped like the work a student does (audit 2026-12-31): Practise, Learn, Progress, Account.
        // `needs`: hidden while the selected exam has no published content of that kind (App\Support\QbankContent).
        ['title' => 'Dashboard', 'icon' => 'LayoutGrid', 'href' => '/dashboard'],
        ['title' => 'Practise', 'section' => 'Practise'],
        ['title' => 'Question Bank', 'icon' => 'ListChecks', 'href' => null, 'subjects' => true, 'children' => [
            // A practice session (and the sessions list) belongs to the question bank, not the dashboard.
            ['title' => 'Main MCQ Bank', 'icon' => 'Library', 'href' => '/questions/bank', 'match' => ['/questions/sessions']],
        ]],
        ['title' => 'Past Papers', 'icon' => 'FileClock', 'href' => '/questions/past-papers', 'subscription' => true, 'needs' => 'papers'],
        ['title' => 'Mock Tests', 'icon' => 'ClipboardList', 'href' => '/questions/mocks', 'subscription' => true],
        ['title' => 'Review Questions', 'icon' => 'RotateCcw', 'href' => '/questions/review', 'subscription' => true],
        ['title' => 'Search MCQs', 'icon' => 'Search', 'href' => '/questions/search', 'subscription' => true],
        ['title' => 'Learn', 'section' => 'Learn'],
        ['title' => 'Extended Textbook', 'icon' => 'BookOpen', 'href' => '/textbooks', 'match' => ['/textbooks/'], 'subscription' => true, 'needs' => 'textbook'],
        ['title' => 'Image Atlas', 'icon' => 'Images', 'href' => '/image-atlas', 'subscription' => true, 'needs' => 'atlas'],
        ['title' => 'Lab Values', 'icon' => 'FlaskConical', 'href' => '/lab-values', 'subscription' => true],
        // Facts with spaced repetition, the facts answered so far, and the AI tutor with saved conversations.
        ['title' => 'Knowledge Tutor', 'icon' => 'GraduationCap', 'href' => null, 'children' => [
            ['title' => 'Overview', 'icon' => 'Zap', 'href' => '/tutor', 'match' => ['/tutor/study'], 'subscription' => true],
            ['title' => 'Review Facts', 'icon' => 'History', 'href' => '/tutor/facts', 'subscription' => true],
            ['title' => 'AI Tutor', 'icon' => 'Sparkles', 'href' => '/tutor/ai', 'match' => ['/tutor/ai/'], 'subscription' => true],
        ]],
        ['title' => 'My Notes', 'icon' => 'Bookmark', 'href' => '/revision/notes', 'match' => ['/revision/bookmarks'], 'subscription' => true],
        ['title' => 'Progress', 'section' => 'Progress'],
        ['title' => 'Performance', 'icon' => 'TrendingUp', 'href' => '/questions/performance'],
        ['title' => 'Mistake Coach', 'icon' => 'Crosshair', 'href' => '/coach', 'subscription' => true],
        ['title' => 'AI Study Plan', 'icon' => 'Sparkles', 'href' => '/study-plan', 'subscription' => true],
        ['title' => 'Leaderboard', 'icon' => 'Trophy', 'href' => '/leaderboard', 'subscription' => true],
        ['title' => 'Challenge a Friend', 'icon' => 'Swords', 'href' => '/challenges', 'subscription' => true],
        ['title' => 'Account', 'section' => 'Account'],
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
        'payment_instructions' => env('SUBSCRIPTION_PAYMENT_INSTRUCTIONS') ?: 'Pay the plan price through the payment method the MRCP World team gave you (ask in the WhatsApp group if you do not have it), then enter your payment reference below. Access opens once the team confirms the payment.',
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
        // Off since 2026-12-29 (owner's choice): no device count; a student is still signed in on one
        // device at a time (AuthenticatedSessionController::endOtherDevices). DEVICE_LIMIT=true brings it back.
        'enabled' => (bool) env('DEVICE_LIMIT', false),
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
            // Called "Full mock" before 2026-12-26; the title is not stored in sessions.
            ['title' => 'Half-day mock', 'questions' => 40, 'minutes' => 90],
        ],
        'max_questions' => 100,
        'max_minutes' => 180,

        /*
         * Strict exam mode (2027-01-01, owner's choice): every new mock. Leaving the exam screen
         * (another tab, window or app, leaving full screen, or another page of the site) counts once
         * per few seconds; the first time is a warning, at `fail_after` the mock fails.
         */
        'strict' => [
            'fail_after' => 2,
            'grace_seconds' => 3,
        ],

        /* A certificate (PDF) for a strict mock closed without failing, of at least this many MCQs. */
        'certificate_min_questions' => 20,

        /*
         * The full exam: Paper 1 and Paper 2, as in the real MRCP(UK) written exams (two papers of
         * 100 best-of-five MCQs, 3 hours each). The questions of both papers are chosen together,
         * so none repeats, and split about evenly per subject between the papers.
         *
         * Blueprints by Qbank slug: our subject name => questions in the whole exam (both papers).
         * From the official tables (read 2026-12-26), which say the numbers are an indication only:
         * https://www.thefederation.uk/examinations/part-1/format
         * https://www.thefederation.uk/examinations/part-2/format (blueprint up to the 2027.2 diet;
         * a revised one applies from 2027.3: update these numbers then).
         * Official specialties joined to fit our subjects are noted per line. Subjects are matched by
         * name (ImportQuestionsFromPdf::subjectKey); a subject missing or short of MCQs is filled from
         * the other subjects.
         */
        'full_exam' => [
            'papers' => 2,
            'questions_per_paper' => 100,
            'minutes_per_paper' => 180,
            'blueprints' => [
                'qbank-1' => [ // MRCP Part 1
                    'Cardiology' => 14,
                    'Pharmacology and Therapeutics' => 15, // Clinical pharmacology and therapeutics
                    'Clinical Sciences' => 25,
                    'Dermatology' => 8,
                    'Endocrinology and metabolic medicine' => 14, // Endocrinology, diabetes and metabolic medicine
                    'Gastroenterology and Hepatology' => 14,
                    'Geriatric Medicine' => 8,
                    'Haematology and oncology' => 15, // Haematology 10 + Oncology 5
                    'Infectious diseases' => 14,
                    'Neurology' => 14,
                    'Ophthalmology' => 4, // Medical ophthalmology
                    'Palliative medicine and end of life care' => 4,
                    'Psychiatry' => 9,
                    'Nephrology' => 14, // Renal medicine
                    'Respiratory' => 14, // Respiratory medicine
                    'Rheumatology' => 14,
                ],
                'qbank-2' => [ // MRCP Part 2 Written
                    'Cardiology' => 19,
                    'Pharmacology and Therapeutics' => 18, // Clinical pharmacology and therapeutics
                    'Dermatology' => 9,
                    'Endocrinology and metabolic medicine' => 19, // Endocrinology, diabetes and metabolic medicine
                    'Gastroenterology and Hepatology' => 19,
                    'Geriatric Medicine' => 9,
                    'Haematology and oncology' => 9, // Haematology
                    'Infectious diseases' => 19,
                    'Neurology and Ophthalmology with Psychiatry' => 23, // Neurology 17 + Medical ophthalmology 3 + Psychiatry 3
                    'Palliative medicine and end of life care with oncology' => 9, // Oncology 6 + Palliative medicine 3 (owner's choice)
                    'Nephrology' => 19, // Renal medicine
                    'Respiratory' => 19, // Respiratory medicine
                    'Rheumatology' => 9,
                ],
            ],
        ],
    ],
];
