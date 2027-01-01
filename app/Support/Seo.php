<?php

namespace App\Support;

use App\Models\Exam;
use App\Models\Plan;
use Illuminate\Http\Request;

/**
 * The SEO tags written into the first HTML of every page (resources/views/app.blade.php),
 * so search engines and link previews get a title, description, canonical address and
 * structured data before any JavaScript runs. Inertia's <Head> may refine them after.
 * Public marketing pages are indexed; login, account and app pages are not.
 */
final class Seo
{
    /**
     * Public pages search engines may index. Not the sign-up form or the cookie page: Google listed
     * /register?exam=… and /cookie-settings in results with nothing to read (2026-12-21).
     */
    private const INDEXED = ['home', 'landing.demo', 'legal.terms', 'legal.privacy', 'legal.refunds', 'contact', 'about', 'how-to-subscribe', 'secure-payment', 'exam-page', 'sample-questions', 'mcq-of-the-day'];

    /**
     * @return array{title: string, description: string, canonical: string, robots: string, image: string, json_ld: string}
     */
    public static function for(Request $request): array
    {
        $name = (string) config('app.name');
        $route = (string) $request->route()?->getName();
        ['title' => $title, 'description' => $description] = self::meta($request);

        $url = rtrim((string) config('app.url'), '/');
        $canonical = $route === 'home' ? $url.'/' : $url.'/'.ltrim($request->path(), '/');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => in_array($route, self::INDEXED, true) ? 'index, follow' : 'noindex, nofollow',
            // 1200×630, the size link previews (WhatsApp, Facebook, LinkedIn, X) show as a large card.
            'image' => asset('brand/og-image.png'),
            'json_ld' => match ($route) {
                'home' => self::structuredData($name, $url),
                'exam-page' => self::examPageData((string) $request->route('page'), $url),
                'sample-questions' => self::sampleQuestionsData((string) $request->route('page'), $url),
                'mcq-of-the-day' => self::mcqOfTheDayData((string) $request->route('page'), $url),
                default => '',
            },
        ];
    }

    /**
     * The page's title and description. The first HTML has them (app.blade.php), and the public
     * pages set the same ones once Vue runs (shared prop `seo`, components/SeoHead.vue): Google
     * reads the page after its JavaScript, and the Vue titles used to replace these with shorter ones.
     *
     * @return array{title: string, description: string}
     */
    public static function meta(Request $request): array
    {
        $name = (string) config('app.name');
        $route = (string) $request->route()?->getName();
        $default = 'Exam-style MCQs for the MRCP Part 1 and MRCP Part 2 written exams, with detailed explanations citing NICE and WHO guidance, past paper MCQs, timed mock exams, an extended textbook and an AI tutor.';

        [$title, $description] = match ($route) {
            'home' => [$name.' - MRCP Part 1 & Part 2 Question Bank', $default],
            'landing.demo' => self::demo($request, $name),
            'legal.terms' => ['Terms of use - '.$name, 'The terms that apply when you use '.$name.', the MRCP Part 1 and Part 2 question bank.'],
            'legal.privacy' => ['Privacy notice - '.$name, 'How '.$name.' collects, uses and protects your personal data.'],
            'certificates.verify' => ['Certificate check - '.$name, 'Check that a '.$name.' mock certificate is genuine.'],
            'legal.refunds' => ['Refund policy - '.$name, 'When you can get your money back for a '.$name.' subscription, and how to ask.'],
            'exam-page' => self::examPage($request, $name),
            'sample-questions' => self::sampleQuestions($request, $name),
            'mcq-of-the-day' => self::mcqOfTheDay($request, $name),
            'how-to-subscribe' => ['How to subscribe - '.$name, 'How to subscribe to a '.$name.' Qbank in four steps: choose your Qbank and sign up, pay by card, confirm your email and start revising.'],
            'secure-payment' => ['Paying safely with Stripe - '.$name, 'How card payment works on '.$name.': your card details go to Stripe only, how to recognise the real Stripe page, and what to do when a card does not work.'],
            'about' => ['About us - '.$name, 'Who runs '.$name.', the MRCP Part 1 and Part 2 question bank, how its MCQs are written and checked, and how to contact the team.'],
            'contact' => ['Contact - '.$name, 'Contact the '.$name.' team about subscriptions, payments or the MRCP question bank.'],
            'register' => ['Create your account - '.$name, 'Choose your MRCP Qbank and create your '.$name.' account.'],
            'cookie-settings' => ['Cookie settings - '.$name, 'The cookies '.$name.' uses and how to manage them.'],
            default => [$name, $default],
        };

        return ['title' => $title, 'description' => $description];
    }

    /** @return array{0: string, 1: string} */
    private static function demo(Request $request, string $name): array
    {
        $exam = once(fn (): ?Exam => Exam::with('qbank:id,slug')->where('slug', (string) $request->route('slug'))->first(['id', 'name', 'qbank_id']));
        // The words people search for ("MRCP Part 1"), not the Qbank's own name ("MRCP 1 Qbank").
        $part = collect(ExamPage::PAGES)->firstWhere('qbank', $exam?->qbank?->slug)['part'] ?? null;
        $label = $part !== null ? 'MRCP '.$part : (trim((string) preg_replace('/\s*qbank\s*/i', ' ', (string) $exam?->name)) ?: 'MRCP');

        // "Demo" here, "sample questions" on the sample questions page: each page its own title.
        return ['Free '.$label.' demo - practise in the real app | '.$name, 'Try the free '.$label.' demo: exam-style MCQs in the real practice screen of the '.$name.' question bank, with the answer and a detailed explanation after each one.'];
    }

    /**
     * The landing page FAQ (the same questions and answers the page shows), for FAQ results.
     *
     * @return list<array<string, mixed>>
     */
    private static function faqPage(string $url): array
    {
        $questions = array_map(fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a'].($item['href'] !== null ? ' '.$url.$item['href'] : '')],
        ], LandingCopy::faq());

        return $questions === [] ? [] : [['@type' => 'FAQPage', '@id' => $url.'/#faq', 'mainEntity' => $questions]];
    }

    /**
     * Each Qbank on sale as a product with its plans as offers (real prices from Plans).
     *
     * @return list<array<string, mixed>>
     */
    private static function products(string $name, string $url): array
    {
        $plans = Plan::where('is_active', true)->whereNotNull('qbank_id')
            ->with(['qbank:id,name,description,is_active'])
            ->orderBy('sort_order')->orderBy('duration_days')->get()
            ->filter(fn (Plan $plan): bool => $plan->qbank !== null && $plan->qbank->is_active)
            ->groupBy('qbank_id');

        $products = [];
        foreach ($plans as $group) {
            /** @var Plan $first */
            $first = $group->first();
            $qbank = $first->qbank;
            $products[] = [
                '@type' => 'Product',
                'name' => $qbank->name.($qbank->description ? ' ('.$qbank->description.')' : ''),
                'description' => 'Question bank'.($qbank->description ? ' for '.$qbank->description : '').': exam-style MCQs with detailed explanations, past paper MCQs, timed mock exams, the extended textbook and the image atlas.',
                'image' => asset('brand/og-image.png'),
                'brand' => ['@type' => 'Brand', 'name' => $name],
                'offers' => $group->map(fn (Plan $plan): array => [
                    '@type' => 'Offer',
                    'name' => $plan->durationLabel(),
                    'price' => number_format((float) $plan->price, 2, '.', ''),
                    'priceCurrency' => strtoupper((string) $plan->currency),
                    'availability' => 'https://schema.org/InStock',
                    'url' => $url.'/#pricing',
                ])->values()->all(),
            ];
        }

        return $products;
    }

    /** Organization and WebSite data, so search engines can show the brand name and logo. */
    private static function structuredData(string $name, string $url): string
    {
        $owner = (string) config('legal.owner');
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $url.'/#organization',
                    'name' => $name,
                    'url' => $url.'/',
                    // On white: Google shows this logo on a light background.
                    'logo' => asset('brand/mrcp-world-mark.light.png'),
                    ...(! str_starts_with($owner, '[') && $owner !== '' ? ['legalName' => explode(',', $owner)[0]] : []),
                    ...(SocialLinks::all() !== [] ? ['sameAs' => array_values(SocialLinks::all())] : []),
                ],
                ...self::faqPage($url),
                ...self::products($name, $url),
                [
                    '@type' => 'WebSite',
                    '@id' => $url.'/#website',
                    'name' => $name,
                    'alternateName' => ['MRCPWorld', 'MRCP World Qbank'],
                    'url' => $url.'/',
                    'publisher' => ['@id' => $url.'/#organization'],
                ],
            ],
        ];

        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    /** @return array{0: string, 1: string} */
    private static function examPage(Request $request, string $name): array
    {
        $page = ExamPage::data((string) $request->route('page'));
        if ($page === null) {
            return [$name, ''];
        }
        $questions = (int) $page['stats']['questions'];
        $count = $questions >= 100 ? number_format((int) (floor($questions / 50) * 50)).'+ ' : '';

        return [
            $page['name'].' Question Bank - '.$count.'Practice Questions | '.$name,
            $page['name'].' question bank: '.$count.'exam-style MCQs with detailed explanations citing NICE and WHO guidance, past papers and a full mock exam of two 100-question papers.',
        ];
    }

    /** @return array{0: string, 1: string} */
    private static function sampleQuestions(Request $request, string $name): array
    {
        $page = SampleQuestions::data((string) $request->route('page'));
        if ($page === null) {
            return [$name, ''];
        }
        $count = count($page['questions']);

        return [
            $page['name'].' Sample Questions with Answers (Free) | '.$name,
            $count.' free '.$page['name'].' sample questions with answers and detailed explanations citing NICE and WHO guidance. Exam-style MCQs from the '.$name.' question bank.',
        ];
    }

    /**
     * The sample questions as a quiz (each MCQ with its options and correct answer) and the breadcrumbs,
     * from the same MCQs the page shows.
     */
    private static function sampleQuestionsData(string $slug, string $url): string
    {
        $page = SampleQuestions::data($slug);
        if ($page === null) {
            return '';
        }
        $questions = array_map(self::quizQuestion(...), $page['questions']);
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Quiz',
                    'name' => $page['name'].' sample questions',
                    'about' => ['@type' => 'Thing', 'name' => 'MRCP (UK) '.$page['part'].' written exam'],
                    'educationalAlignment' => ['@type' => 'AlignmentObject', 'alignmentType' => 'educationalSubject', 'targetName' => 'Internal medicine'],
                    'hasPart' => $questions,
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $url.'/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $page['name'].' Question Bank', 'item' => $url.'/'.$slug],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => 'Sample questions', 'item' => $url.'/'.$slug.'/sample-questions'],
                    ],
                ],
            ],
        ];

        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    /** Rendered HTML as one line of plain text. */
    private static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br />', '</li>'], ' ', $html)), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** FAQ and breadcrumb data of an exam's page, from the same answers the page shows. */
    private static function examPageData(string $slug, string $url): string
    {
        $page = ExamPage::data($slug);
        if ($page === null) {
            return '';
        }
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item['q'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
                    ], $page['faq']),
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $url.'/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $page['name'].' Question Bank', 'item' => $url.'/'.$slug],
                    ],
                ],
            ],
        ];

        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    /**
     * One MCQ as a schema.org Question with its options and correct answer.
     *
     * @param  array<string, mixed>  $question
     * @return array<string, mixed>
     */
    private static function quizQuestion(array $question): array
    {
        $wrong = [];
        foreach ((array) $question['options'] as $key => $text) {
            if ($key !== $question['correct_option']) {
                $wrong[] = ['@type' => 'Answer', 'text' => $key.'. '.$text];
            }
        }

        return [
            '@type' => 'Question',
            'eduQuestionType' => 'Multiple choice',
            'text' => self::plain((string) $question['body_html']),
            'suggestedAnswer' => $wrong,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $question['correct_option'].'. '.$question['options'][$question['correct_option']],
                'answerExplanation' => ['@type' => 'Comment', 'text' => mb_substr(self::plain((string) $question['explanation_html']), 0, 1000)],
            ],
        ];
    }

    /** @return array{0: string, 1: string} */
    private static function mcqOfTheDay(Request $request, string $name): array
    {
        $page = McqOfTheDay::data((string) $request->route('page'));
        if ($page === null) {
            return [$name, ''];
        }

        return [
            $page['name'].' MCQ of the Day (Free) | '.$name,
            'A free '.$page['name'].' exam-style MCQ every day, with the answer and a detailed explanation. Test yourself and share it with friends.',
        ];
    }

    /** Today's MCQ as a one-question quiz, and the breadcrumbs. */
    private static function mcqOfTheDayData(string $slug, string $url): string
    {
        $page = McqOfTheDay::data($slug);
        if ($page === null) {
            return '';
        }
        $data = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Quiz',
                    'name' => $page['name'].' MCQ of the day',
                    'about' => ['@type' => 'Thing', 'name' => 'MRCP (UK) '.$page['part'].' written exam'],
                    'hasPart' => [self::quizQuestion($page['question'])],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $url.'/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $page['name'].' Question Bank', 'item' => $url.'/'.$slug],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => 'MCQ of the day', 'item' => $url.'/'.$slug.'/mcq-of-the-day'],
                    ],
                ],
            ],
        ];

        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }
}
