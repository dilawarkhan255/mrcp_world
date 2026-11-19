<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Str;

/**
 * Reads the MCQs of an interactive HTML quiz page: the questions are a JSON
 * array inside the page's script, pushed with Q.push(...[ … ]) or declared
 * as const Q = [ … ]. No script is run; the JSON is only read. Two layouts:
 *
 * - long keys: id, src, orig, spec, stem (list), lab, lead, opts, ans
 *   (0-based), exp, mn, why ({index: text}), refs, yt (search terms);
 * - short keys: src ("Set A · Q25"), t (a topic in the page's const T =
 *   { key: { name, body } }), stem (HTML, the question in <p class="lead">),
 *   o, a, ex, w (a reason per option), mn, guide (references), yt and img
 *   ([label, url] pairs). The subject is the page title's last part
 *   ("MRCP 2 Pastpapers · Rheumatology" gives Rheumatology).
 *
 * The HTML parts are turned into the Markdown that MCQ fields use.
 */
class HtmlQuizParser
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E', 'F'];

    /** Whether the file looks like such a quiz page. */
    public function looksLikeQuiz(string $html): bool
    {
        return preg_match('/<html|<!doctype|<script/i', substr($html, 0, 5000)) === 1
            && preg_match('/Q\.push\(\s*\.\.\.\s*\[|(?:const|let|var)\s+Q\s*=\s*\[/', $html) === 1;
    }

    /**
     * @return list<array{number: int, key: string, stem: string, options: array<string, string>, correct_option: string|null, explanation: string, subject: string, title: string, key_points: string, mnemonics: string, references: list<array{source: string, title: string}>, image_links: list<array{label: string, url: string}>, source: string}>
     */
    public function parse(string $html): array
    {
        $items = [];
        foreach ($this->arrays($html) as $json) {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (is_array($item)) {
                        $items[] = $item;
                    }
                }
            }
        }

        $subject = $this->pageSubject($html);
        $topics = $this->topics($html);
        $questions = [];
        $keys = [];
        foreach ($items as $index => $item) {
            $question = $this->question($item, $index + 1, $subject, $topics);
            // Two items with the same key would overwrite each other: keep the later one apart.
            if (isset($keys[$question['key']])) {
                $question['key'] = Str::limit($question['key'], 34, '').'-'.($index + 1);
            }
            $keys[$question['key']] = true;
            $questions[] = $question;
        }

        return $questions;
    }

    /** The subject named by the page title: "MRCP 2 Pastpapers · Rheumatology" or "MRCP Part 1 – Rheumatology (22 MCQs)". */
    private function pageSubject(string $html): string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $match) !== 1) {
            return '';
        }
        $title = $this->text($match[1]);
        $parts = preg_split('/\s+[·–—|-]\s+/u', $title) ?: [];
        if (count($parts) < 2) {
            return '';
        }

        return trim(preg_replace('/\s*\(\d+\s*(MCQs?|questions?)\)\s*$/i', '', (string) end($parts)) ?? '');
    }

    /**
     * Topic names from the page's const T = { key: { name, … } }.
     *
     * @return array<string, string>
     */
    private function topics(string $html): array
    {
        if (preg_match('/(?:const|let|var)\s+T\s*=\s*(?=\{)/', $html, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return [];
        }
        $json = $this->balanced($html, $match[0][1] + strlen($match[0][0]));
        $decoded = $json === null ? null : json_decode($json, true);
        $names = [];
        foreach (is_array($decoded) ? $decoded : [] as $key => $topic) {
            if (is_array($topic) && is_string($topic['name'] ?? null)) {
                $names[(string) $key] = $this->text($topic['name']);
            }
        }

        return $names;
    }

    /**
     * The first value present under any of these keys.
     *
     * @param  array<mixed>  $item
     */
    private function pick(array $item, string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $item)) {
                return $item[$key];
            }
        }

        return null;
    }

    /**
     * Label and URL pairs from [label, url], {label|title|name, url} or a plain label.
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
                $label = $entry['label'] ?? $entry['title'] ?? $entry['name'] ?? $entry[0] ?? '';
                $url = $entry['url'] ?? $entry['href'] ?? $entry[1] ?? null;
                $links[] = ['label' => $this->text(is_scalar($label) ? (string) $label : ''), 'url' => is_string($url) ? $url : null];
            }
        }

        return array_values(array_filter($links, fn (array $link): bool => $link['label'] !== ''));
    }

    /**
     * The JSON arrays in the page: after each "Q.push(...", or "const Q =".
     *
     * @return list<string>
     */
    private function arrays(string $html): array
    {
        preg_match_all('/Q\.push\(\s*\.\.\.\s*(?=\[)|(?:const|let|var)\s+Q\s*=\s*(?=\[)/', $html, $matches, PREG_OFFSET_CAPTURE);
        $arrays = [];
        foreach ($matches[0] as [$match, $offset]) {
            $json = $this->balanced($html, $offset + strlen($match));
            if ($json !== null && $json !== '[]') {
                $arrays[] = $json;
            }
        }

        return $arrays;
    }

    /** The text from the "[" at $start to its matching "]", skipping brackets inside strings. */
    private function balanced(string $text, int $start): ?string
    {
        $depth = 0;
        $quote = null;
        $length = strlen($text);
        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];
            if ($quote !== null) {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }
            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ']' || $char === '}') {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $item
     * @param  array<string, string>  $topics
     * @return array{number: int, key: string, stem: string, options: array<string, string>, correct_option: string|null, explanation: string, subject: string, title: string, key_points: string, mnemonics: string, references: list<array{source: string, title: string}>, image_links: list<array{label: string, url: string}>, source: string}
     */
    private function question(array $item, int $number, string $pageSubject, array $topics): array
    {
        $options = [];
        $rawOptions = $this->pick($item, 'opts', 'o', 'options');
        foreach (array_values(is_array($rawOptions) ? $rawOptions : []) as $index => $text) {
            if (isset(self::LETTERS[$index]) && trim($this->inline($this->str($text))) !== '') {
                $options[self::LETTERS[$index]] = $this->inline($this->str($text));
            }
        }
        $answer = filter_var($this->pick($item, 'ans', 'a', 'answer'), FILTER_VALIDATE_INT);
        $correct = $answer !== false && isset(self::LETTERS[$answer], $options[self::LETTERS[$answer]]) ? self::LETTERS[$answer] : null;

        // The question: the case, the investigations table, then the question itself.
        $stem = [];
        $rawStem = $item['stem'] ?? [];
        foreach (is_array($rawStem) ? $rawStem : [$rawStem] as $paragraph) {
            $stem[] = $this->markdown($this->str($paragraph));
        }
        $lab = [];
        foreach (is_array($item['lab'] ?? null) ? $item['lab'] : [] as $row) {
            if (is_array($row) && count($row) >= 2) {
                $lab[] = '| '.$this->cell($this->str($row[0] ?? '')).' | '.$this->cell($this->str($row[1] ?? '')).' |';
            }
        }
        if ($lab !== []) {
            $stem[] = "| Investigation | Result |\n| --- | --- |\n".implode("\n", $lab);
        }
        foreach (is_array($item['stem2'] ?? null) ? $item['stem2'] : [] as $paragraph) {
            $stem[] = $this->markdown($this->str($paragraph));
        }
        if (trim($this->str($item['lead'] ?? '')) !== '') {
            $stem[] = '**'.$this->inline($this->str($item['lead'])).'**';
        }

        // The explanation, then why each other option is wrong (a map or a list per option).
        $explanation = $this->markdown($this->str($this->pick($item, 'exp', 'ex', 'explanation')));
        $why = [];
        $rawWhy = $this->pick($item, 'why', 'w');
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

        $references = [];
        foreach ($this->links($this->pick($item, 'refs', 'guide', 'references')) as $reference) {
            $title = $reference['label'];
            $source = preg_match('/\bNICE\b/', $title) ? 'NICE' : (preg_match('/\bWHO\b/', $title) ? 'WHO' : 'Other');
            $references[] = ['source' => $source, 'title' => $title];
        }
        $images = [];
        foreach ($this->links($item['img'] ?? null) as $link) {
            if ($link['url'] !== null && preg_match('#^https?://#i', $link['url']) === 1) {
                $images[] = ['label' => $link['label'], 'url' => $link['url']];
            }
        }
        $topic = $topics[$this->str($item['t'] ?? '')] ?? '';
        $search = array_column($this->links($item['yt'] ?? null), 'label');
        $source = $this->text($this->str($item['src'] ?? ''));
        $original = trim($this->str($item['orig'] ?? ''));
        $subject = $this->text($this->str($item['spec'] ?? '')) ?: $pageSubject;

        // A stable key from the page, so uploading the file again updates the same MCQ:
        // its id ("s1-174"), or the subject and source ("rheumatology-set-a-q25").
        $id = $this->str($item['id'] ?? '');
        $key = Str::slug($id !== '' ? $id : ($source !== '' ? $subject.' '.$source : (string) $number));

        return [
            'number' => $number,
            'key' => Str::limit($key, 40, '') ?: (string) $number,
            'stem' => trim(implode("\n\n", array_filter($stem, fn (string $part): bool => trim($part) !== ''))),
            'options' => $options,
            'correct_option' => $correct,
            'explanation' => $explanation,
            'subject' => $subject,
            'title' => $search[0] ?? $topic,
            'key_points' => '',
            'mnemonics' => $this->markdown($this->str($item['mn'] ?? '')),
            'references' => $references,
            'image_links' => $images,
            'source' => trim($source.($original !== '' ? ' Q'.$original : '').($topic !== '' ? ' ('.$topic.')' : '')),
        ];
    }

    /** A JSON value as text; lists and objects give an empty string. */
    private function str(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /** Plain text of an HTML fragment. */
    private function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    /** One line of Markdown (bold, italic, sub/superscript kept as text). */
    private function inline(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->markdown($html)) ?? '');
    }

    private function cell(string $html): string
    {
        return str_replace('|', '\|', $this->inline($html));
    }

    /** An HTML fragment as Markdown: paragraphs, bold, italic, lists and tables. */
    private function markdown(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $document->getElementById('root');
        if ($root === null) {
            return $this->text($html);
        }
        $markdown = $this->blocks($root);

        return trim(preg_replace("/\n{3,}/", "\n\n", $markdown) ?? '');
    }

    private function blocks(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                $out .= $this->inlineNode($child);

                continue;
            }
            $tag = strtolower($child->tagName);
            $out .= match ($tag) {
                // The question itself (<p class="lead">) is shown in bold.
                'p' => "\n\n".(preg_match('/\blead\b/', $child->getAttribute('class')) === 1 && trim($this->inlineChildren($child)) !== ''
                    ? $this->wrap(trim($this->inlineChildren($child)), '**')
                    : trim($this->inlineChildren($child)))."\n\n",
                'div', 'section', 'article' => "\n\n".$this->blocks($child)."\n\n",
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => "\n\n**".trim($this->inlineChildren($child))."**\n\n",
                'ul', 'ol' => "\n\n".$this->listItems($child, $tag === 'ol')."\n\n",
                'table' => "\n\n".$this->table($child)."\n\n",
                default => $this->inlineNode($child),
            };
        }

        return $out;
    }

    private function inlineChildren(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= $this->inlineNode($child);
        }

        return $out;
    }

    private function inlineNode(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return $this->escape(preg_replace('/\s+/u', ' ', $node->wholeText) ?? '');
        }
        if (! $node instanceof DOMElement) {
            return '';
        }
        $inner = $this->inlineChildren($node);

        return match (strtolower($node->tagName)) {
            'b', 'strong' => trim($inner) === '' ? $inner : $this->wrap($inner, '**'),
            'i', 'em' => trim($inner) === '' ? $inner : $this->wrap($inner, '*'),
            'br' => "\n",
            'sub', 'sup', 'a' => $inner,
            'p', 'div', 'ul', 'ol', 'table' => ' '.trim(preg_replace('/\s+/u', ' ', $this->blocks($node)) ?? '').' ',
            default => $inner,
        };
    }

    /** Wraps text in ** or *, keeping the spaces around it outside the markers. */
    private function wrap(string $text, string $marker): string
    {
        preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $parts);

        return ($parts[1] ?? '').$marker.($parts[2] ?? $text).$marker.($parts[3] ?? '');
    }

    private function listItems(DOMElement $list, bool $ordered): string
    {
        $lines = [];
        $number = 1;
        foreach ($list->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'li') {
                $lines[] = ($ordered ? ($number++).'. ' : '- ').trim(preg_replace('/\s+/u', ' ', $this->inlineChildren($child)) ?? '');
            }
        }

        return implode("\n", $lines);
    }

    private function table(DOMElement $table): string
    {
        $rows = [];
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $cells[] = str_replace('|', '\|', trim(preg_replace('/\s+/u', ' ', $this->inlineChildren($cell)) ?? ''));
                }
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }
        if ($rows === []) {
            return '';
        }
        $width = max(array_map('count', $rows));
        $lines = [];
        foreach ($rows as $index => $cells) {
            $cells = array_pad($cells, $width, '');
            $lines[] = '| '.implode(' | ', array_map(fn (string $c): string => $c === '' ? ' ' : $c, $cells)).' |';
            if ($index === 0) {
                $lines[] = '|'.str_repeat(' --- |', $width);
            }
        }

        return implode("\n", $lines);
    }

    /** Escapes the characters that would start Markdown formatting by accident. */
    private function escape(string $text): string
    {
        return preg_replace('/([*_`\\\\])/', '\\\\$1', $text) ?? $text;
    }
}
