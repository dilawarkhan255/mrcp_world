<?php

namespace App\Support;

/**
 * A one-page landscape A4 PDF of a mock certificate, written by hand (no PDF package): standard
 * Helvetica fonts, the logo as a JPEG made with GD, and a band in the logo's colours.
 */
final class CertificatePdf
{
    private const WIDTH = 842;

    private const HEIGHT = 595;

    /** The logo's colours, left to right (orange, yellow, green, teal, blue). */
    private const BAND = [[242, 140, 40], [245, 197, 24], [108, 194, 74], [31, 181, 201], [30, 91, 184]];

    /** Helvetica and Helvetica-Bold widths (1/1000 em) for ASCII 32–126, to centre text. */
    private const REGULAR = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    private const BOLD = [278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584];

    /** @param array{name: string, exam: string, kind: string, questions: int, correct: int, percent: int, minutes: int, completed_at: string, code: string, verify_url: string} $data */
    public static function render(array $data): string
    {
        $w = self::WIDTH;
        $h = self::HEIGHT;
        $ops = [];
        // Frame and the band in the logo's colours along the top and bottom.
        $ops[] = '0.88 0.9 0.94 RG 1.2 w 24 24 '.($w - 48).' '.($h - 48).' re S';
        foreach ([$h - 24 - 8, 24] as $y) {
            $ops[] = self::band(24, $y, $w - 48, 8);
        }
        [$logo, $logoW, $logoH] = self::logo();
        if ($logo !== null) {
            $drawH = 92;
            $drawW = $drawH * $logoW / $logoH;
            $ops[] = 'q '.self::n($drawW).' 0 0 '.$drawH.' '.self::n(($w - $drawW) / 2).' '.($h - 60 - $drawH).' cm /Logo Do Q';
        }
        $navy = '0.055 0.09 0.19';
        $grey = '0.35 0.4 0.47';
        $ops[] = self::centred('CERTIFICATE OF COMPLETION', 'F2', 13, $h - 185, $grey, 3);
        $ops[] = self::centred('This is to certify that', 'F1', 13, $h - 222, $grey);
        $ops[] = self::centred($data['name'], 'F2', 34, $h - 268, $navy);
        $ops[] = '0.8 0.83 0.88 RG 0.8 w '.self::n($w / 2 - 170).' '.($h - 282).' m '.self::n($w / 2 + 170).' '.($h - 282).' l S';
        $ops[] = self::centred('completed an '.$data['exam'].' practice mock on MRCP World in strict exam mode', 'F1', 13, $h - 310, $navy);
        $ops[] = self::centred($data['kind'], 'F1', 12, $h - 330, $grey);
        $ops[] = self::centred('MRCP-style practice score: '.$data['percent'].'%', 'F2', 22, $h - 372, $navy);
        $ops[] = self::centred($data['correct'].' of '.$data['questions'].' correct   |   '.$data['minutes'].' minutes used   |   '.$data['completed_at'], 'F1', 12, $h - 394, $grey);
        // Footer: number, where to verify it, and what it is not.
        $ops[] = self::text('Certificate no. '.$data['code'], 'F2', 10, 60, 92, $navy);
        $ops[] = self::text('Verify: '.$data['verify_url'], 'F1', 9, 60, 77, $grey);
        $ops[] = self::right('mrcpworld.com', 'F2', 10, $w - 60, 92, $navy);
        $ops[] = self::right('Issued '.$data['completed_at'], 'F1', 9, $w - 60, 77, $grey);
        $ops[] = self::centred('A practice result on MRCP World. It is not an MRCP(UK) examination result, score or qualification.', 'F1', 8.5, 50, $grey);

        return self::document(implode("\n", $ops), $logo, $logoW, $logoH);
    }

    /** A horizontal band blending the logo's colours. */
    private static function band(float $x, float $y, float $width, float $height): string
    {
        $steps = 120;
        $ops = [];
        $segments = count(self::BAND) - 1;
        for ($i = 0; $i < $steps; $i++) {
            $t = $i / ($steps - 1) * $segments;
            $k = min($segments - 1, (int) floor($t));
            $f = $t - $k;
            $rgb = array_map(fn ($a, $b): string => self::n(($a + ($b - $a) * $f) / 255), self::BAND[$k], self::BAND[$k + 1]);
            $ops[] = implode(' ', $rgb).' rg '.self::n($x + $width * $i / $steps).' '.$y.' '.self::n($width / $steps + 0.6).' '.$height.' re f';
        }

        return implode("\n", $ops);
    }

    /** @return array{0: string|null, 1: int, 2: int} the logo as JPEG bytes on white, with its size */
    private static function logo(): array
    {
        $path = public_path('brand/mrcp-world-logo.trim.png');
        if (! function_exists('imagecreatefrompng') || ! is_file($path) || ! ($png = @imagecreatefrompng($path))) {
            return [null, 0, 0];
        }
        $width = imagesx($png);
        $height = imagesy($png);
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $png, 0, 0, 0, 0, $width, $height);
        ob_start();
        imagejpeg($canvas, null, 92);
        $jpeg = (string) ob_get_clean();

        return [$jpeg, $width, $height];
    }

    private static function width(string $text, string $font, float $size): float
    {
        $table = $font === 'F2' ? self::BOLD : self::REGULAR;
        $units = 0;
        foreach (str_split($text) as $char) {
            $code = ord($char);
            $units += $table[$code - 32] ?? 556;
        }

        return $units * $size / 1000;
    }

    /** Plain ASCII (accents dropped), so the standard fonts and the widths above fit. */
    private static function ascii(string $text): string
    {
        $plain = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) : $text;

        return trim((string) preg_replace('/[^\x20-\x7E]/', '', $plain));
    }

    private static function text(string $text, string $font, float $size, float $x, float $y, string $rgb, float $spacing = 0): string
    {
        $text = self::ascii($text);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return 'BT '.$rgb.' rg /'.$font.' '.self::n($size).' Tf '.self::n($spacing).' Tc '.self::n($x).' '.self::n($y).' Td ('.$escaped.') Tj ET';
    }

    private static function centred(string $text, string $font, float $size, float $y, string $rgb, float $spacing = 0): string
    {
        $size = self::fit(self::ascii($text), $font, $size, self::WIDTH - 140);
        $plain = self::ascii($text);
        $width = self::width($plain, $font, $size) + $spacing * max(0, strlen($plain) - 1);

        return self::text($text, $font, $size, (self::WIDTH - $width) / 2, $y, $rgb, $spacing);
    }

    private static function right(string $text, string $font, float $size, float $x, float $y, string $rgb): string
    {
        return self::text($text, $font, $size, $x - self::width(self::ascii($text), $font, $size), $y, $rgb);
    }

    /** A smaller size when a long line (a long name) would not fit the page. */
    private static function fit(string $text, string $font, float $size, float $max): float
    {
        $width = self::width($text, $font, $size);

        return $width > $max ? max(8, $size * $max / $width) : $size;
    }

    private static function n(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }

    private static function document(string $content, ?string $logo, int $logoW, int $logoH): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $xobject = $logo !== null ? ' /XObject << /Logo 7 0 R >>' : '';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::WIDTH.' '.self::HEIGHT.'] /Resources << /Font << /F1 4 0 R /F2 5 0 R >>'.$xobject.' >> /Contents 6 0 R >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[6] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
        if ($logo !== null) {
            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$logoW.' /Height '.$logoH.' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logo)." >>\nstream\n".$logo."\nendstream";
        }
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 ".$count."\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        return $pdf.'trailer << /Size '.$count.' /Root 1 0 R /Info << /Title (MRCP World mock certificate) /Producer (MRCP World) >> >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }
}
