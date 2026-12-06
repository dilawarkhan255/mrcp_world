<?php

namespace App\Services;

use App\Support\HtmlToMarkdown;
use Illuminate\Support\Str;

/**
 * Reads the MCQs of an interactive HTML quiz page: the questions are data inside
 * the page's script, pushed with Q.push(…) (one or more objects, or ...[ … ]),
 * declared as const Q / QS / QUESTIONS = [ … ], or kept in a
 * <script type="application/json"> block. No script is run: the data is read as
 * JavaScript literals (App\Services\JsLiteral: bare keys, '…' and `…` strings,
 * ${helper(…)} tables in explanations). Layouts seen so far:
 *
 * - long keys: id, src, orig, spec, stem (list or HTML), lab, lead, opts, ans
 *   (0-based), exp, mn, why ({index: text}), refs, yt (search terms);
 * - short keys: src ("Set A · Q25"), t (a topic in the page's const T =
 *   { key: { name, body } }), stem (HTML, the question in <p class="lead">),
 *   o, a, ex, w (a reason per option), mn, guide (references), yt and img
 *   ([label, url] pairs);
 * - one-letter keys: t (topic), q (question; s is then a section such as
 *   "Pancreas") or s (question), o, a, e (explanation, often a template with
 *   ${tbl(…)} and ${callout(…)}), w, m (mnemonic), r (reference codes such as
 *   "NG104" explained by the page's const REF = { code: [title, url] }, or one
 *   "…; …" string), k (topic keywords), yt ({label, url} or [label, url]) or
 *   y (search terms), tb (a summary table in const T or a diagram in const D),
 *   tbh (the table itself), src;
 * - topic maps: const TOPICS = { code: { title, card, mn, ref, yt } } gives a
 *   question (t: code) its table, mnemonic, references and videos;
 * - JSON blocks: topic, stem, lead, opts, ans, sec ([{h, html}]: explanation,
 *   memory hook, why the others are wrong…), refs and yt ([{t, u}]), at (the
 *   atlas search) and img ([{t, q, s}]: Image Atlas searches).
 *
 * The subject is the item's specialty or the page title's last part ("MRCP 2
 * Pastpapers · Rheumatology" gives Rheumatology). The HTML parts are turned
 * into the Markdown that MCQ fields use; SVG diagrams are saved as images.
 */
class HtmlQuizParser
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    /**
     * Where the question data starts: Q.push( / QS.push( / QB.push( calls, Q({ … }) calls
     * (a page's own function Q(o) that collects them), or const Q / QS / QB / QUESTIONS / DATA = [.
     */
    private const SOURCES = '/\b(?:Q|QS|QB|QUESTIONS)\.push\s*(?=\()|(?<![\w.$])Q\s*(?=\(\s*\{)|\b(?:const|let|var)\s+(?:Q|QS|QB|QUESTIONS|questions|DATA)\s*=\s*(?=\[)/';

    /** The opening tag of a <script type="application/json"> block holding the questions. */
    private const JSON_OPEN = '/<script\b[^>]*type\s*=\s*["\']application\/json["\'][^>]*>/i';

    /**
     * Whether the page marks its first option as the answer when a question has no
     * answer key (it shuffles the options itself before showing them).
     */
    private bool $firstOptionCorrect = false;

    /** Links in an explanation that point at pictures, shown as the MCQ's image links. */
    private const IMAGE_SITES = '/(radiopaedia|dermnet|litfl\.com\/.*ecg|ecgwaves|tbm=isch|udm=2|images\.google|wikimedia|webeye|eyewiki)/i';

    /**
     * The page's lookup maps: topics (name, table, mnemonic, references, videos),
     * tables and diagrams by key, and references by code.
     *
     * @var array{topics: array<string, array<string, mixed>>, tables: array<string, string>, refs: array<string, array{title: string, url: string|null}>}
     */
    private array $context = ['topics' => [], 'tables' => [], 'refs' => []];

    private readonly HtmlToMarkdown $html;

    public function __construct(?HtmlToMarkdown $html = null)
    {
        $this->html = $html ?? new HtmlToMarkdown;
    }

    /** Whether the file looks like such a quiz page. */
    public function looksLikeQuiz(string $html): bool
    {
        return preg_match('/<html|<!doctype|<script|<head|<title|<meta|<style/i', substr($html, 0, 5000)) === 1
            && (preg_match(self::SOURCES, $html) === 1 || $this->jsonSources($html) !== [] || is_array($this->dataObject($html)['qs'] ?? null));
    }

    /**
     * @return list<array{number: int, key: string, stem: string, options: array<string, string>, correct_option: string|null, explanation: string, subject: string, title: string, key_points: string, mnemonics: string, references: list<array{source: string, title: string, url?: string}>, image_links: list<array{label: string, url: string}>, youtube_links: list<array{label: string, url: string}>, source: string}>
     */
    public function parse(string $html): array
    {
        $this->context = $this->context($html);
        // opts = q.o.map((t, j) => ({t, c: j === 0, …})): without an answer key the first option is correct.
        $this->firstOptionCorrect = preg_match('/\bc\s*:\s*j\s*===?\s*0\b/', $html) === 1;
        // ${T.na} in an explanation is a table of the page's const T: put that table there.
        $html = preg_replace_callback(
            '/\$\{\s*T\.(\w+)\s*\}/',
            fn (array $match): string => str_replace(['`', '${'], ["'", '$ {'], $this->context['tables'][$match[1]] ?? ''),
            $html,
        ) ?? $html;

        $items = [];
        foreach ([...$this->sources($html), ...$this->jsonSources($html)] as $values) {
            foreach ($values as $item) {
                // A question has options; anything else pushed (settings, helpers) is skipped.
                if (is_array($item) && ! array_is_list($item) && is_array($this->pick($item, 'opts', 'o', 'options'))) {
                    $items[] = $item;
                }
            }
        }

        $subject = $this->pageSubject($html);
        $questions = [];
        $keys = [];
        foreach ($items as $index => $item) {
            $question = $this->question($item, $index + 1, $subject);
            // Two items with the same key would overwrite each other: keep the later one apart.
            if (isset($keys[$question['key']])) {
                $question['key'] = Str::limit($question['key'], 34, '').'-'.($index + 1);
            }
            $keys[$question['key']] = true;
            $questions[] = $question;
        }

        return $questions;
    }

    /**
     * The subject named by the page title: "MRCP 2 Pastpapers · Rheumatology",
     * "MRCP Part 1 – Rheumatology (22 MCQs)" or "MRCP Part 1 Gastroenterology & Hepatology pastpapers".
     */
    private function pageSubject(string $html): string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match) !== 1) {
            return '';
        }
        $title = $this->text($match[1]);
        $parts = preg_split('/\s+[·–—|-]\s+/u', $title) ?: [];
        if (count($parts) < 2) {
            // No separator: drop the exam in front and "past papers" behind.
            $bare = preg_replace(['/^\s*MRCP\s*(\(UK\)\s*)?(Part\s*)?[12]\b\s*/i', '/\s*\bpast\s*papers?\b\s*$/i'], '', $title) ?? '';

            return $bare !== $title ? trim($bare) : '';
        }

        return trim(preg_replace('/\s*\(\d+\s*(MCQs?|questions?)\)\s*$/i', '', (string) end($parts)) ?? '');
    }

    /**
     * The page's maps: const T / D (tables and diagrams by key, or topics with a
     * name), const TOPICS (topics with a table, mnemonic, references and videos)
     * and const REF / REFS (references by code).
     *
     * @return array{topics: array<string, array<string, mixed>>, tables: array<string, string>, refs: array<string, array{title: string, url: string|null}>}
     */
    private function context(string $html): array
    {
        $context = ['topics' => [], 'tables' => [], 'refs' => []];
        foreach (['T', 'D', 'TOPICS', 'REF', 'REFS', 'NICE'] as $name) {
            // const NAME = { … }, and more entries added later by Object.assign(NAME, { … }).
            preg_match_all('/(?:(?:const|let|var)\s+'.$name.'\s*=\s*|Object\.assign\(\s*'.$name.'\s*,\s*)(?=\{)/', $html, $matches, PREG_OFFSET_CAPTURE);
            $map = [];
            foreach ($matches[0] as [$match, $offset]) {
                $part = JsLiteral::valueAt($html, $offset + strlen($match));
                $map = is_array($part) && ! array_is_list($part) ? $part + $map : $map;
            }
            foreach ($map as $key => $value) {
                $key = (string) $key;
                if (in_array($name, ['REF', 'REFS', 'NICE'], true)) {
                    $link = $this->links([$value])[0] ?? null;
                    if ($link !== null) {
                        $context['refs'][$key] = ['title' => $link['label'], 'url' => $link['url']];
                    }
                } elseif (is_string($value)) {
                    $context['tables'][$key] ??= $value;
                } elseif (is_array($value) && ! array_is_list($value)) {
                    $context['topics'][$key] = $value;
                }
            }
        }
        // DATA.topics names each topic code: {A: "Arrhythmias & ALS"}.
        $topics = $this->dataObject($html)['topics'] ?? null;
        foreach (is_array($topics) ? $topics : [] as $key => $name) {
            if (is_string($name) && $name !== '') {
                $context['topics'][(string) $key] ??= ['name' => $name];
            }
        }

        return $context;
    }

    /** @var array<string, array<mixed>> The page's const DATA = { … } object, read once per page. */
    private array $dataObjects = [];

    /**
     * The page's const DATA = { … } object (an object, not a list), or [].
     *
     * @return array<mixed>
     */
    private function dataObject(string $html): array
    {
        $hash = md5($html);
        if (! isset($this->dataObjects[$hash])) {
            $value = preg_match('/\b(?:const|let|var)\s+DATA\s*=\s*(?=\{)/', $html, $match, PREG_OFFSET_CAPTURE) === 1
                ? JsLiteral::valueAt($html, $match[0][1] + strlen($match[0][0]))
                : null;
            $this->dataObjects = [$hash => is_array($value) && ! array_is_list($value) ? $value : []];
        }

        return $this->dataObjects[$hash];
    }

    /**
     * Options whose first one is the answer, and reasons for the others in order
     * (w[0] is about option 2): shuffled in an order seeded by the question text, with
     * the answer index and a reason per option (empty for the answer) set to match.
     *
     * @param  array<mixed>  $item
     * @return array<mixed>
     */
    private function shuffleFirstCorrect(array $item): array
    {
        $optionKey = array_key_exists('opts', $item) ? 'opts' : (array_key_exists('o', $item) ? 'o' : 'options');
        $whyKey = array_key_exists('why', $item) ? 'why' : 'w';
        $options = array_values(is_array($item[$optionKey] ?? null) ? $item[$optionKey] : []);
        $why = array_values(is_array($item[$whyKey] ?? null) ? $item[$whyKey] : []);
        if (count($options) < 2) {
            return $item;
        }
        $reasons = count($why) === count($options) - 1 ? ['', ...$why] : array_pad($why, count($options), '');

        // A small generator seeded by the case: the same question gets the same order every time.
        $seed = (crc32($this->str($item['s'] ?? $item['stem'] ?? $item['t'] ?? '')) % 2147483646) + 1;
        $order = array_keys($options);
        for ($i = count($order) - 1; $i > 0; $i--) {
            $seed = ($seed * 16807) % 2147483647;
            $j = $seed % ($i + 1);
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        }

        $item[$optionKey] = array_map(fn (int $index) => $options[$index], $order);
        $item[$whyKey] = array_map(fn (int $index) => $reasons[$index] ?? '', $order);
        $item['ans'] = array_search(0, $order, true);

        return $item;
    }

    /**
     * The first value present under any of these keys.
     *
     * @param  array<mixed>  $item
     */
    private function pick(array $item, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $item) && $item[$key] !== null && $item[$key] !== '' && $item[$key] !== []) {
                return $item[$key];
            }
        }

        return null;
    }

    /**
     * Label and URL pairs from [label, url], {label|title|name|t, url|href|u} or a plain label.
     *
     * @return list<array{label: string, url: string|null}>
     */
    private function links(mixed $value): array
    {
        $links = [];
        foreach (is_array($value) ? $value : [] as $entry) {
            if (is_string($entry)) {
                $links[] = ['label' => $this->text($entry), 'url' => null];
            } elseif (is_array($entry)) {
                $label = $entry['label'] ?? $entry['title'] ?? $entry['name'] ?? $entry['t'] ?? $entry[0] ?? '';
                $url = $entry['url'] ?? $entry['href'] ?? $entry['u'] ?? $entry[1] ?? null;
                $links[] = ['label' => $this->text(is_scalar($label) ? (string) $label : ''), 'url' => is_string($url) && $url !== '' ? $url : null];
            }
        }

        return array_values(array_filter($links, fn (array $link): bool => $link['label'] !== ''));
    }

    /**
     * The values of every question source in the page: the arguments of each
     * Q.push(…) call (spread arrays flattened) and each const Q = [ … ] array.
     *
     * @return list<list<mixed>>
     */
    private function sources(string $html): array
    {
        preg_match_all(self::SOURCES, $html, $matches, PREG_OFFSET_CAPTURE);
        $sources = [];
        foreach ($matches[0] as [$match, $offset]) {
            $at = $offset + strlen($match);
            // .push( and Q( are calls whose arguments are the questions; const X = [ is the list itself.
            $values = str_contains($match, '.push') || trim($match) === 'Q' ? JsLiteral::argumentsAt($html, $at) : JsLiteral::valueAt($html, $at);
            if (is_array($values) && array_is_list($values) && $values !== []) {
                $sources[] = $values;
            }
        }
        // const DATA = {topics: {A: "Arrhythmias"}, qs: [ … ]}: the questions are its list.
        $list = $this->dataObject($html)['qs'] ?? $this->dataObject($html)['questions'] ?? null;
        if (is_array($list) && array_is_list($list) && $list !== []) {
            $sources[] = $list;
        }

        return $sources;
    }

    /**
     * Lists of questions kept in <script type="application/json"> blocks.
     *
     * @return list<list<mixed>>
     */
    private function jsonSources(string $html): array
    {
        // The block's end is found with strpos, not a lazy regex: a regex runs out of
        // backtracking on a block of a megabyte or more and silently finds nothing.
        preg_match_all(self::JSON_OPEN, $html, $matches, PREG_OFFSET_CAPTURE);
        $sources = [];
        foreach ($matches[0] as [$tag, $offset]) {
            $start = $offset + strlen($tag);
            $end = stripos($html, '</script>', $start);
            if ($end === false) {
                continue;
            }
            $values = json_decode(trim(substr($html, $start, $end - $start)), true);
            if (is_array($values) && array_is_list($values) && is_array($values[0] ?? null) && is_array($this->pick($values[0], 'opts', 'o', 'options'))) {
                $sources[] = $values;
            }
        }

        return $sources;
    }

    /**
     * @param  array<mixed>  $item
     * @return array{number: int, key: string, stem: string, options: array<string, string>, correct_option: string|null, explanation: string, subject: string, title: string, key_points: string, mnemonics: string, references: list<array{source: string, title: string, url?: string}>, image_links: list<array{label: string, url: string}>, youtube_links: list<array{label: string, url: string}>, source: string}
     */
    private function question(array $item, int $number, string $pageSubject): array
    {
        // st: the case, with q the question and s the specialty (Q({s: 'Cardiology', st: `…`, q: '…'})).
        if (is_string($item['st'] ?? null) && ! array_key_exists('stem', $item)) {
            $item['stem'] = $item['st'];
            if (is_string($item['s'] ?? null) && mb_strlen($this->text($item['s'])) <= 60) {
                $item['spec'] ??= $item['s'];
                unset($item['s']);
            }
        }
        // A page with t = the case (HTML) and s = its specialty ("Cardiology") swaps the
        // usual roles of t (topic) and s (case): read them the other way round.
        $caseInT = ! array_key_exists('stem', $item) && ! is_string($item['q'] ?? null)
            && is_string($item['t'] ?? null) && is_string($item['s'] ?? null)
            && mb_strlen($this->text($item['s'])) <= 60 && (str_contains($item['t'], '<p') || mb_strlen($item['t']) > 150);
        if ($caseInT) {
            $item = ['s' => $item['t'], 'spec' => $item['spec'] ?? $item['s']] + array_diff_key($item, ['t' => true, 's' => true]);
        }

        // img: {k, o, cap, note, y}: a picture the page draws itself from k and o. We cannot draw
        // it, so its written caption goes into the case (like si) and its note into the explanation
        // (like xi); y, the page's own picture search, becomes an image link.
        // {k: 'film', mod, find}: a written finding ("CXR: …") goes into the case too, and
        // {k: 'svg', mod, pre, post}: drawn pictures the page ships (ECGs, scans) are kept as
        // diagrams, pre in the case and post after the explanation. ix explains the picture.
        $figureStem = '';
        $figureNote = $this->str($item['ix'] ?? '');
        $figure = is_array($item['img'] ?? null) && ! array_is_list($item['img']) ? $item['img'] : null;
        if ($figure !== null && ! isset($item['si'])) {
            $kind = trim($this->text($this->str($figure['mod'] ?? '')));
            $caption = trim($this->str($figure['cap'] ?? $figure['find'] ?? ''));
            $note = trim($this->str($figure['note'] ?? ''));
            $drawn = trim($this->str($figure['pre'] ?? ''));
            if ($caption !== '') {
                $figureStem = '<p><i>'.($kind !== '' ? $kind : 'Image').': '.$caption.'</i></p>';
            } elseif (stripos($drawn, '<svg') !== false) {
                $figureStem = ($kind !== '' ? '<p><i>'.$kind.':</i></p>' : '').$drawn;
            }
            $post = trim($this->str($figure['post'] ?? ''));
            if ($note !== '' && $figureNote === '') {
                $figureNote = '<p><b>Image explained:</b> '.$note.'</p>';
            }
            if (stripos($post, '<svg') !== false) {
                $figureNote .= $post;
            }
            $search = trim($this->text($this->str($figure['y'] ?? '')));
            $item['img'] = $search === '' ? [] : [[$search.' (Google Images)', 'https://www.google.com/search?tbm=isch&q='.rawurlencode($search)]];
        }

        // No answer key on a page whose first option is the answer: put the options in a
        // fixed order of their own (the same on every upload), so the answer is not always A.
        if ($this->firstOptionCorrect && $this->pick($item, 'ans', 'a', 'answer') === null) {
            $item = $this->shuffleFirstCorrect($item);
        }

        $options = [];
        $rawOptions = $this->pick($item, 'opts', 'o', 'options');
        foreach (array_values(is_array($rawOptions) ? $rawOptions : []) as $index => $text) {
            if (isset(self::LETTERS[$index]) && trim($this->inline($this->str($text))) !== '') {
                $options[self::LETTERS[$index]] = $this->inline($this->str($text));
            }
        }
        $answer = filter_var($this->pick($item, 'ans', 'a', 'answer'), FILTER_VALIDATE_INT);
        $correct = $answer !== false && isset(self::LETTERS[$answer], $options[self::LETTERS[$answer]]) ? self::LETTERS[$answer] : null;

        // t names a topic of the page's T / TOPICS map, or is the topic itself ("Headache").
        $rawTopic = $this->str($item['t'] ?? '');
        $topicData = $this->context['topics'][$rawTopic] ?? [];
        $topicName = $this->str($topicData['name'] ?? $topicData['title'] ?? '');

        // The question: the case, the investigations table, then the question itself.
        // One-letter layouts keep it in q (s is then a section) or, without q, in s.
        $section = '';
        if (array_key_exists('stem', $item)) {
            $rawStem = $item['stem'];
        } elseif (is_string($item['q'] ?? null)) {
            $rawStem = $item['q'];
            $section = $this->text($this->str($item['s'] ?? ''));
        } else {
            $rawStem = is_string($item['s'] ?? null) ? $item['s'] : [];
        }
        // si: the picture of the case. A written description goes into the case, before
        // the closing question; a drawn (SVG) picture is left out, as the page itself does,
        // together with xi, the explanation of that picture.
        $picture = $this->str($item['si'] ?? '');
        $drawnPicture = stripos($picture, '<svg') !== false;
        if ($picture !== '' && ! $drawnPicture && is_string($rawStem)) {
            $rawStem = preg_match('/^(.*)(<p>\s*<b>[^<]*\?\s*<\/b>\s*<\/p>)\s*$/s', $rawStem, $parts) === 1
                ? $parts[1].$picture.$parts[2]
                : $rawStem.$picture;
        }
        if ($figureStem !== '' && is_string($rawStem)) {
            $rawStem = preg_match('/^(.*)(<p>\s*<b>[^<]*\?\s*<\/b>\s*<\/p>)\s*$/s', $rawStem, $parts) === 1
                ? $parts[1].$figureStem.$parts[2]
                : $rawStem.$figureStem;
        }
        $stem = [];
        foreach (is_array($rawStem) ? $rawStem : [$rawStem] as $paragraph) {
            $stem[] = $this->markdown($this->str($paragraph));
        }
        // Rows of [test, result] or [test, result, normal range].
        $rows = array_values(array_filter((array) ($this->pick($item, 'lab', 'labs') ?? []), fn ($row): bool => is_array($row) && count($row) >= 2));
        $withRange = array_filter($rows, fn (array $row): bool => trim($this->str($row[2] ?? '')) !== '') !== [];
        $lab = array_map(fn (array $row): string => '| '.implode(' | ', array_map(
            fn (int $column): string => $this->cell($this->str($row[$column] ?? '')),
            $withRange ? [0, 1, 2] : [0, 1],
        )).' |', $rows);
        if ($lab !== []) {
            $stem[] = ($withRange ? "| Investigation | Result | Normal range |\n| --- | --- | --- |\n" : "| Investigation | Result |\n| --- | --- |\n").implode("\n", $lab);
        }
        foreach (is_array($item['stem2'] ?? null) ? $item['stem2'] : [] as $paragraph) {
            $stem[] = $this->markdown($this->str($paragraph));
        }
        // The question itself: lead, or q when the case is in stem.
        $lead = $this->str($item['lead'] ?? '') ?: (array_key_exists('stem', $item) && is_string($item['q'] ?? null) ? $item['q'] : '');
        if (trim($lead) !== '') {
            $stem[] = '**'.$this->inline($lead).'**';
        }

        // The explanation: one field, or the page's sections (explanation, memory hook, why the others are wrong…).
        $rawExplanation = $this->str($this->pick($item, 'exp', 'expl', 'ex', 'e', 'eh', 'explanation'));
        $mnemonic = $this->str($this->pick($item, 'mn', 'm', 'mh') ?? $topicData['mn'] ?? '');
        $sections = [];
        foreach (is_array($item['sec'] ?? null) ? $item['sec'] : [] as $part) {
            $sections[] = [
                $this->text($this->str(is_array($part) ? ($part['h'] ?? '') : '')),
                $this->str(is_array($part) ? ($part['html'] ?? $part['b'] ?? '') : ''),
            ];
        }
        // Without a mnemonic of its own (a field or a "Mnemonic" / "Remember it" section), the one written
        // inside the explanation or a section (<div class="mn">, "🧠 Mnemonic: …") is moved to the mnemonic box.
        if ($mnemonic === '' && array_filter($sections, fn (array $part): bool => $this->isMnemonicHeading($part[0]) && trim($part[1]) !== '') === []) {
            $mnemonic = $this->takeMnemonic($rawExplanation);
            foreach (array_keys($sections) as $index) {
                if ($mnemonic === '') {
                    $mnemonic = $this->takeMnemonic($sections[$index][1]);
                }
            }
        }
        $explanationHtml = $rawExplanation;
        $explanation = $this->markdown($rawExplanation);
        $extra = [];
        foreach ($sections as [$heading, $body]) {
            if (trim($body) === '') {
                continue;
            }
            $explanationHtml .= $body;
            if (preg_match('/^explanation$/i', $heading) === 1 && $explanation === '') {
                $explanation = $this->markdown($body);
            } elseif ($this->isMnemonicHeading($heading) && $mnemonic === '') {
                $mnemonic = $body;
            } else {
                $extra[] = ($heading !== '' ? '**'.$heading."**\n\n" : '').$this->markdown($body);
            }
        }

        // Why each other option is wrong (a map or a list per option).
        $why = [];
        $rawWhy = $this->pick($item, 'why', 'w', 'wh');
        // A list one shorter than the options leaves out the correct answer: its
        // reasons belong, in order, to the other options (not to A, B, C… as listed).
        if (is_array($rawWhy) && array_is_list($rawWhy) && $correct !== null && count($rawWhy) === count($options) - 1) {
            $others = array_values(array_diff(array_keys(array_values($options)), [array_search($correct, self::LETTERS, true)]));
            $rawWhy = array_combine(array_slice($others, 0, count($rawWhy)), $rawWhy);
        }
        foreach (is_array($rawWhy) ? $rawWhy : [] as $index => $reason) {
            $letter = is_numeric($index) ? (self::LETTERS[(int) $index] ?? null) : null;
            $reason = $this->inline($this->str($reason));
            if ($letter !== null && isset($options[$letter]) && $letter !== $correct && $reason !== '') {
                $why[(int) $index] = '- **'.$letter.'. '.$options[$letter].'**: '.$reason;
            }
        }
        ksort($why);
        if ($why !== []) {
            $explanation = trim($explanation."\n\n**Why the other options are wrong**\n\n".implode("\n", $why));
        }

        // The summary table or diagram: tbh itself, tb naming one in const T / D, or the topic's card.
        $tableKey = is_string($item['tb'] ?? null) ? $item['tb'] : '';
        $table = $this->str($item['tbh'] ?? '') ?: ($this->context['tables'][$tableKey] ?? '') ?: $this->str($item['card'] ?? $topicData['card'] ?? '');
        // tb as data: [header cells, rows of cells].
        $tableData = $item['tb'] ?? null;
        if ($table === '' && is_array($tableData) && array_is_list($tableData) && is_array($tableData[0] ?? null) && is_array($tableData[1] ?? null)) {
            $cells = fn (array $row, string $tag): string => '<tr>'.implode('', array_map(fn ($cell): string => '<'.$tag.'>'.$this->str($cell).'</'.$tag.'>', $row)).'</tr>';
            $table = '<table>'.$cells($tableData[0], 'th').implode('', array_map(fn ($row): string => is_array($row) ? $cells($row, 'td') : '', $tableData[1])).'</table>';
        }
        // fl: the steps of a pathway, in order.
        $steps = array_values(array_filter(is_array($item['fl'] ?? null) ? $item['fl'] : [], fn ($step): bool => is_string($step) && trim($step) !== ''));
        if ($steps !== []) {
            $explanationHtml .= implode(' ', $steps);
            $extra[] = "**Pathway**\n\n".implode("\n", array_map(fn (int $index, string $step): string => ($index + 1).'. '.$this->inline($step), array_keys($steps), $steps));
        }
        if (trim($table) !== '') {
            $explanationHtml .= $table;
            $heading = stripos($table, '<table') === false && stripos($table, '<svg') !== false ? 'Diagram' : 'Summary table';
            $extra[] = '**'.$heading."**\n\n".$this->markdown($table);
        }
        // xi: "Image explained" or a diagram after the explanation (dropped with a drawn si).
        $pictureNote = $this->str($item['xi'] ?? '') ?: $figureNote;
        if (trim($pictureNote) !== '' && ! $drawnPicture) {
            $explanationHtml .= $pictureNote;
            $extra[] = $this->markdown($pictureNote);
        }
        if ($extra !== []) {
            $explanation = trim($explanation."\n\n".implode("\n\n", $extra));
        }

        $references = $this->references($item, $topicData);
        $images = $this->images($item, $explanationHtml);

        $topic = $topicName !== '' ? $this->text($topicName)
            : ($rawTopic !== '' && ! preg_match('/^[a-z0-9_-]{1,12}$/', $rawTopic) ? $this->text($rawTopic) : $this->text($this->str($item['topic'] ?? '')));
        if ($section !== '' && $topic !== '') {
            $topic = $section.': '.$topic;
        }
        $keywords = $this->text($this->str($this->pick($item, 'at', 'k') ?? ''));
        // c: a short search term ("Anterior STEMI primary PCI") or the learning point itself
        // ("Patients with tachycardia and shock should receive … DC shocks"), shown as a key point.
        $point = $this->text($this->str(is_string($item['c'] ?? null) ? $item['c'] : ''));
        $keyPoint = str_word_count($point) >= 8 ? $point : '';
        if ($keywords === '' && $keyPoint === '' && $point !== '') {
            $keywords = preg_replace('/^(?:ECG|CXR|CT|MRI|Echo)\s*:\s*/i', '', $point) ?? $point;
        }
        $ownVideos = $this->pick($item, 'yt', 'y', 'yl', 'vids') !== null || ! empty($topicData['yt']);
        $videos = $this->videos($item, $topicData, $keywords !== '' ? $keywords : ($topicName !== '' ? $this->text($topicName) : $topic));
        $source = $this->text($this->str($item['src'] ?? ''));
        // A set code of the page's DATA.sources map ({s1: "Set 1"}) is shown by its name.
        $sets = $this->dataObjects !== [] ? (reset($this->dataObjects)['sources'] ?? null) : null;
        if (is_array($sets) && is_string($sets[$source] ?? null)) {
            $source = $this->text($sets[$source]);
        }
        $original = trim($this->str($item['orig'] ?? ''));
        $subject = $this->text($this->str($item['spec'] ?? '')) ?: $pageSubject;

        // A stable key from the page, so uploading the file again updates the same MCQ:
        // its id ("s1-174"), the subject and a numbered source ("rheumatology-set-a-q25"),
        // or else the subject and a fingerprint of the question text.
        $id = $this->str($item['id'] ?? '');
        $stemText = strtolower(preg_replace('/\W+/u', '', $this->text(implode(' ', $stem))) ?? '');
        $key = Str::slug(match (true) {
            $id !== '' => $id,
            $source !== '' && preg_match('/\bQ\s*\d+/i', $source) === 1 => $subject.' '.$source,
            $stemText !== '' => Str::limit(Str::slug($subject), 24, '').' '.substr(md5($stemText), 0, 12),
            default => (string) $number,
        });

        return [
            'number' => $number,
            'key' => Str::limit($key, 40, '') ?: (string) $number,
            'stem' => trim(implode("\n\n", array_filter($stem, fn (string $part): bool => trim($part) !== ''))),
            'options' => $options,
            'correct_option' => $correct,
            'explanation' => $explanation,
            'subject' => $subject,
            // The search term (atlas matches): the page's keywords, else the first video it names, else the topic.
            'title' => $keywords !== '' ? $keywords : (! empty($topicData['yt']) && $topicName !== '' ? $this->text($topicName) : ($ownVideos ? ($videos[0]['label'] ?? $topic) : $topic)),
            'key_points' => $keyPoint === '' ? '' : '- '.$keyPoint,
            'mnemonics' => $this->markdown($mnemonic),
            'references' => $references,
            'image_links' => $images,
            'youtube_links' => array_values(array_filter($videos, fn (array $video): bool => $video['url'] !== null)),
            'source' => trim(($source !== '' ? $source.($original !== '' ? ' Q'.$original : '').($topic !== '' ? ' ('.$topic.')' : '') : $topic)),
        ];
    }

    /**
     * The references: one "A; B. BSH …" string, a list of titles or codes (a code
     * such as "NG104" or one explained by the page's REF map), or {t, u} pairs.
     *
     * @param  array<mixed>  $item
     * @param  array<string, mixed>  $topic
     * @return list<array{source: string, title: string, url?: string}>
     */
    private function references(array $item, array $topic): array
    {
        $raw = $this->pick($item, 'refs', 'reftext', 'rl', 'guide', 'references', 'r', 'ref') ?? ($topic['ref'] ?? null);
        if (is_string($raw)) {
            $raw = $this->splitReferences($this->text($raw));
        }
        $references = [];
        foreach ($this->links($raw) as $reference) {
            $title = $reference['label'];
            $url = $reference['url'];
            if (isset($this->context['refs'][$title])) {
                ['title' => $title, 'url' => $url] = $this->context['refs'][$title];
            }
            // A bare NICE code, or one in front of its title ("cg109: Transient loss of …").
            if (preg_match('/^((?:NG|CG|QS|TA|PH|NM|DG|IPG)\d+)\b(.*)$/is', $title, $code) === 1) {
                $title = 'NICE '.strtoupper($code[1]).$code[2];
            }
            $source = preg_match('/\bNICE\b/', $title) ? 'NICE' : (preg_match('/\bWHO\b/', $title) ? 'WHO' : 'Other');
            $references[] = ['source' => $source, 'title' => $title] + ($url !== null && preg_match('#^https?://#i', $url) === 1 ? ['url' => $url] : []);
        }

        return $references;
    }

    /**
     * Splits a reference line the way the quiz pages do: at "; " (not inside
     * brackets, not before a number) and at ". " followed by a body's initials
     * ("… 2017. BSG guideline …").
     *
     * @return list<string>
     */
    private function splitReferences(string $text): array
    {
        $parts = [];
        $buffer = '';
        $depth = 0;
        $length = mb_strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1);
            $rest = mb_substr($text, $i, 40);
            if ($char === '(' || $char === '[') {
                $depth++;
            } elseif (($char === ')' || $char === ']') && $depth > 0) {
                $depth--;
            }
            $split = $depth === 0 && (
                ($char === ';' && preg_match('/^;\s*\d/u', $rest) !== 1)
                || ($char === '.' && preg_match('/^\.\s+[A-Z]{2,}[\s:\/-]/u', $rest) === 1 && preg_match('/(\bal|\bed|\bch|\bvol|\bNo|\b[A-Z])$/u', $buffer) !== 1)
            );
            if ($split) {
                $parts[] = $buffer;
                $buffer = '';

                continue;
            }
            $buffer .= $char;
        }
        $parts[] = $buffer;

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => preg_match('/\pL{2}/u', $part) === 1));
    }

    /**
     * The videos: {label, url} / [label, url] / {t, u} links, search terms (y, or the
     * topic's yt), or else the searches the quiz pages build from the topic.
     *
     * @param  array<mixed>  $item
     * @param  array<string, mixed>  $topic
     * @return list<array{label: string, url: string|null}>
     */
    private function videos(array $item, array $topic, string $keywords): array
    {
        $links = $this->links($this->pick($item, 'yt', 'y', 'yl', 'vids') ?? ($topic['yt'] ?? null));
        if ($links === [] && $keywords !== '') {
            $links = array_map(fn (string $suffix): array => ['label' => $keywords.$suffix, 'url' => null], [' MRCP Part 1', ' Ninja Nerd', ' Osmosis', ' Zero to Finals']);
        }

        return array_map(fn (array $link): array => [
            'label' => $link['label'],
            'url' => $link['url'] ?? 'https://www.youtube.com/results?search_query='.rawurlencode($link['label']),
        ], $links);
    }

    /**
     * The image links: img pairs with a web address, Image Atlas searches ({t, q, s}),
     * and links in the explanation that point at picture sites.
     *
     * @param  array<mixed>  $item
     * @return list<array{label: string, url: string}>
     */
    private function images(array $item, string $explanationHtml): array
    {
        $images = [];
        foreach (is_array($item['img'] ?? null) ? $item['img'] : [] as $entry) {
            if (is_array($entry) && is_string($entry['q'] ?? null) && ! isset($entry['url']) && ! isset($entry[1])) {
                $label = $this->text($this->str($entry['t'] ?? $entry['q']));
                $kind = $this->text($this->str($entry['s'] ?? ''));
                $images[] = ['label' => $label.($kind !== '' && stripos($label, $kind) === false ? ' ('.$kind.')' : ''), 'url' => '/image-atlas?q='.rawurlencode($this->text($entry['q']))];
            }
        }
        foreach ($this->links($item['img'] ?? null) as $link) {
            if ($link['url'] !== null && preg_match('#^https?://#i', $link['url']) === 1) {
                $images[] = ['label' => $link['label'], 'url' => $link['url']];
            }
        }
        // links: the page's further reading; those on picture sites (LITFL ECGs, Radiopaedia cases) are image links.
        foreach ($this->links($item['links'] ?? null) as $link) {
            if ($link['url'] !== null && preg_match('#^https?://#i', $link['url']) === 1
                && (preg_match(self::IMAGE_SITES, $link['url']) === 1 || (preg_match('/\b(ECGs?|X-rays?|images?|pictures?|real cases)\b/i', $link['label']) === 1 && preg_match('/youtube\.com|youtu\.be/i', $link['url']) !== 1))) {
                $images[] = ['label' => $link['label'], 'url' => $link['url']];
            }
        }
        if (preg_match_all('/<a\b[^>]*href\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $explanationHtml, $anchors, PREG_SET_ORDER) > 0) {
            foreach ($anchors as [, $href, $label]) {
                $href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (preg_match('#^https?://#i', $href) === 1 && preg_match(self::IMAGE_SITES, $href) === 1) {
                    $images[] = ['label' => $this->text($label) ?: (string) parse_url($href, PHP_URL_HOST), 'url' => $href];
                }
            }
        }

        return array_values(array_column($images, null, 'url'));
    }

    /** A JSON value as text; lists and objects give an empty string. */
    /** A section heading that introduces a mnemonic ("Mnemonic", "Memory hook", "Remember it"). */
    private function isMnemonicHeading(string $heading): bool
    {
        return preg_match('/memory|mnemonic|remember/i', $heading) === 1;
    }

    /**
     * Takes the first mnemonic written into some HTML out of it: a <div class="mn…"> block, or a
     * paragraph led by a bold "Mnemonic:" (also "🧠 Mnemonic:", "Memory aid:"). Returns its HTML, or ''.
     */
    private function takeMnemonic(string &$html): string
    {
        $patterns = [
            '~<div\b[^>]*\bclass\s*=\s*["\'](?:[^"\']*\s)?mn(?:em)?(?:\s[^"\']*)?["\'][^>]*>(.*?)</div>~is',
            '~<p\b[^>]*>\s*<(strong|b)\b[^>]*>[^<]{0,12}?(?:mnemonic|memory aid|memory hook)([^<]*)</\1>\s*:?\s*(.*?)</p>~isu',
        ];
        foreach ($patterns as $index => $pattern) {
            if (preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE) === 1) {
                // "<b>🧠 Mnemonic (from your notes): “DISTANCE”</b> for …" keeps "<strong>“DISTANCE”</strong> for …".
                $named = $index === 1 ? trim(preg_replace('/^\s*(?:\([^)]*\))?\s*:?\s*/u', '', $match[2][0]) ?? '') : '';
                $found = trim($index === 0 ? $match[1][0] : ($named !== '' ? '<strong>'.$named.'</strong> ' : '').$match[3][0]);
                if (trim(strip_tags($found)) === '') {
                    continue;
                }
                $html = substr($html, 0, $match[0][1]).substr($html, $match[0][1] + strlen($match[0][0]));

                return $found;
            }
        }

        return '';
    }

    private function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** Plain text of an HTML fragment. */
    private function text(string $html): string
    {
        return $this->html->text($html);
    }

    private function inline(string $html): string
    {
        return $this->html->inline($html);
    }

    private function cell(string $html): string
    {
        return $this->html->cell($html);
    }

    private function markdown(string $html): string
    {
        return $this->html->markdown($html);
    }
}
