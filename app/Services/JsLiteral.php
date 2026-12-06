<?php

namespace App\Services;

/**
 * Reads JavaScript data literals out of a quiz page's script without running it:
 * objects (quoted or bare keys), arrays, "…", '…' and `…` strings, numbers,
 * true/false/null and spread (...[ … ]). Inside a template string, ${…} parts are
 * filled from their literals: a call like ${tbl(["Head", …], [[…], …])} becomes an
 * HTML table and ${callout("…")} a paragraph, so explanations built by small helper
 * functions keep their tables and notes. Anything else (variables, maths) is left out.
 */
final class JsLiteral
{
    private int $pos = 0;

    private int $length;

    private function __construct(private readonly string $src)
    {
        $this->length = strlen($src);
    }

    /** The value that starts at $offset (an array, object, string…), or null. */
    public static function valueAt(string $src, int $offset): mixed
    {
        $parser = new self($src);
        $parser->pos = $offset;
        try {
            return $parser->value();
        } catch (\RuntimeException) {
            return null;
        }
    }

    /**
     * The arguments of the call whose "(" is at $offset, spread arrays flattened:
     * Q.push({…}, {…}) and Q.push(...[{…}]) both give a list of items.
     *
     * @return list<mixed>
     */
    public static function argumentsAt(string $src, int $offset): array
    {
        $parser = new self($src);
        $parser->pos = $offset;
        try {
            return $parser->arguments();
        } catch (\RuntimeException) {
            return [];
        }
    }

    /** @return list<mixed> */
    private function arguments(): array
    {
        $this->expect('(');
        $args = [];
        while (true) {
            $this->space();
            if ($this->peek() === ')') {
                $this->pos++;

                return $args;
            }
            if (substr($this->src, $this->pos, 3) === '...') {
                $this->pos += 3;
                $spread = $this->value();
                foreach (is_array($spread) && array_is_list($spread) ? $spread : [$spread] as $item) {
                    $args[] = $item;
                }
            } else {
                $args[] = $this->joined($this->value());
            }
            $this->space();
            if ($this->peek() === ',') {
                $this->pos++;
            } elseif ($this->peek() !== ')') {
                throw new \RuntimeException('Expected , or ) at '.$this->pos);
            }
        }
    }

    /**
     * Strings joined with + ("case" + LAB([…]), "<p>…</p>" + T([…], […])) are one string:
     * each part a literal or a helper call. A part that is not text (a variable, maths)
     * ends the join; skipRest then drops whatever code is left.
     */
    private function joined(mixed $value): mixed
    {
        while (is_string($value)) {
            $this->space();
            if ($this->peek() !== '+' || ($this->src[$this->pos + 1] ?? '') === '+') {
                return $value;
            }
            $start = $this->pos;
            $this->pos++;
            try {
                $next = $this->value();
            } catch (\RuntimeException) {
                $this->pos = $start;

                return $value;
            }
            if (! is_string($next) && ! is_int($next) && ! is_float($next)) {
                $this->pos = $start;

                return $value;
            }
            $value .= (string) $next;
        }

        return $value;
    }

    private function value(): mixed
    {
        $this->space();
        $char = $this->peek();

        return match (true) {
            $char === '{' => $this->object(),
            $char === '[' => $this->array(),
            $char === '"', $char === "'" => $this->quoted($char),
            $char === '`' => $this->template(),
            $char === '-' || ctype_digit($char) => $this->number(),
            $char === '' => throw new \RuntimeException('Unexpected end of script'),
            // (x) => …: code, not data; the caller skips the rest of it.
            $char === '(' => null,
            default => $this->word(),
        };
    }

    /** @return array<string, mixed> */
    private function object(): array
    {
        $this->expect('{');
        $object = [];
        while (true) {
            $this->space();
            if ($this->peek() === '}') {
                $this->pos++;

                return $object;
            }
            $char = $this->peek();
            $key = match (true) {
                $char === '"', $char === "'" => $this->quoted($char),
                default => $this->identifier(),
            };
            $this->space();
            if ($this->peek() === ':') {
                $this->pos++;
                $object[(string) $key] = $this->joined($this->value());
                $this->skipRest($object, (string) $key, '}');
            } else {
                $object[(string) $key] = null; // shorthand { name }: a variable we cannot know
            }
            $this->space();
            if ($this->peek() === ',') {
                $this->pos++;
            } elseif ($this->peek() !== '}') {
                throw new \RuntimeException('Expected , or } at '.$this->pos);
            }
        }
    }

    /** @return list<mixed> */
    private function array(): array
    {
        $this->expect('[');
        $items = [];
        while (true) {
            $this->space();
            if ($this->peek() === ']') {
                $this->pos++;

                return $items;
            }
            if (substr($this->src, $this->pos, 3) === '...') {
                $this->pos += 3;
                $spread = $this->value();
                foreach (is_array($spread) && array_is_list($spread) ? $spread : [] as $item) {
                    $items[] = $item;
                }
            } else {
                $items[] = $this->joined($this->value());
                $this->skipRest($items, array_key_last($items), ']');
            }
            $this->space();
            if ($this->peek() === ',') {
                $this->pos++;
            } elseif ($this->peek() !== ']') {
                throw new \RuntimeException('Expected , or ] at '.$this->pos);
            }
        }
    }

    private function quoted(string $quote): string
    {
        $this->pos++;
        $out = '';
        while ($this->pos < $this->length) {
            // Copy up to the next quote or backslash at once: long strings (pictures as data: addresses) stay fast.
            $span = strcspn($this->src, $quote.'\\', $this->pos);
            $out .= substr($this->src, $this->pos, $span);
            $this->pos += $span;
            if ($this->pos >= $this->length) {
                break;
            }
            if ($this->src[$this->pos++] === $quote) {
                return $out;
            }
            $out .= $this->escape();
        }
        throw new \RuntimeException('Unclosed string');
    }

    /** A `template`: text, with each ${…} replaced by what its literal or helper call gives. */
    private function template(): string
    {
        $this->pos++;
        $out = '';
        while ($this->pos < $this->length) {
            $char = $this->src[$this->pos++];
            if ($char === '`') {
                return $out;
            }
            if ($char === '\\') {
                $out .= $this->escape();
            } elseif ($char === '$' && $this->peek() === '{') {
                $this->pos++;
                $out .= $this->expression();
            } else {
                $out .= $char;
            }
        }
        throw new \RuntimeException('Unclosed template');
    }

    /** The inside of ${ … } up to its closing }. */
    private function expression(): string
    {
        $start = $this->pos;
        try {
            $this->space();
            $value = $this->value();
            $this->space();
            if ($this->peek() === '}') {
                $this->pos++;

                return is_scalar($value) ? (string) $value : '';
            }
        } catch (\RuntimeException) {
            // Not a plain literal or call: skip it.
        }
        $this->pos = $start;
        $this->skipBalanced('}');

        return '';
    }

    /** true/false/null, or a helper call name(args); other names are unknown variables. */
    private function word(): mixed
    {
        $name = $this->identifier();
        $this->space();
        if ($this->peek() === '(') {
            return self::render($name, $this->arguments());
        }

        return match ($name) {
            'true' => true,
            'false' => false,
            default => null,
        };
    }

    /**
     * HTML for a helper call: a header list plus a list of rows becomes a table,
     * strings become a paragraph (the first in bold when it ends with ":").
     *
     * @param  list<mixed>  $args
     */
    private static function render(string $name, array $args): string
    {
        $rows = null;
        $head = null;
        foreach ($args as $arg) {
            if (is_array($arg) && $arg !== [] && array_is_list($arg) && is_array($arg[0])) {
                $rows = $arg;
            } elseif (is_array($arg) && $arg !== [] && array_is_list($arg) && is_scalar($arg[0])) {
                $head ??= $arg;
            }
        }
        // LAB([[test, result, range], …]): rows only; give them the investigations header.
        if ($rows !== null && $head === null && preg_match('/^labs?$/i', $name) === 1) {
            $head = array_slice(['Investigation', 'Result', 'Normal range'], 0, max(2, min(3, count((array) $rows[0]))));
        }
        if ($rows !== null) {
            $cell = fn (mixed $value, string $tag): string => '<'.$tag.'>'.(is_scalar($value) ? (string) $value : '').'</'.$tag.'>';
            $html = '<table>';
            if ($head !== null) {
                $html .= '<tr>'.implode('', array_map(fn ($value) => $cell($value, 'th'), $head)).'</tr>';
            }
            foreach ($rows as $row) {
                $html .= '<tr>'.implode('', array_map(fn ($value) => $cell($value, 'td'), is_array($row) ? $row : [$row])).'</tr>';
            }

            return $html.'</table>';
        }
        $texts = array_values(array_filter($args, fn ($arg): bool => is_string($arg) && trim($arg) !== ''));
        // One list of steps, such as ${flow(["Resuscitate", "Endoscopy", …])}: numbered steps.
        if ($texts === [] && $head !== null) {
            return '<ol>'.implode('', array_map(fn ($step): string => '<li>'.$step.'</li>', $head)).'</ol>';
        }
        if ($texts === []) {
            return '';
        }
        if (count($texts) > 1 && mb_strlen($texts[0]) <= 60) {
            return '<p><b>'.rtrim($texts[0], ': ').':</b> '.implode(' ', array_slice($texts, 1)).'</p>';
        }

        return '<p>'.implode(' ', $texts).'</p>';
    }

    private function number(): int|float
    {
        preg_match('/-?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/A', $this->src, $match, 0, $this->pos);
        $text = $match[0] ?? '';
        if ($text === '' || $text === '-') {
            throw new \RuntimeException('Bad number at '.$this->pos);
        }
        $this->pos += strlen($text);

        return str_contains($text, '.') || stripos($text, 'e') !== false ? (float) $text : (int) $text;
    }

    private function identifier(): string
    {
        if (preg_match('/[A-Za-z_$][\w$.]*/A', $this->src, $match, 0, $this->pos) !== 1) {
            throw new \RuntimeException('Unexpected character at '.$this->pos);
        }
        $this->pos += strlen($match[0]);

        return $match[0];
    }

    private function escape(): string
    {
        $char = $this->src[$this->pos++] ?? '';

        return match ($char) {
            'n' => "\n",
            't' => "\t",
            'r' => '',
            'b', 'f', 'v' => '',
            '0' => '',
            'u' => $this->unicode(),
            "\n" => '',
            default => $char,
        };
    }

    private function unicode(): string
    {
        if ($this->peek() === '{' && preg_match('/\{([0-9a-fA-F]{1,6})\}/A', $this->src, $match, 0, $this->pos) === 1) {
            $this->pos += strlen($match[0]);

            return mb_chr((int) hexdec($match[1]), 'UTF-8') ?: '';
        }
        $hex = substr($this->src, $this->pos, 4);
        $this->pos += 4;
        $code = (int) hexdec($hex);
        // A surrogate pair (😀) is one character.
        if ($code >= 0xD800 && $code <= 0xDBFF && substr($this->src, $this->pos, 2) === '\\u') {
            $low = (int) hexdec(substr($this->src, $this->pos + 2, 4));
            $this->pos += 6;
            $code = 0x10000 + (($code - 0xD800) << 10) + ($low - 0xDC00);
        }

        return mb_chr($code, 'UTF-8') ?: '';
    }

    /**
     * After a value, code that is not data (an arrow function such as fmt: v => v + '%',
     * maths, a ternary) runs on to the next , or the closing bracket: skip it and keep
     * nothing for that entry, so one formatter does not lose a whole question.
     *
     * @param  array<int|string, mixed>  $values
     */
    private function skipRest(array &$values, int|string|null $key, string $close): void
    {
        $this->space();
        $char = $this->peek();
        if ($char === ',' || $char === $close || $char === '') {
            return;
        }
        if ($key !== null) {
            $values[$key] = null;
        }
        $depth = 0;
        while ($this->pos < $this->length) {
            $char = $this->src[$this->pos];
            if ($depth === 0 && ($char === ',' || $char === $close)) {
                return;
            }
            if ($char === '"' || $char === "'") {
                $this->quoted($char);

                continue;
            }
            if ($char === '`') {
                $this->template();

                continue;
            }
            if ($char === '/' && in_array($this->src[$this->pos + 1] ?? '', ['/', '*'], true)) {
                $this->space();

                continue;
            }
            if (in_array($char, ['(', '[', '{'], true)) {
                $depth++;
            } elseif (in_array($char, [')', ']', '}'], true)) {
                if ($depth === 0) {
                    throw new \RuntimeException('Unbalanced code at '.$this->pos);
                }
                $depth--;
            }
            $this->pos++;
        }
    }

    private function skipBalanced(string $close): void
    {
        $depth = 1;
        while ($this->pos < $this->length && $depth > 0) {
            $char = $this->src[$this->pos++];
            if ($char === '"' || $char === "'") {
                $this->pos--;
                $this->quoted($char);
            } elseif ($char === '`') {
                $this->pos--;
                $this->template();
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
            }
        }
    }

    /** Skips spaces and // or /* comments. */
    private function space(): void
    {
        while ($this->pos < $this->length) {
            $char = $this->src[$this->pos];
            if (ctype_space($char)) {
                $this->pos++;
            } elseif ($char === '/' && ($this->src[$this->pos + 1] ?? '') === '/') {
                $end = strpos($this->src, "\n", $this->pos);
                $this->pos = $end === false ? $this->length : $end + 1;
            } elseif ($char === '/' && ($this->src[$this->pos + 1] ?? '') === '*') {
                $end = strpos($this->src, '*/', $this->pos + 2);
                $this->pos = $end === false ? $this->length : $end + 2;
            } else {
                return;
            }
        }
    }

    private function peek(): string
    {
        return $this->src[$this->pos] ?? '';
    }

    private function expect(string $char): void
    {
        $this->space();
        if ($this->peek() !== $char) {
            throw new \RuntimeException('Expected '.$char.' at '.$this->pos);
        }
        $this->pos++;
    }
}
