<?php

namespace App\Support;

use App\Models\Exam;
use Illuminate\Http\Request;

/**
 * The SEO tags written into the first HTML of every page (resources/views/app.blade.php),
 * so search engines and link previews get a title, description, canonical address and
 * structured data before any JavaScript runs. Inertia's <Head> may refine them after.
 * Public marketing pages are indexed; login, account and app pages are not.
 */
final class Seo
{
    /** Public pages search engines may index. */
    private const INDEXED = ['home', 'landing.demo', 'legal.terms', 'legal.privacy', 'legal.refunds', 'contact', 'cookie-settings', 'register'];

    /**
     * @return array{title: string, description: string, canonical: string, robots: string, image: string, json_ld: string}
     */
    public static function for(Request $request): array
    {
        $name = (string) config('app.name');
        $route = (string) $request->route()?->getName();
        $default = 'Exam-style MCQs for the MRCP Part 1 and MRCP Part 2 written exams, with detailed explanations citing NICE and WHO guidance, past paper MCQs, timed mock exams, an extended textbook and an AI tutor.';

        [$title, $description] = match ($route) {
            'home' => [$name.' - MRCP Part 1 & Part 2 Question Bank', $default],
            'landing.demo' => self::demo($request, $name),
            'legal.terms' => ['Terms of use - '.$name, 'The terms that apply when you use '.$name.', the MRCP Part 1 and Part 2 question bank.'],
            'legal.privacy' => ['Privacy notice - '.$name, 'How '.$name.' collects, uses and protects your personal data.'],
            'legal.refunds' => ['Refund policy - '.$name, 'When you can get your money back for a '.$name.' subscription, and how to ask.'],
            'contact' => ['Contact - '.$name, 'Contact the '.$name.' team about subscriptions, payments or the MRCP question bank.'],
            'register' => ['Create your account - '.$name, 'Choose your MRCP Qbank and create your '.$name.' account.'],
            default => [$name, $default],
        };

        $url = rtrim((string) config('app.url'), '/');
        $canonical = $route === 'home' ? $url.'/' : $url.'/'.ltrim($request->path(), '/');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => in_array($route, self::INDEXED, true) ? 'index, follow' : 'noindex, nofollow',
            'image' => asset('brand/mrcp-world-logo-full.light.png'),
            'json_ld' => $route === 'home' ? self::structuredData($name, $url) : '',
        ];
    }

    /** @return array{0: string, 1: string} */
    private static function demo(Request $request, string $name): array
    {
        $exam = Exam::where('slug', (string) $request->route('slug'))->value('name') ?? 'MRCP';

        return ['Free '.$exam.' practice questions - '.$name, 'Try free '.$exam.' exam-style MCQs with answers and explanations from the '.$name.' question bank.'];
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
                ],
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
}
