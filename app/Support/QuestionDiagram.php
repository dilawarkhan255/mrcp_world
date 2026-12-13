<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps an SVG diagram from an uploaded quiz page as a file on the public disk,
 * so the explanation (Markdown, raw HTML stripped) can show it as an image.
 * Scripts, event handlers, embedded HTML and outside links are removed first
 * (links inside the drawing, such as <use href="#arrow">, stay);
 * the file is named by its content, so uploading the page again reuses it.
 *
 * Shown as an <img>, the drawing no longer sees the CSS of the page it came
 * from: its classes (flowchart boxes .fs/.fb/.fe, arrows .ar/.ah, 2x2 table
 * cells) and its colour variables (var(--ink), var(--panel)…) would fall back
 * to black. A default style is put inside the SVG (`<style id="mw-diagram">`),
 * shapes with no colour at all get a light fill and a border, and a line too
 * long for its flowchart box is made smaller to fit. `diagrams:refresh`
 * applies this to the saved files again.
 */
final class QuestionDiagram
{
    private const DIRECTORY = 'question-diagrams';

    /** The site path of the saved diagram, or null when the SVG cannot be read. */
    public static function store(string $svg): ?string
    {
        $clean = self::sanitise($svg);
        if ($clean === null) {
            return null;
        }
        $path = self::DIRECTORY.'/'.sha1($clean).'.svg';
        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            $disk->put($path, $clean);
        }
        self::storeStemCopy($path, $clean);

        return '/storage/'.$path;
    }

    /** Ending of the copy shown in a question: without the labels that name the answer. */
    public const STEM_SUFFIX = '.stem.svg';

    /**
     * The pages hide a diagram's answer labels (class "ann", such as "J wave
     * - hypothermia" on an ECG) until the MCQ is answered. A drawing with such
     * labels gets a copy without them, which the question shows
     * (QuestionContent::stemHtml); the explanation keeps the labelled one.
     */
    private static function storeStemCopy(string $path, string $svg): void
    {
        $disk = Storage::disk('public');
        $stem = substr($path, 0, -4).self::STEM_SUFFIX;
        $plain = self::withoutAnswers($svg);
        if ($plain === null) {
            $disk->delete($stem);

            return;
        }
        if (! $disk->exists($stem) || $disk->get($stem) !== $plain) {
            $disk->put($stem, $plain);
        }
    }

    /** The SVG without its answer labels, or null when it has none. */
    public static function withoutAnswers(string $svg): ?string
    {
        if (preg_match('/class="[^"]*\bann\b/', $svg) !== 1) {
            return null;
        }
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded || $document->documentElement === null) {
            return null;
        }
        $labels = (new DOMXPath($document))->query('//*[contains(concat(" ", normalize-space(@class), " "), " ann ")]');
        foreach (iterator_to_array($labels ?: []) as $label) {
            $label->parentNode?->removeChild($label);
        }

        return $document->saveXML($document->documentElement) ?: null;
    }

    /** The SVG without anything that could run or load: null if it is not an SVG. */
    public static function sanitise(string $svg): ?string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML(trim($svg), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $document->documentElement;
        if (! $loaded || $root === null || strtolower($root->localName) !== 'svg') {
            return null;
        }

        $xpath = new DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//*') ?: []) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if (in_array(strtolower($node->localName), ['script', 'foreignobject', 'iframe', 'object', 'embed', 'image', 'a', 'animate', 'set'], true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }
            foreach (iterator_to_array($node->attributes ?? []) as $attribute) {
                $name = strtolower($attribute->nodeName);
                $value = strtolower(trim($attribute->nodeValue ?? ''));
                if (str_starts_with($name, 'on') || (str_contains($name, 'href') && ! str_starts_with($value, '#')) || str_contains($value, 'javascript:') || str_contains($value, 'url(http')) {
                    $node->removeAttributeNode($attribute);
                }
            }
        }
        self::addDefaults($document, $root);
        if ($root->getAttribute('xmlns') === '') {
            $root->setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        }
        // As an image the page's colours do not reach it: dark lines (currentColor) on white, in light and dark mode.
        $root->setAttribute('style', 'background:#ffffff;color:#1f2937');
        // Without a size an <img> shows an SVG at 300 × 150: take it from the viewBox.
        $box = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox'))) ?: [];
        if (count($box) === 4 && ! $root->hasAttribute('width')) {
            $root->setAttribute('width', (string) (float) $box[2]);
            $root->setAttribute('height', (string) (float) $box[3]);
        }

        return $document->saveXML($root) ?: null;
    }

    /** Colours for the variables the quiz pages define, so var(--ink) and the rest draw as meant. */
    private const VARIABLES = [
        'ink' => '#1f2937', 'ink2' => '#475569', 'ink-2' => '#475569', 'mute' => '#64748b', 'muted' => '#64748b',
        'line' => '#cbd5e1', 'grid' => '#f3c4c4', 'panel' => '#f1f5f9', 'surface' => '#ffffff', 'paper' => '#ffffff', 'card' => '#ffffff',
        'accent' => '#2563eb', 'accent2' => '#0891b2', 'accentbg' => '#eff6ff', 'cobalt' => '#1d4ed8', 'blue' => '#2563eb',
        'ok' => '#15803d', 'sage' => '#16a34a', 'sage-soft' => '#dcfce7', 'teal' => '#0d9488',
        'wrong' => '#dc2626', 'bad' => '#dc2626', 'no' => '#dc2626', 'mark' => '#dc2626', 'bad-soft' => '#fee2e2', 'badbg' => '#fee2e2',
        'warn' => '#d97706', 'warn-soft' => '#fef3c7', 'amber' => '#d97706', 'amber-soft' => '#fef3c7',
        'rust' => '#c2410c', 'rust-soft' => '#ffedd5', 'plum' => '#7c3aed', 'plum-soft' => '#ede9fe',
        'fluor' => '#65a30d', 'fluor-soft' => '#ecfccb', 'renal' => '#b45309', 'renal-soft' => '#fde68a',
        'fundus' => '#e9b9a0', 'trace' => '#111827',
    ];

    /** Rules for the classes the quiz pages use; a colour written on the element itself still wins. */
    private const RULES = 'svg{font-family:Inter,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}'
        .'rect.fs:not([fill]){fill:#dbeafe;stroke:#2563eb;stroke-width:1.5}'
        .'rect.fb:not([fill]){fill:#f8fafc;stroke:#94a3b8;stroke-width:1.5}'
        .'rect.fe:not([fill]),rect.ok:not([fill]){fill:#dcfce7;stroke:#16a34a;stroke-width:1.5}'
        .'rect.bx:not([fill]){fill:#fee2e2;stroke:#dc2626;stroke-width:1.5}'
        .'circle.c:not([fill]){fill:#eff6ff;stroke:#2563eb;stroke-width:1.5}'
        .'rect.b:not([fill]){fill:#2563eb}rect.b2:not([fill]){fill:#f59e0b}'
        .'line.ar:not([stroke]){stroke:#64748b;stroke-width:1.6}path.ah:not([fill]){fill:#64748b}'
        .'line.ax:not([stroke]){stroke:#64748b;stroke-width:1.5}'
        .'line.g:not([stroke]),line.gl:not([stroke]){stroke:#e5e7eb;stroke-width:1}line.m:not([stroke]){stroke:#dc2626;stroke-width:1.5}'
        .'path.n:not([fill]),path.o:not([fill]),path.r:not([fill]),path.e:not([fill]),path.ap:not([fill]),path.trace:not([fill]),path.seg:not([fill]){fill:none}'
        .'path.e:not([stroke]),path.ap:not([stroke]),path.trace:not([stroke]){stroke:#1f2937;stroke-width:2;stroke-linejoin:round}'
        .'path.n:not([stroke]){stroke:#16a34a;stroke-width:2}path.o:not([stroke]){stroke:#dc2626;stroke-width:2}path.r:not([stroke]){stroke:#2563eb;stroke-width:2}'
        .'path.seg{stroke-width:10;stroke-linecap:round;stroke-linejoin:round}'
        .'text.lab,text.h{font-weight:600}';

    /** Text sizes by class, for text that no element sets a size for. */
    private const SIZES = ['t' => 13.0, 'l' => 13.0, 'lab' => 13.0, 'h' => 13.0, 's' => 12.0, 'sm' => 11.5];

    /** Containers whose shapes are not drawn as they are (masks, markers, patterns): left alone. */
    private const NOT_DRAWN = ['defs', 'clippath', 'mask', 'marker', 'pattern', 'symbol', 'lineargradient', 'radialgradient'];

    private static function addDefaults(DOMDocument $document, DOMElement $root): void
    {
        foreach (iterator_to_array($root->getElementsByTagName('style')) as $style) {
            if ($style->getAttribute('id') === 'mw-diagram') {
                $style->parentNode?->removeChild($style);
            }
        }

        $variables = '';
        foreach (self::VARIABLES as $name => $colour) {
            $variables .= '--'.$name.':'.$colour.';';
        }
        // In the drawing's own namespace, so saving it adds no xmlns of its own and a second pass changes nothing.
        $style = $root->namespaceURI !== null ? $document->createElementNS($root->namespaceURI, 'style') : $document->createElement('style');
        $style->setAttribute('id', 'mw-diagram');
        $style->appendChild($document->createTextNode('svg{'.$variables.'}'.self::RULES));
        $root->insertBefore($style, $root->firstChild);

        // A drawing that brings its own stylesheet colours its classes itself.
        $ownStyle = false;
        foreach ($root->getElementsByTagName('style') as $element) {
            if ($element->getAttribute('id') !== 'mw-diagram') {
                $ownStyle = true;
            }
        }

        // Text sizes are for a drawing about 560 wide; a small drawing gets smaller text.
        $view = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox'))) ?: [];
        $scale = count($view) === 4 && (float) $view[2] > 0 ? min(1.0, max(0.6, (float) $view[2] / 560)) : 1.0;

        $previous = null;
        foreach (iterator_to_array((new DOMXPath($document))->query('//*') ?: []) as $node) {
            if (! $node instanceof DOMElement || $node === $root || self::insideNotDrawn($node)) {
                continue;
            }
            $tag = strtolower($node->localName);
            $styled = $ownStyle || $node->getAttribute('class') !== '';
            if (! $styled && in_array($tag, ['rect', 'circle', 'ellipse', 'polygon'], true) && ! self::painted($node, 'fill')) {
                $node->setAttribute('fill', '#f1f5f9');
                if (! self::painted($node, 'stroke')) {
                    $node->setAttribute('stroke', '#94a3b8');
                }
            }
            // A large panel painted with currentColor (the text colour here) would hide its text: a light tint instead.
            if ($tag === 'rect' && strtolower($node->getAttribute('fill')) === 'currentcolor' && ! $node->hasAttribute('fill-opacity')
                && (float) $node->getAttribute('width') * (float) $node->getAttribute('height') >= 10000) {
                $node->setAttribute('fill-opacity', '0.06');
            }
            if (! $styled && in_array($tag, ['line', 'polyline'], true) && ! self::painted($node, 'stroke')) {
                $node->setAttribute('stroke', '#94a3b8');
            }
            if ($tag === 'text' && ! $ownStyle && ! self::painted($node, 'font-size')) {
                $node->setAttribute('font-size', (string) self::fitInBox($node, $previous, $root, round((self::SIZES[$node->getAttribute('class')] ?? 14.0) * $scale * 2) / 2));
            }
            $previous = $node;
        }
    }

    private static function insideNotDrawn(DOMElement $node): bool
    {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if (in_array(strtolower($parent->localName), self::NOT_DRAWN, true)) {
                return true;
            }
        }

        return false;
    }

    /** Whether the element or a group around it sets this paint (as an attribute or inline style). */
    private static function painted(DOMElement $node, string $property): bool
    {
        for ($element = $node; $element instanceof DOMElement; $element = $element->parentNode) {
            if ($element->hasAttribute($property) || preg_match('/(^|;)\s*'.$property.'\s*:/i', $element->getAttribute('style')) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * The size for a text with none: its class size, or smaller when a
     * centred line is too long for its room (the flowchart box just before
     * it, else the drawing's width); squeezed as well when even 10px does not fit.
     */
    private static function fitInBox(DOMElement $text, ?DOMElement $box, DOMElement $root, float $size): float
    {
        $length = mb_strlen(trim($text->textContent));
        if ($length === 0 || $text->hasAttribute('textLength') || $text->getElementsByTagName('*')->length > 0 || $text->getAttribute('text-anchor') !== 'middle') {
            return $size;
        }
        $x = (float) $text->getAttribute('x');
        $left = (float) $box?->getAttribute('x');
        $width = (float) $box?->getAttribute('width');
        if ($box !== null && strtolower($box->localName) === 'rect' && $width > 0 && $x >= $left && $x <= $left + $width) {
            $room = $width - 20;
        } else {
            $view = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox'))) ?: [];
            if (count($view) !== 4) {
                return $size;
            }
            $room = 2 * min($x - (float) $view[0], (float) $view[0] + (float) $view[2] - $x) - 8;
        }
        if ($room <= 0 || $length * $size * 0.56 <= $room) {
            return $size;
        }
        $fitting = floor($room / ($length * 0.56) * 2) / 2;
        if ($fitting < 10) {
            $text->setAttribute('textLength', (string) $room);
            $text->setAttribute('lengthAdjust', 'spacingAndGlyphs');
        }

        return max(10.0, $fitting);
    }

    /**
     * Applies the current cleaning and defaults to every saved diagram again
     * (same file names, so the MCQs that show them need no change).
     *
     * @return array{checked: int, changed: int}
     */
    public static function refreshAll(bool $dryRun = false): array
    {
        $disk = Storage::disk('public');
        $checked = 0;
        $changed = 0;
        foreach ($disk->files(self::DIRECTORY) as $path) {
            if (! str_ends_with($path, '.svg') || str_ends_with($path, self::STEM_SUFFIX)) {
                continue;
            }
            $checked++;
            $svg = (string) $disk->get($path);
            $clean = self::sanitise($svg);
            $stem = substr($path, 0, -4).self::STEM_SUFFIX;
            $plain = self::withoutAnswers($clean ?? $svg);
            $stemStale = $plain !== null ? ! $disk->exists($stem) || $disk->get($stem) !== $plain : $disk->exists($stem);
            if (($clean !== null && $clean !== $svg) || $stemStale) {
                $changed++;
                if (! $dryRun) {
                    if ($clean !== null) {
                        $disk->put($path, $clean);
                    }
                    self::storeStemCopy($path, $clean ?? $svg);
                }
            }
        }

        return ['checked' => $checked, 'changed' => $changed];
    }
}
