<?php

namespace App\Support;

use App\Models\Question;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Renders and normalises the rich content of an MCQ.
 *
 * Question text, explanation, key points and mnemonics are Markdown. They are
 * rendered with raw HTML stripped and unsafe links (javascript:, data:)
 * removed, so the output can be shown with v-html. GitHub-flavoured Markdown
 * gives tables, and ![alt](url) gives images uploaded in the admin editor.
 */
final class QuestionContent
{
    private const MARKDOWN_OPTIONS = [
        'html_input' => 'strip',
        'allow_unsafe_links' => false,
        'max_nesting_level' => 20,
        'renderer' => ['soft_break' => "<br>\n"],
    ];

    /** Markdown to safe HTML, or null for empty text. */
    public static function html(?string $markdown): ?string
    {
        if ($markdown === null || trim($markdown) === '') {
            return null;
        }

        $html = trim((string) Str::markdown($markdown, self::MARKDOWN_OPTIONS));

        // Browsers keep a saved diagram for a week: the version makes them fetch it again after diagrams:refresh.
        return preg_replace('#(/storage/question-diagrams/[0-9a-f]{40}\.svg)(?=")#', '$1?v='.self::DIAGRAM_VERSION, $html) ?? $html;
    }

    /**
     * The question text: like html(), but a diagram whose labels name the
     * answer is shown from its copy without them (QuestionDiagram::STEM_SUFFIX).
     */
    public static function stemHtml(?string $markdown): ?string
    {
        $html = self::html($markdown);
        if ($html === null || ! str_contains($html, '/storage/question-diagrams/')) {
            return $html;
        }
        $disk = Storage::disk('public');

        return preg_replace_callback('#/storage/question-diagrams/([0-9a-f]{40})\.svg(?=[?"])#', function (array $match) use ($disk): string {
            $stem = 'question-diagrams/'.$match[1].QuestionDiagram::STEM_SUFFIX;

            return $disk->exists($stem) ? '/storage/'.$stem : $match[0];
        }, $html) ?? $html;
    }

    /** Raise when the saved diagrams are refreshed with a new look (QuestionDiagram, diagrams:refresh). */
    public const DIAGRAM_VERSION = 2;

    /**
     * The explanation as HTML, its section headings marked by kind: a paragraph that is only bold
     * words ("**Why the other options are wrong**") becomes an <h4> with a class per kind, so each
     * kind of heading has its own colour (resources/css/app.css, .mw-exp-h--…) while the text stays black.
     */
    public static function explanationHtml(?string $markdown): ?string
    {
        $html = self::html($markdown);
        if ($html === null) {
            return null;
        }

        return preg_replace_callback(
            '~<p>\s*<strong>([^<]{1,160})</strong>\s*:?\s*</p>~u',
            fn (array $match): string => '<h4 class="mw-exp-h mw-exp-h--'.self::headingKind(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')).'">'.$match[1].'</h4>',
            $html,
        ) ?? $html;
    }

    /** correct | wrong | table | key | note: what an explanation heading introduces. */
    private static function headingKind(string $heading): string
    {
        return match (true) {
            preg_match('/wrong|incorrect|other options|why not|distractor/i', $heading) === 1 => 'wrong',
            preg_match('/correct|right|the answer|^explanation|^answer/i', $heading) === 1 => 'correct',
            preg_match('/table|diagram|algorithm|pathway|flow|chart|classification/i', $heading) === 1 => 'table',
            preg_match('/key|pearl|tip|remember|mnemonic|memory|important|practical|facts|summary/i', $heading) === 1 => 'key',
            default => 'note',
        };
    }

    /** The video id of a YouTube watch, share, shorts or embed link. */
    public static function youtubeId(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        $pattern = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#].*)?$~';

        return preg_match($pattern, trim($url), $match) === 1 ? $match[1] : null;
    }

    /**
     * Keep references that have a title. The editor writes the citation text;
     * nothing here invents or completes a citation.
     *
     * @param  array<int|string, mixed>|null  $references
     * @return list<array{source: string, title: string, url: string|null, year: string|null}>|null
     */
    public static function cleanReferences(?array $references): ?array
    {
        $clean = [];
        foreach ($references ?? [] as $reference) {
            if (! is_array($reference)) {
                continue;
            }
            $title = trim((string) ($reference['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $source = (string) ($reference['source'] ?? 'Other');
            $clean[] = [
                'source' => array_key_exists($source, Question::REFERENCE_SOURCES) ? $source : 'Other',
                'title' => Str::limit($title, 500, ''),
                'url' => self::safeUrl($reference['url'] ?? null),
                'year' => self::year($reference['year'] ?? null),
            ];
        }

        return $clean === [] ? null : array_slice($clean, 0, 20);
    }

    /**
     * Keep image links with a valid http(s) address, or a search of this site's
     * Image Atlas ("/image-atlas?q=…"), which is how uploaded quiz pages link images.
     *
     * @param  array<int|string, mixed>|null  $links
     * @return list<array{label: string, url: string}>|null
     */
    public static function cleanLinks(?array $links): ?array
    {
        $clean = [];
        foreach ($links ?? [] as $link) {
            if (! is_array($link)) {
                continue;
            }
            $url = self::atlasUrl($link['url'] ?? null) ?? self::safeUrl($link['url'] ?? null);
            if ($url === null) {
                continue;
            }
            $label = trim((string) ($link['label'] ?? ''));
            $clean[] = ['label' => Str::limit($label !== '' ? $label : (parse_url($url, PHP_URL_HOST) ?: 'Image'), 120, ''), 'url' => $url];
        }

        return $clean === [] ? null : array_slice($clean, 0, 20);
    }

    /** A trimmed search term of at most 150 characters, or null. */
    public static function cleanSearchTerm(?string $term): ?string
    {
        $term = trim(preg_replace('/\s+/', ' ', (string) $term) ?? '');
        // Imported terms are often a video title: "YouTube: … explained – Zero to Finals". Keep the topic.
        $topic = preg_replace([
            '/^\s*(?:youtube|video|watch)\s*:\s*/iu',
            '/\b(?:explained|explanation|lecture|tutorial|zero to finals|osmosis|ninja nerd|geeky medics|youtube|mrcp(?:\s*\(uk\))?(?:\s*part\s*[12])?)\b/iu',
            '/\bNICE\s+(?:NG|CG|QS|TA|DG|PH)\d+\b/iu',
        ], ' ', $term) ?? $term;
        $topic = trim((string) preg_replace('/\s+/', ' ', $topic), " \t-–—:;,.|/");
        $term = $topic !== '' ? $topic : $term;

        return $term === '' ? null : mb_substr($term, 0, 150);
    }

    /**
     * Known image search sites in config order. Null (every site) when none or all are chosen.
     *
     * @param  array<int|string, mixed>|null  $sites
     * @return list<string>|null
     */
    public static function cleanSearchSites(?array $sites): ?array
    {
        $known = array_keys((array) config('student.image_search'));
        $chosen = array_values(array_intersect($known, array_map('strval', $sites ?? [])));

        return $chosen === [] || count($chosen) === count($known) ? null : $chosen;
    }

    /**
     * Live search links on the configured image sites for a term.
     *
     * @param  array<int|string, mixed>|null  $sites
     * @return list<array{site: string, label: string, url: string}>
     */
    public static function searchLinks(?string $term, ?array $sites): array
    {
        $term = self::cleanSearchTerm($term);
        if ($term === null) {
            return [];
        }
        $chosen = self::cleanSearchSites($sites);
        $links = [];
        foreach ((array) config('student.image_search') as $site => $provider) {
            if ($chosen !== null && ! in_array($site, $chosen, true)) {
                continue;
            }
            $links[] = ['site' => (string) $site, 'label' => (string) $provider['label'], 'url' => str_replace('{q}', rawurlencode($term), (string) $provider['url'])];
        }

        return $links;
    }

    /**
     * Keep YouTube links (youtube.com or youtu.be over https) with a label.
     *
     * @param  array<int|string, mixed>|null  $links
     * @return list<array{label: string, url: string}>|null
     */
    public static function cleanYoutubeLinks(?array $links): ?array
    {
        $clean = [];
        foreach ($links ?? [] as $link) {
            $url = is_array($link) ? self::safeUrl($link['url'] ?? null) : null;
            $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
            if ($url === null || ! str_starts_with($url, 'https://') || ! in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com', 'youtu.be'], true)) {
                continue;
            }
            $label = trim((string) ($link['label'] ?? ''));
            $clean[$url] = ['label' => Str::limit($label !== '' ? $label : 'YouTube', 160, ''), 'url' => $url];
        }

        return $clean === [] ? null : array_slice(array_values($clean), 0, 20);
    }

    /**
     * The answer content shown once a question is answered (or a mock closes).
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{explanation: string|null, explanation_html: string|null, key_points_html: string|null, mnemonics_html: string|null, references: list<array{source: string, title: string, url: string, year: string|null, link: string}>, youtube_id: string|null, youtube_links: list<array{label: string, url: string}>, image_links: list<array{label: string, url: string}>, image_search: string|null, image_searches: list<array{site: string, label: string, url: string}>}
     */
    public static function reveal(array $snapshot): array
    {
        $explanation = isset($snapshot['explanation']) ? (string) $snapshot['explanation'] : null;

        return [
            'explanation' => $explanation,
            'explanation_html' => self::explanationHtml($explanation),
            'key_points_html' => self::html(isset($snapshot['key_points']) ? (string) $snapshot['key_points'] : null),
            'mnemonics_html' => self::html(isset($snapshot['mnemonics']) ? (string) $snapshot['mnemonics'] : null),
            'references' => array_map(self::linkReference(...), self::cleanReferences(is_array($snapshot['references'] ?? null) ? $snapshot['references'] : null) ?? []),
            'youtube_id' => self::youtubeId(isset($snapshot['youtube_url']) ? (string) $snapshot['youtube_url'] : null),
            'youtube_links' => self::cleanYoutubeLinks(is_array($snapshot['youtube_links'] ?? null) ? $snapshot['youtube_links'] : null) ?? [],
            'image_links' => self::cleanLinks(is_array($snapshot['image_links'] ?? null) ? $snapshot['image_links'] : null) ?? [],
            'image_search' => self::cleanSearchTerm(isset($snapshot['image_search']) ? (string) $snapshot['image_search'] : null),
            'image_searches' => self::searchLinks(
                isset($snapshot['image_search']) ? (string) $snapshot['image_search'] : null,
                is_array($snapshot['image_search_sites'] ?? null) ? $snapshot['image_search_sites'] : null,
            ),
            // The upload's topic ("Thyroid: Carbimazole agranulocytosis") often names the answer, so it is shown only here.
            'topic' => self::topic(is_array($snapshot['labels'] ?? null) ? ($snapshot['labels']['reference'] ?? null) : null),
        ];
    }

    /**
     * The source label of an MCQ as students may see it after answering: without the upload
     * bookkeeping ("(HTML upload #12)", "PDF upload #3, question 4"); null when nothing is left.
     */
    public static function topic(mixed $label): ?string
    {
        $text = trim((string) preg_replace(['/\s*\((?:HTML|PDF) upload #\d+\)/i', '/^(?:HTML|PDF) upload #\d+(?:, question \d+)?$/i'], '', trim((string) $label)));

        return $text === '' ? null : $text;
    }

    /**
     * Makes every reference clickable for students. A saved link is kept ("source").
     * A NICE guidance code (NG12, CG184, TA455, QS15…) links to its page on nice.org.uk,
     * whose address is built from the code ("nice"). Anything else opens a web search for
     * the citation ("search"), so no address is ever made up.
     *
     * @param  array{source: string, title: string, url: string|null, year: string|null}  $reference
     * @return array{source: string, title: string, url: string, year: string|null, link: string}
     */
    public static function linkReference(array $reference): array
    {
        if ($reference['url'] !== null) {
            return [...$reference, 'url' => $reference['url'], 'link' => 'source'];
        }
        // Only codes that live under nice.org.uk/guidance/, and only when the citation names NICE.
        if (preg_match('/\bNICE\b/i', $reference['title']) === 1
            && preg_match('/\b(NG|CG|QS|TA|PH|DG|IPG|MTG|HTG|HST|SC)\s?(\d{1,4})\b/', $reference['title'], $match) === 1) {
            return [...$reference, 'url' => 'https://www.nice.org.uk/guidance/'.strtolower($match[1]).$match[2], 'link' => 'nice'];
        }

        return [...$reference, 'url' => 'https://www.google.com/search?q='.rawurlencode(self::searchQuery($reference['title'])), 'link' => 'search'];
    }

    /**
     * Guideline bodies cited by their initials. A web search for the initials alone
     * can land on an unrelated organisation ("BASH 2019" is not a medical body to a
     * search engine), so the search adds the full name. Only well-known bodies.
     */
    private const GUIDELINE_BODIES = [
        'AASLD' => 'American Association for the Study of Liver Diseases',
        'ABN' => 'Association of British Neurologists',
        'ACR' => 'American College of Rheumatology',
        'ATS' => 'American Thoracic Society',
        'BAD' => 'British Association of Dermatologists',
        'BASH' => 'British Association for the Study of Headache',
        'BASHH' => 'British Association for Sexual Health and HIV',
        'BASL' => 'British Association for the Study of the Liver',
        'BCSH' => 'British Committee for Standards in Haematology',
        'BHIVA' => 'British HIV Association',
        'BSG' => 'British Society of Gastroenterology',
        'BSH' => 'British Society for Haematology',
        'BSR' => 'British Society for Rheumatology',
        'BTS' => 'British Thoracic Society',
        'EASL' => 'European Association for the Study of the Liver',
        'ERS' => 'European Respiratory Society',
        'ESC' => 'European Society of Cardiology',
        'ESMO' => 'European Society for Medical Oncology',
        'EULAR' => 'European Alliance of Associations for Rheumatology',
        'FSRH' => 'Faculty of Sexual and Reproductive Healthcare',
        'GINA' => 'Global Initiative for Asthma',
        'GOLD' => 'Global Initiative for Chronic Obstructive Lung Disease',
        'IHS' => 'International Headache Society',
        'RCP' => 'Royal College of Physicians',
        'SIGN' => 'Scottish Intercollegiate Guidelines Network',
    ];

    /** The web search for a citation: its text, plus the full name of any body it cites by initials. */
    public static function searchQuery(string $title): string
    {
        $names = [];
        foreach (self::GUIDELINE_BODIES as $initials => $name) {
            if (preg_match('/(?<![A-Za-z])'.$initials.'(?![A-Za-z])/', $title) === 1 && stripos($title, $name) === false) {
                $names[] = $name;
            }
        }

        if ($names === []) {
            return $title;
        }

        return $title.' '.implode(' ', $names).(stripos($title, 'guideline') === false ? ' guideline' : '');
    }

    /** A search of this site's Image Atlas, kept as a path so it works on any domain. */
    private static function atlasUrl(mixed $url): ?string
    {
        if (! is_string($url) || ! str_starts_with(trim($url), '/image-atlas')) {
            return null;
        }
        $url = trim($url);

        return strlen($url) <= 2048 && preg_match('#^/image-atlas(\?[^\s<>"]*)?$#', $url) === 1 ? $url : null;
    }

    private static function safeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true) ? $url : null;
    }

    private static function year(mixed $year): ?string
    {
        $year = trim((string) ($year ?? ''));

        return preg_match('/^(19|20)\d{2}$/', $year) === 1 ? $year : null;
    }
}
