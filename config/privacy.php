<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Privacy notice
    |--------------------------------------------------------------------------
    |
    | The same notice is shown on the public privacy page and inside the admin
    | panel, so the panel and the site never disagree about what is stored.
    | :service, :owner, :email and :address come from config/legal.php
    | (App\Support\LegalText). A draft: have it reviewed before going live.
    |
    */

    'summary' => 'This notice explains what :service stores about you, why, who can see it and the choices you have. We do not sell your data, we do not show adverts and we do not use tracking or advertising cookies.',

    'sections' => [
        [
            'title' => 'Who is responsible',
            'body' => ':owner, :address, runs :service and is responsible for your data.:owner_sentence Contact: :email.',
        ],
        [
            'title' => 'What we store',
            'body' => 'Account: your name, email address, a hash of your password (never the password itself), whether your email is verified, and the exam you choose. Study data: the sessions and mock exams you start, every answer you submit and how long it took, your bookmarks and notes, the questions you mark as read, and the comments and error reports you send. Subscriptions: the Qbank, plan, price, dates, status, how you paid and, for a manual payment, the payment reference and note you give us; for a card payment, the Stripe payment IDs (never your card number). Leaderboard: the display name you choose, only if you join. Technical data: the session and security cookies below, and the server logs that every web server keeps, including IP addresses. Visit statistics: see below.',
        ],
        [
            'title' => 'Why we store it',
            'body' => 'To give you the service you signed up for: log you in, score your answers, keep your progress, build your performance statistics and study plan, open the Qbanks you have paid for, and reply to you. To keep the service safe: limit login attempts and requests, and protect the content from copying. To improve the content: your error reports, and anonymous totals of how often each answer is chosen.',
        ],
        [
            'title' => 'Who can see it',
            'body' => 'You see your own answers, sessions, notes and subscriptions. Other students see only your comments (with your account name) and, if you join the leaderboard, your display name and weekly score. Editors work on the question bank; they see email addresses masked and cannot open billing records. Administrators can open subscription records and, when a support case needs it, the details of a single account. Other students\' answers are only ever shown as anonymous totals, such as the share of candidates who chose each option.',
        ],
        [
            'title' => 'The AI tutor',
            'body' => 'When you ask the AI tutor a question, we send your question and the MCQ (stem and options; after you have answered, also the correct answer and the explanation) to our AI provider, Anthropic, to generate the reply. For the AI study plan we send your subject names and scores. We do not send your name or email address. Replies are stored for a while so that the same question can be answered again without a new request. Do not type personal or patient details into the AI tutor.',
        ],
        [
            'title' => 'Payments',
            'body' => ':payment_privacy',
        ],
        [
            'title' => 'Copy protection',
            'body' => 'To protect the content, the web app blocks copying and printing, and it may show a faint watermark with your email address and the date on the pages you view; the watermark is only drawn in your browser. We record attempts to take screenshots, print or open developer tools, and we count how many questions and pages your account opens in an hour and a day; an account that opens an unusual number is paused for a while and the event is recorded. These records are kept with your account and are seen only by our staff.',
        ],
        [
            'title' => 'Visit statistics',
            'body' => 'To see which countries and links bring visitors and subscribers, we record each visitor once a day: the country (worked out on our own server from your IP address, which we do not store or send to anyone), the website or link that brought you (for example Google or WhatsApp), the first page you opened and whether you use a phone, tablet or computer. The visitor is a code that changes every day, so these records cannot follow you from day to day or identify you. When you create an account, the country and source of that visit are kept with your account. Our staff see these only as totals. We keep visit records for 13 months, and no cookie is used for them.',
        ],
        [
            'title' => 'Signing in',
            'body' => 'An account is for one person. You can be logged in on one device at a time: logging in on another device ends the session on the other one. If an account looks shared, our staff may look into it. Device and sign-in records kept from before 29 December 2026 are deleted after 13 months.',
        ],
        [
            'title' => 'Signing in with Google',
            'body' => 'If you choose "Continue with Google", Google tells us your name, your email address (only when Google has confirmed it) and an ID for your Google account, which we store to recognise you next time. We do not get your Google password or anything else from your Google account. You can still log in with your email and a password reset link.',
        ],
        [
            'title' => 'Emails before you subscribe',
            'body' => 'If you create an account but do not buy a Qbank, we send at most two short reminder emails in the first days. Every reminder has a "Stop these reminders" link.',
        ],
        [
            'title' => 'Help chat',
            'body' => 'The help chat on our public pages answers questions about the site. What you type is sent to our AI provider, Anthropic, to write the reply, together with a summary of the site. We keep the conversation (your messages, the replies, the page you were on and the time) so that our staff can read it and improve the answers; we do not store your name, email or IP address with it. We delete conversations after 12 months. Do not type personal, payment or patient details into the chat.',
        ],
        [
            'title' => 'Mock exams and certificates',
            'body' => 'Mock exams run in strict exam mode: while a mock runs, your browser tells us when you leave the exam screen (another tab, window or app, or leaving full screen), and we save how many times and when, to warn you and to mark the mock as failed the second time. A mock completed without failing can earn a certificate with your name, the mock, your practice score and its date. Anyone you give its certificate number to can check it on our certificate page, which shows the same details; the page is not listed in search engines.',
        ],
        [
            'title' => 'Cookies and browser storage',
            'body' => 'We use only the cookies the service needs: a session cookie that keeps you logged in, a security cookie (XSRF-TOKEN) that protects forms, a "remember me" cookie if you tick that box, and a cookie that remembers whether the sidebar is open. Your light or dark mode choice is kept in your browser\'s local storage. We use no analytics, advertising or tracking cookies.',
        ],
        [
            'title' => 'How long we keep it',
            'body' => 'We keep your data while your account is open. When you delete your account in Settings, your account, sessions, answers, notes, bookmarks, comments, reports and subscription records are deleted. Totals that already counted your answers (for example, how many candidates chose option B) stay as anonymous numbers that cannot be linked back to you.',
        ],
        [
            'title' => 'Your rights',
            'body' => 'You can ask for a copy of your data, ask us to correct it, ask us to delete it, or object to how we use it. You can delete your account yourself in Settings. For anything else, write to :email and we will answer within 30 days. If you are not happy with our answer, you can complain to the data protection authority in your country.',
        ],
        [
            'title' => 'Changes to this notice',
            'body' => 'We will update this notice when the service changes; the date below shows the latest version.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin panel rules
    |--------------------------------------------------------------------------
    |
    | The panel follows the notice above. An editor sees masked email
    | addresses, and the panel never shows a student password. Study data is
    | kept while the account is open and deleted with it.
    |
    */

    'mask_email_for_editors' => true,

    'admin_visible_fields' => [
        'name',
        'email',
        'country',
        'timezone',
        'created_at',
    ],
];
