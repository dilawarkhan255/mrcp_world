<?php

/*
|--------------------------------------------------------------------------
| Terms of use
|--------------------------------------------------------------------------
|
| Shown on /terms. :service, :owner, :email, :address and :law are filled
| in from config/legal.php (App\Support\LegalText). This is a draft written
| to match what the app does; have it reviewed before the site goes live.
|
*/

return [
    'summary' => 'These terms apply when you use :service, including the question banks, past paper MCQs, mock exams, the extended textbook and the AI tutor. By creating an account or subscribing you agree to them.',

    'sections' => [
        [
            'title' => 'Who we are',
            'body' => ':service is run by :owner, :address.:owner_sentence You can reach us at :email.',
        ],
        [
            'title' => 'What the service is',
            'body' => ':service is a revision tool for MRCP Part 1 and MRCP Part 2. It offers multiple-choice questions with explanations, past paper MCQs, timed mock exams, an extended textbook, an image atlas, performance statistics and an AI tutor. It is not affiliated with or endorsed by the Royal Colleges of Physicians or any exam board.',
        ],
        [
            'title' => 'Educational use only, not medical advice',
            'body' => 'The content is written to help you prepare for exams. It is not clinical advice and must not be used to diagnose or treat patients. Explanations refer to NICE and WHO guidance where it applies, but guidance changes: always check the current guideline before acting on it. We do not promise that using the service will make you pass an exam.',
        ],
        [
            'title' => 'Your account',
            'body' => 'You need an account to subscribe. Give us accurate details and keep your password private. An account is for one person only: sharing it, or letting others use it, is not allowed. It works on a small number of your own devices, one at a time; you can see and change them in Settings → Devices. You are responsible for what is done with your account. You can delete your account at any time in Settings.',
        ],
        [
            'title' => 'Subscriptions and payment',
            'body' => 'Each Qbank is sold separately: the MRCP 1 Qbank (MRCP Part 1) and the MRCP 2 Qbank (MRCP Part 2). The price and the length of access are shown on the pricing page when you subscribe. :payment_terms Access starts when your payment is confirmed and your subscription is activated, and ends at the end of the period shown in your account. A subscription does not renew on its own; to keep access, buy a new period before it ends, and the new period is added to the time you have left. Without a subscription you can use the free demo questions only.',
        ],
        [
            'title' => 'Refunds',
            'body' => 'Because access starts as soon as your subscription is activated, a subscription you have started to use is not refunded, except where the law gives you a right to a refund. If you were charged by mistake, or you paid but could not get access, contact us at :email within 14 days of payment and we will put it right or refund you. The Refund policy page explains this in full.',
        ],
        [
            'title' => 'Copyright: how you may use the content',
            'body' => 'All questions, answers, explanations, textbook chapters, images, diagrams and other content of :service are protected by copyright and belong to :owner or to those who licensed them to us. All rights are reserved. Your subscription gives you a personal licence to read them for your own revision while your subscription runs; it gives you no other right to the content. Without our written permission you must not copy, download, photograph, screenshot, record, scrape, print, share, publish, sell or reuse any of the content, in whole or in part. This includes posting it on another website, app, question bank, course or study group, and on social media or messaging services such as Facebook, Instagram, YouTube, TikTok, X, Telegram or WhatsApp, and using it to train or build an AI model or another product. These rules continue after your subscription ends.',
        ],
        [
            'title' => 'How we protect the content',
            'body' => 'The web app blocks copying and printing, and it may show a watermark with your email address on the pages you view, so that leaked content can be traced to the account it came from. It also counts how many questions and pages each account opens: an account that opens an unusual number in a short time is paused for a while, and we may look into it. Where we find our content copied elsewhere, we will ask the website or platform to remove it (for example through a copyright takedown notice), close the accounts involved without a refund, and we may take legal action to protect our rights.',
        ],
        [
            'title' => 'Fair use',
            'body' => 'Do not try to get around the copy protection, the access checks or the usage limits; do not use bots, scripts or other automated tools to read or save the site; do not interfere with the service or other users; and do not post anything unlawful, offensive or misleading in comments or reports.',
        ],
        [
            'title' => 'Comments, notes and reports',
            'body' => 'Your notes and bookmarks are private. Comments you post on a question are shown to other students with your account name, and you keep responsibility for them. We may hide or remove comments that break these terms. When you report an error in a question, you let us use your report to improve the content.',
        ],
        [
            'title' => 'AI tutor',
            'body' => 'The AI tutor answers your questions about an MCQ using an AI model. Its answers are generated automatically and can be wrong or incomplete: check them against the explanation and the current guideline. The number of AI requests per day is limited. The AI tutor is not available during an open mock exam.',
        ],
        [
            'title' => 'Leaderboard',
            'body' => 'The leaderboard is optional. You appear on it only after you choose to join and pick a display name in Settings. We may remove a display name that is offensive or that identifies someone else.',
        ],
        [
            'title' => 'Suspending or closing accounts',
            'body' => 'We may suspend or close an account that shares access, copies or redistributes content, or otherwise breaks these terms. If we close an account because of such a breach, the remaining subscription time is not refunded.',
        ],
        [
            'title' => 'Availability and changes',
            'body' => 'We work to keep the service available and the content accurate, but the service is provided as it is: it may sometimes be unavailable, and content may be changed, corrected or removed. We may update these terms; the date below shows the latest version, and important changes will be announced in the app.',
        ],
        [
            'title' => 'Liability',
            'body' => 'Nothing in these terms limits liability that cannot be limited by law. Otherwise, we are not liable for exam results, for decisions you make based on the content, or for indirect losses, and our total liability to you is limited to the amount you paid us in the 12 months before the claim.',
        ],
        [
            'title' => 'Law and contact',
            'body' => 'These terms are governed by the law of :law. Questions about these terms: :email.',
        ],
    ],
];
