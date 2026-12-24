<?php

namespace App\Support;

/**
 * The text of a public page written into the first HTML (inside the app element, so Vue
 * replaces it when it starts). The page is built in the browser, and crawlers that do not
 * run JavaScript (AI search, link previews) would otherwise see an empty page. The text
 * comes from the same props and copy as the Vue page; it is visually hidden for the moment
 * before the app starts, so visitors never see it flash.
 */
final class Prerender
{
    private const VIEWS = [
        'Welcome' => 'prerender.welcome',
        'ExamDemo' => 'prerender.demo',
        'Legal/Terms' => 'prerender.legal',
        'Legal/Privacy' => 'prerender.legal',
        'Legal/Refunds' => 'prerender.legal',
        'Legal/Cookies' => 'prerender.legal',
        'Legal/Contact' => 'prerender.contact',
        'Legal/About' => 'prerender.about',
        'Legal/HowToSubscribe' => 'prerender.how-to-subscribe',
        'Legal/SecurePayment' => 'prerender.secure-payment',
        'ExamPage' => 'prerender.exam-page',
        'SampleQuestions' => 'prerender.sample-questions',
        'McqOfTheDay' => 'prerender.mcq-of-the-day',
    ];

    /** @param  array<string, mixed>  $page */
    public static function view(array $page): ?string
    {
        // The app runs without Inertia SSR (Hostinger has no Node); with the script-element mode the markup differs.
        if (config('inertia.use_script_element_for_initial_page')) {
            return null;
        }

        return self::VIEWS[(string) ($page['component'] ?? '')] ?? null;
    }

    /** Markdown or plain text as short plain paragraphs. */
    public static function text(?string $value): string
    {
        $text = trim(strip_tags(QuestionContent::html((string) $value)));

        return preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5)) ?? '';
    }
}
