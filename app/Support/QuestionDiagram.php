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

        return '/storage/'.$path;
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
}
