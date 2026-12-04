<?php

namespace App\Services;

use App\Support\EmbeddedImage;
use App\Support\HtmlToMarkdown;
use App\Support\QuestionDiagram;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

/**
 * Reads the chapters of an Extended Textbook HTML file without running it.
 * A chapter is either an element whose id starts with "chapter-"
 * (<section id="chapter-12-…">), or a heading "Chapter 12: …" (or, when the
 * page has none, each h2) with what follows it. Parts ("Part 4: Gastroenterology
 * & hepatology", or an element whose id starts with "part-") give the subject.
 * Text becomes Markdown with headings, lists and tables; SVG diagrams and
 * pictures written into the page are saved as files; scripts, navigation and
 * forms are dropped.
 */
final class TextbookHtmlParser
{
    private const HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    /** Elements skipped when looking for chapters and parts (menus, search boxes, the page's own code). */
    private const CHROME = ['script', 'style', 'noscript', 'template', 'nav', 'header', 'footer', 'button', 'form', 'aside'];

    /** @var array<int, string> part name by chapter element (spl_object_id) */
    private array $parts = [];

    /**
     * @return list<array{key: string, number: int|null, title: string, part: string, summary: string, body: string}>
     */
    public function parse(string $html): array
    {
        // Diagrams are saved before the HTML parser sees them, because it lower-cases viewBox.
        $html = preg_replace_callback('/<svg\b.*?<\/svg>/is', function (array $match): string {
            $url = QuestionDiagram::store($match[0]);

            return $url === null ? '' : '<img src="'.$url.'" alt="Diagram">';
        }, $html) ?? $html;

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//'.implode(' | //', self::CHROME)) ?: []) as $node) {
            $node->parentNode?->removeChild($node);
        }

        $markdown = new HtmlToMarkdown(fn (string $uri): ?string => ($path = EmbeddedImage::fromDataUri($uri, 'textbook-images')) !== null ? '/storage/'.$path : null, headings: true);

        // 1. Elements with a chapter id: whole containers, or headings followed by the chapter's text.
        $marked = array_values(array_filter(
            iterator_to_array($xpath->query("//*[starts-with(translate(@id, 'CHAPTER', 'chapter'), 'chapter')][not(self::a)]") ?: []),
            fn (DOMNode $node): bool => $node instanceof DOMElement && preg_match('/^chapter[-_]?\d+/i', $node->getAttribute('id')) === 1 && ! $this->insideAny($node, 'chapter'),
        ));
        $containers = array_values(array_filter($marked, fn (DOMElement $node): bool => ! $this->isHeading($node)));
        if ($containers !== []) {
            $this->findParts($xpath, $containers);

            return $this->fromContainers($containers, $markdown);
        }
        $headings = array_values(array_filter($marked, fn (DOMElement $node): bool => $this->isHeading($node)));

        // 2. Headings "Chapter 12: …"; 3. otherwise every h2 (or h1) of the page.
        if ($headings === []) {
            $all = array_values(array_filter(iterator_to_array($xpath->query('//h1 | //h2 | //h3') ?: []), fn (DOMNode $node): bool => $node instanceof DOMElement));
            $headings = array_values(array_filter($all, fn (DOMElement $node): bool => preg_match('/^\s*chapter\s+\d+\b/i', $node->textContent) === 1));
            if ($headings === []) {
                foreach (['h2', 'h1'] as $tag) {
                    $level = array_values(array_filter($all, fn (DOMElement $node): bool => strtolower($node->tagName) === $tag && ! $this->isPart($node)));
                    if (count($level) >= 2) {
                        $headings = $level;
                        break;
                    }
                }
            }
        }
        $this->findParts($xpath, $headings);

        return $this->fromHeadings($headings, $markdown);
    }

    /**
     * @param  list<DOMElement>  $containers
     * @return list<array{key: string, number: int|null, title: string, part: string, summary: string, body: string}>
     */
    private function fromContainers(array $containers, HtmlToMarkdown $markdown): array
    {
        $chapters = [];
        foreach ($containers as $container) {
            $heading = $this->firstHeading($container);
            $title = $heading !== null ? $this->text($heading->textContent) : '';
            $heading?->parentNode?->removeChild($heading);
            $chapters[] = $this->chapter($container->getAttribute('id'), $title, $this->parts[spl_object_id($container)] ?? '', $this->html([$container]), $markdown);
        }

        return array_values(array_filter($chapters));
    }

    /**
     * @param  list<DOMElement>  $headings
     * @return list<array{key: string, number: int|null, title: string, part: string, summary: string, body: string}>
     */
    private function fromHeadings(array $headings, HtmlToMarkdown $markdown): array
    {
        $boundaries = [];
        foreach ($headings as $heading) {
            $boundaries[spl_object_id($heading)] = true;
        }
        $chapters = [];
        foreach ($headings as $heading) {
            // The chapter is what follows its heading, up to the next chapter or part.
            $nodes = [];
            for ($node = $heading->nextSibling; $node !== null; $node = $node->nextSibling) {
                if ($node instanceof DOMElement && (isset($boundaries[spl_object_id($node)]) || $this->isPart($node) || $this->containsAny($node, $boundaries))) {
                    break;
                }
                $nodes[] = $node;
            }
            $chapters[] = $this->chapter($heading->getAttribute('id'), $this->text($heading->textContent), $this->parts[spl_object_id($heading)] ?? '', $this->html($nodes), $markdown);
        }

        return array_values(array_filter($chapters));
    }

    /**
     * @return array{key: string, number: int|null, title: string, part: string, summary: string, body: string}|null
     */
    private function chapter(string $id, string $title, string $part, string $html, HtmlToMarkdown $markdown): ?array
    {
        $body = $markdown->markdown($html);
        if ($title === '' || $body === '') {
            return null;
        }
        $number = preg_match('/^\s*chapter\s+(\d+)/i', $title, $match) === 1 || preg_match('/^chapter-(\d+)/i', $id, $match) === 1 ? (int) $match[1] : null;
        $summary = '';
        if (preg_match('/<p\b[^>]*>(.*?)<\/p>/is', $html, $paragraph) === 1) {
            $summary = Str::limit($this->text(strip_tags($paragraph[1])), 300);
        }

        return [
            'key' => Str::limit(Str::slug($id !== '' ? $id : $title), 190, '') ?: 'chapter-'.substr(sha1($title), 0, 12),
            'number' => $number,
            'title' => Str::limit($title, 250, ''),
            'part' => $part,
            'summary' => $summary,
            'body' => $body,
        ];
    }

    /**
     * Finds the part of each chapter: the part element around it, or the last part heading before it.
     *
     * @param  list<DOMElement>  $chapters
     */
    private function findParts(DOMXPath $xpath, array $chapters): void
    {
        $wanted = [];
        foreach ($chapters as $chapter) {
            $wanted[spl_object_id($chapter)] = true;
        }
        $current = '';
        foreach ($xpath->query('//*') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if ($this->isPart($node)) {
                $heading = $this->isHeading($node) ? $node : $this->firstHeading($node);
                $current = $heading !== null ? $this->partName($heading->textContent) : $current;
            }
            if (isset($wanted[spl_object_id($node)])) {
                $this->parts[spl_object_id($node)] = $current;
            }
        }
    }

    /** "Part 4: Gastroenterology & hepatology" → "Gastroenterology & hepatology". */
    private function partName(string $text): string
    {
        return trim(preg_replace('/^\s*part\s+[\dIVXLC]+\s*[:.\-–—]?\s*/iu', '', $this->text($text)) ?? '');
    }

    private function isPart(DOMElement $node): bool
    {
        if (preg_match('/^part[-_]/i', $node->getAttribute('id')) === 1) {
            return true;
        }

        return $this->isHeading($node) && preg_match('/^\s*part\s+[\dIVXLC]+\b/iu', $node->textContent) === 1;
    }

    private function isHeading(DOMNode $node): bool
    {
        return $node instanceof DOMElement && in_array(strtolower($node->tagName), self::HEADINGS, true);
    }

    private function firstHeading(DOMElement $node): ?DOMElement
    {
        foreach (self::HEADINGS as $tag) {
            $found = $node->getElementsByTagName($tag)->item(0);
            if ($found instanceof DOMElement) {
                return $found;
            }
        }

        return null;
    }

    /** Whether an ancestor's id starts with the prefix (a chapter inside a chapter is part of it). */
    private function insideAny(DOMElement $node, string $prefix): bool
    {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if (str_starts_with(strtolower($parent->getAttribute('id')), $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<int, true>  $boundaries */
    private function containsAny(DOMElement $node, array $boundaries): bool
    {
        foreach (self::HEADINGS as $tag) {
            foreach ($node->getElementsByTagName($tag) as $heading) {
                if (isset($boundaries[spl_object_id($heading)]) || $this->isPart($heading)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param  list<DOMNode>  $nodes */
    private function html(array $nodes): string
    {
        $html = '';
        foreach ($nodes as $node) {
            $html .= $node->ownerDocument?->saveHTML($node) ?: '';
        }

        return $html;
    }

    private function text(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }
}
