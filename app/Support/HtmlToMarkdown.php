<?php

namespace App\Support;

use Closure;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * HTML of an uploaded page as the Markdown that QuestionContent renders:
 * paragraphs, bold and italic, lists, tables, flow charts (Step → Step),
 * headings (bold lines), SVG diagrams (saved by QuestionDiagram) and pictures
 * with a web address. Pictures embedded in the page (data: addresses) are kept
 * only when a store is given, which saves one and returns its site path.
 * Scripts, styles and anything else that could run are dropped.
 */
final class HtmlToMarkdown
{
    /**
     * @param  (Closure(string): ?string)|null  $images  saves a data: picture, returns its site path
     * @param  bool  $headings  real Markdown headings (## …) instead of bold lines, for long texts such as chapters
     */
    public function __construct(private readonly ?Closure $images = null, private readonly bool $headings = false) {}

    /** Plain text of an HTML fragment. */
    public function text(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    /** One line of Markdown (bold, italic, sub/superscript kept as text). */
    public function inline(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->markdown($html)) ?? '');
    }

    public function cell(string $html): string
    {
        return str_replace('|', '\|', $this->inline($html));
    }

    /** An HTML fragment as Markdown: paragraphs, bold, italic, lists, tables, flow charts and diagrams. */
    public function markdown(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        // SVG diagrams are saved as images before the HTML parser (which lower-cases viewBox) sees them.
        $diagrams = [];
        $html = preg_replace_callback('/<svg\b.*?<\/svg>/is', function (array $match) use (&$diagrams): string {
            $url = QuestionDiagram::store($match[0]);
            if ($url === null) {
                return '';
            }
            $diagrams[] = $url;

            return '<p>MWDIAGRAM'.(count($diagrams) - 1).'MW</p>';
        }, $html) ?? $html;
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
        $markdown = preg_replace_callback('/MWDIAGRAM(\d+)MW/', fn (array $match): string => '![Diagram]('.($diagrams[(int) $match[1]] ?? '').')', $markdown) ?? $markdown;

        // Lines holding only spaces (template indentation) count as blank; at most one blank line in a row.
        $markdown = preg_replace("/[ \t]+\n/", "\n", $markdown) ?? $markdown;

        return trim(preg_replace("/\n{3,}/", "\n\n", $markdown) ?? '');
    }

    private function blocks(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['script', 'style', 'noscript', 'template', 'button', 'input', 'select', 'textarea', 'nav'], true)) {
                continue;
            }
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
                // A flow chart (boxes joined by arrows) reads as one line: Step → Step → Step.
                'div' => match (true) {
                    preg_match('/\bflow\b/', $child->getAttribute('class')) === 1 => "\n\n".$this->flow($child)."\n\n",
                    ($bar = $this->barRow($child)) !== null => "\n\n".$bar."\n\n",
                    default => "\n\n".$this->blocks($child)."\n\n",
                },
                'section', 'article', 'figure' => "\n\n".$this->blocks($child)."\n\n",
                'figcaption' => "\n\n".$this->wrap(trim($this->inlineChildren($child)), '*')."\n\n",
                'img' => "\n\n".$this->image($child)."\n\n",
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => "\n\n".$this->heading($child)."\n\n",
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

    /**
     * A row of a bar chart drawn with HTML (a label, an empty bar whose width
     * is the value, then the value): "ANA: 97%", not "ANA97%". Null for any
     * other block.
     */
    private function barRow(DOMElement $row): ?string
    {
        $bar = false;
        foreach ($row->getElementsByTagName('*') as $element) {
            if (trim($element->textContent) === ''
                && preg_match('/(^|;)\s*width\s*:\s*[\d.]+%/i', $element->getAttribute('style')) === 1) {
                $bar = true;
                break;
            }
        }
        if (! $bar) {
            return null;
        }
        $parts = [];
        foreach ($row->childNodes as $child) {
            $text = trim(preg_replace('/\s+/u', ' ', $this->inlineNode($child)) ?? '');
            if ($text !== '') {
                $parts[] = $text;
            }
        }
        if (count($parts) < 2) {
            return null;
        }

        return array_shift($parts).': '.implode(' ', $parts);
    }

    /** The boxes of a flow chart, in order, joined by arrows. */
    private function flow(DOMElement $flow): string
    {
        $steps = [];
        foreach ($flow->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) !== 'span' && trim($child->textContent) !== '') {
                $steps[] = trim(preg_replace('/\s+/u', ' ', $this->inlineChildren($child)) ?? '');
            }
        }

        return $steps === [] ? trim($this->blocks($flow)) : implode(' → ', $steps);
    }

    /** A picture with a web address (or saved from the page), as Markdown. */
    private function image(DOMElement $image): string
    {
        $src = trim($image->getAttribute('src'));
        $alt = str_replace(['[', ']'], '', trim(preg_replace('/\s+/u', ' ', $image->getAttribute('alt')) ?? '') ?: 'Image');
        // A web address, or a picture this site saved (diagrams, embedded pictures).
        if (preg_match('#^(https?://|/storage/[\w./-]+$)#i', $src) === 1) {
            return '!['.$alt.']('.$src.')';
        }
        // A picture inside the page (data: address) is saved as a file when the caller allows it.
        $url = $this->images !== null && str_starts_with(strtolower($src), 'data:image/') ? ($this->images)($src) : null;

        return $url !== null ? '!['.$alt.']('.$url.')' : '';
    }

    private function heading(DOMElement $heading): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $this->inlineChildren($heading)) ?? '');
        if ($text === '' || ! $this->headings) {
            return $text === '' ? '' : '**'.$text.'**';
        }
        // The page's own title is the only top-level heading, so headings start at ##.
        $level = max(2, min(6, (int) substr(strtolower($heading->tagName), 1)));

        return str_repeat('#', $level).' '.$text;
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
        $rows = self::joinSplitLimits($rows);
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
    /**
     * Some uploaded pages break a limit such as "<10" across two rows: the
     * row ends in "&lt" and the next one reads "10 | undefined". Joined back
     * into one cell: "<10".
     *
     * @param  list<list<string>>  $rows
     * @return list<list<string>>
     */
    public static function joinSplitLimits(array $rows): array
    {
        $joined = [];
        for ($i = 0, $count = count($rows); $i < $count; $i++) {
            $cells = $rows[$i];
            $next = $rows[$i + 1] ?? null;
            $last = count($cells) - 1;
            $sign = ['&lt' => '<', '&lt;' => '<', '<' => '<', '&gt' => '>', '&gt;' => '>', '>' => '>', '≤' => '≤', '≥' => '≥'][trim($cells[$last] ?? '')] ?? null;
            if ($sign !== null && $next !== null && count($next) >= 2 && trim($next[1]) === 'undefined' && trim($next[0]) !== ''
                && implode('', array_map('trim', array_slice($next, 2))) === '') {
                $cells[$last] = $sign.trim($next[0]);
                $i++;
            }
            $joined[] = $cells;
        }

        return $joined;
    }

    private function escape(string $text): string
    {
        return preg_replace('/([*_`\\\\])/', '\\\\$1', $text) ?? $text;
    }
}
