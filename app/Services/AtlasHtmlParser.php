<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Generator;
use Illuminate\Support\Str;

/**
 * Reads the pictures of an Image Atlas HTML file without running it. The
 * pictures may be data in the page's script (const IMAGES = [ {title, src, …} ]
 * or a <script type="application/json"> block), or <figure> elements with an
 * <img> and a caption, or bare <img> tags. A picture's address may be written
 * into the page (data:image/…) or be a web address. Titles, diagnoses,
 * subjects, modality, descriptions, credits, source links and licences are
 * read from the usual names; the subject can also come from the heading above.
 * The page is scanned in pieces, so a file of hundreds of pictures does not
 * need one large HTML tree.
 */
final class AtlasHtmlParser
{
    private const SRC_KEYS = ['src', 'img', 'image', 'url', 'u', 'file', 'data', 'b64', 'base64', 'path', 'href', 'i'];

    private const TITLE_KEYS = ['title', 't', 'name', 'n', 'label', 'caption', 'cap', 'alt'];

    private const DIAGNOSIS_KEYS = ['diagnosis', 'dx', 'd', 'condition', 'disease'];

    private const SUBJECT_KEYS = ['subject', 'specialty', 'speciality', 'sp', 'spec', 'sub', 'category', 'cat', 'chapter', 'section', 'system', 'sys', 'part'];

    private const MODALITY_KEYS = ['modality', 'mod', 'm', 'type', 'kind', 's'];

    private const DESCRIPTION_KEYS = ['description', 'desc', 'text', 'e', 'explanation', 'notes', 'note', 'findings', 'info'];

    private const CREDIT_KEYS = ['credit', 'attribution', 'author', 'by', 'cr'];

    private const SOURCE_KEYS = ['source', 'source_url', 'sourceurl', 'page', 'link', 'ref', 'origin'];

    private const LICENSE_KEYS = ['license', 'licence', 'lic', 'l'];

    /**
     * @return list<array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}>
     */
    public function parse(string $html): array
    {
        return iterator_to_array($this->items($html), false);
    }

    /**
     * The pictures one by one: a picture in the markup is read only when it is
     * asked for, so a large file never holds every picture twice in memory.
     *
     * @return Generator<int, array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}>
     */
    public function items(string $html): Generator
    {
        $data = $this->fromData($html);
        if ($data !== []) {
            yield from $data;

            return;
        }
        yield from $this->fromMarkup($html);
    }

    /** Whether the file holds at least one picture this parser can read. */
    public function looksLikeAtlas(string $html): bool
    {
        return preg_match('/<html|<!doctype|<script|<img/i', substr($html, 0, 20000)) === 1
            && preg_match('/data:image\/|<img\b|https?:\/\/[^"\'\s]+\.(?:jpe?g|png|gif|webp)/i', $html) === 1;
    }

    /**
     * Pictures kept as data in the page's script.
     *
     * @return list<array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}>
     */
    private function fromData(string $html): array
    {
        $lists = [];
        preg_match_all('/<script\b[^>]*type\s*=\s*["\']application\/json["\'][^>]*>/i', $html, $blocks, PREG_OFFSET_CAPTURE);
        foreach ($blocks[0] as [$tag, $offset]) {
            $start = $offset + strlen($tag);
            $end = stripos($html, '</script>', $start);
            $value = json_decode(trim(substr($html, $start, $end === false ? null : $end - $start)), true);
            $lists[] = is_array($value) ? $value : [];
        }
        preg_match_all('/\b(?:const|let|var)\s+[A-Za-z_$][\w$]*\s*=\s*(?=[\[{])/', $html, $declarations, PREG_OFFSET_CAPTURE);
        foreach ($declarations[0] as [$match, $offset]) {
            $at = $offset + strlen($match);
            // Only data that looks like pictures is read, so the page's settings and helpers are skipped quickly.
            if (preg_match('/data:image\/|\.(?:jpe?g|png|gif|webp)\b/i', substr($html, $at, 4000)) !== 1) {
                continue;
            }
            try {
                $value = JsLiteral::valueAt($html, $at);
            } catch (\Throwable) {
                continue;
            }
            $lists[] = is_array($value) ? $value : [];
        }

        $best = [];
        foreach ($lists as $list) {
            $items = [];
            $this->collect($list, '', $items);
            if (count($items) > count($best)) {
                $best = $items;
            }
        }

        return $best;
    }

    /**
     * Walks lists and maps: a map with a picture address is one item; a map of
     * lists (subject => pictures) gives the subject to its pictures.
     *
     * @param  array<mixed>  $value
     * @param  list<array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}>  $items
     */
    private function collect(array $value, string $subject, array &$items): void
    {
        if (! array_is_list($value) && ($item = $this->item($value, $subject)) !== null) {
            $items[] = $item;

            return;
        }
        foreach ($value as $key => $child) {
            if (is_array($child)) {
                $this->collect($child, is_string($key) && ! array_is_list($value) && array_is_list($child) ? $this->text($key) : $subject, $items);
            }
        }
    }

    /**
     * @param  array<mixed>  $data
     * @return array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}|null
     */
    private function item(array $data, string $subject): ?array
    {
        $data = array_change_key_case($data);
        $src = '';
        foreach (self::SRC_KEYS as $key) {
            $value = $data[$key] ?? null;
            if (is_string($value) && $this->isPicture($value)) {
                $src = trim($value);
                break;
            }
        }
        if ($src === '') {
            return null;
        }
        $title = $this->first($data, self::TITLE_KEYS);
        $diagnosis = $this->first($data, self::DIAGNOSIS_KEYS);

        return [
            'title' => $title !== '' ? $title : ($diagnosis !== '' ? $diagnosis : $this->fileTitle($src)),
            'diagnosis' => $diagnosis,
            'subject' => $this->first($data, self::SUBJECT_KEYS) ?: $subject,
            'modality' => $this->first($data, self::MODALITY_KEYS),
            'description' => $this->first($data, self::DESCRIPTION_KEYS),
            'src' => $src,
            'credit' => $this->first($data, self::CREDIT_KEYS),
            'source' => $this->first($data, self::SOURCE_KEYS),
            'license' => $this->first($data, self::LICENSE_KEYS),
        ];
    }

    /**
     * Pictures in the page's markup: <figure> elements, or bare <img> tags.
     *
     * @return Generator<int, array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}>
     */
    private function fromMarkup(string $html): Generator
    {
        // Headings give the subject of the pictures under them.
        preg_match_all('/<h[1-3]\b[^>]*>(.*?)<\/h[1-3]>/is', $html, $headings, PREG_OFFSET_CAPTURE);
        $subjects = [];
        foreach ($headings[1] as [$text, $offset]) {
            $subjects[] = [$offset, $this->text(strip_tags($text))];
        }
        $subjectAt = function (int $offset) use ($subjects): string {
            $found = '';
            foreach ($subjects as [$at, $text]) {
                if ($at > $offset) {
                    break;
                }
                $found = $text;
            }

            return $found;
        };

        $pattern = preg_match('/<figure\b/i', $html) === 1 ? '/<figure\b.*?<\/figure>/is' : '/<img\b[^>]*>/i';
        $offset = 0;
        // One piece at a time, so a large file never becomes one HTML tree.
        while (preg_match($pattern, $html, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            [$block, $at] = $match[0];
            $offset = $at + strlen($block);
            $item = $this->figure($block, $subjectAt($at));
            if ($item !== null) {
                yield $item;
            }
        }
    }

    /** @return array{title: string, diagnosis: string, subject: string, modality: string, description: string, src: string, credit: string, source: string, license: string}|null */
    private function figure(string $block, string $subject): ?array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div>'.$block.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $image = $document->getElementsByTagName('img')->item(0);
        if (! $image instanceof DOMElement) {
            return null;
        }
        $data = [];
        foreach ([$document->getElementsByTagName('figure')->item(0), $image] as $element) {
            if ($element instanceof DOMElement) {
                foreach ($element->attributes ?? [] as $attribute) {
                    if (str_starts_with($attribute->nodeName, 'data-')) {
                        $data[substr($attribute->nodeName, 5)] ??= (string) $attribute->nodeValue;
                    }
                }
            }
        }
        $src = trim($image->getAttribute('src')) ?: trim($image->getAttribute('data-src'));
        $caption = $document->getElementsByTagName('figcaption')->item(0);
        $xpath = new DOMXPath($document);
        $links = $xpath->query('//a[starts-with(@href, "http")]');
        $link = $links === false ? null : $links->item(0);
        // A source link in the caption is kept as the source, not as words of the description.
        if ($link instanceof DOMElement && $caption instanceof DOMElement) {
            for ($parent = $link->parentNode; $parent !== null; $parent = $parent->parentNode) {
                if ($parent->isSameNode($caption)) {
                    $link->parentNode?->removeChild($link);
                    break;
                }
            }
        }
        $captionText = $caption !== null ? $this->text($caption->textContent) : '';

        // The bold words of the caption are the title (else the picture's alt text); the rest describes it.
        $strong = $caption?->getElementsByTagName('b')->item(0) ?? $caption?->getElementsByTagName('strong')->item(0);
        $lead = $strong !== null ? $this->text($strong->textContent) : '';
        $title = $this->first($data, self::TITLE_KEYS) ?: $lead ?: $this->text($image->getAttribute('alt')) ?: $this->text($image->getAttribute('title')) ?: Str::limit($captionText, 200, '');
        $description = $this->first($data, self::DESCRIPTION_KEYS);
        if ($description === '' && $captionText !== '') {
            $rest = $lead !== '' && str_starts_with($captionText, $lead) ? substr($captionText, strlen($lead)) : ($captionText !== $title ? $captionText : '');
            $description = trim($rest, " \t.:–—-");
        }

        return $this->item([
            ...$data,
            'src' => $src,
            'title' => $title,
            'description' => $description,
            'source' => $this->first($data, self::SOURCE_KEYS) ?: ($link instanceof DOMElement ? $link->getAttribute('href') : ''),
        ], $this->first($data, self::SUBJECT_KEYS) ?: $subject);
    }

    private function isPicture(string $value): bool
    {
        $value = trim($value);

        return str_starts_with(strtolower(substr($value, 0, 11)), 'data:image/')
            || preg_match('#^https?://\S+$#i', $value) === 1;
    }

    /**
     * The first text value among the keys.
     *
     * @param  array<mixed>  $data
     * @param  list<string>  $keys
     */
    private function first(array $data, array $keys): string
    {
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (is_scalar($value) && ! is_bool($value) && ($text = $this->text((string) $value)) !== '' && ! str_starts_with(strtolower($text), 'data:')) {
                return $text;
            }
        }

        return '';
    }

    /** "acute_mesenteric-ischaemia.jpg" → "Acute mesenteric ischaemia". */
    private function fileTitle(string $src): string
    {
        if (str_starts_with(strtolower($src), 'data:')) {
            return '';
        }
        $name = pathinfo((string) parse_url($src, PHP_URL_PATH), PATHINFO_FILENAME);

        return Str::of(rawurldecode($name))->replace(['_', '-'], ' ')->squish()->ucfirst()->toString();
    }

    private function text(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
