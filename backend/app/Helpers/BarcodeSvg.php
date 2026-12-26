<?php

namespace App\Helpers;

/**
 * Pure-PHP ISO/IEC 15417 Code 128B scannable barcode SVG renderer.
 * Produces crisp monochrome SVG suitable for both HTML views and DomPDF embeds.
 */
class BarcodeSvg
{
    private const PATTERNS = [
        '11011001100','11001101100','11001100110','10010011000','10010001100','10001001100',
        '10011001000','10011000100','10001100100','11001001000','11001000100','11000100100',
        '10110011100','10011011100','10011001110','10111001100','10011101100','10011100110',
        '11001110010','11001011100','11001001110','11011100100','11001110100','11101101110',
        '11101001100','11100101100','11100100110','11101100100','11100110100','11100110010',
        '11011011000','11011000110','11000110110','10100011000','10001011000','10001000110',
        '10110001000','10001101000','10001100010','11010001000','11000101000','11000100010',
        '10110111000','10110001110','10001101110','10111011000','10111000110','10001110110',
        '11101110110','11010001110','11000101110','11011101000','11011100010','11011101110',
        '11101011000','11101000110','11100010110','11101101000','11101100010','11100011010',
        '11101111010','11001000010','11110001010','10100110000','10100001100','10010110000',
        '10010000110','10000101100','10000100110','10110010000','10110000100','10011010000',
        '10011000010','10000110100','10000110010','11000010010','11001010000','11110111010',
        '11000010100','10001111010','10100111100','10010111100','10010011110','10111100100',
        '10011110100','10011110010','11110100100','11110010100','11110010010','11011011110',
        '11011110110','11110110110','10101111000','10100011110','10001011110','10111101000',
        '10111100010','11110101000','11110100010','10111011110','10111101110','11101011110',
        '11110101110','11010000100','11010010000','11010011100','1100011101011',
    ];

    public static function encodeBits(string $value): string
    {
        $clean = preg_replace('/[^\x20-\x7E]/', '', trim($value)) ?: 'CODE';
        $sum = 104; // Start Code B
        $codes = [104];

        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $val = ord($clean[$i]) - 32;
            $codes[] = $val;
            $sum += ($i + 1) * $val;
        }

        $codes[] = $sum % 103;
        $codes[] = 106; // Stop

        $bits = '';
        foreach ($codes as $code) {
            $bits .= self::PATTERNS[$code] ?? '';
        }

        return $bits;
    }

    public static function render(string $value, int $height = 38, float $moduleWidth = 1.4, string $color = '#10223D'): string
    {
        $bits = self::encodeBits($value);
        $quiet = 8 * $moduleWidth;
        $totalWidth = round((strlen($bits) * $moduleWidth) + ($quiet * 2), 2);
        $rects = '';

        $len = strlen($bits);
        $i = 0;
        while ($i < $len) {
            if ($bits[$i] === '1') {
                $run = 0;
                while ($i + $run < $len && $bits[$i + $run] === '1') {
                    $run++;
                }
                $x = round($quiet + ($i * $moduleWidth), 2);
                $w = round($run * $moduleWidth, 2);
                $rects .= "<rect x=\"{$x}\" y=\"2\" width=\"{$w}\" height=\"{$height}\" fill=\"{$color}\"/>";
                $i += $run;
            } else {
                $i++;
            }
        }

        $svgHeight = $height + 4;
        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$totalWidth} {$svgHeight}\" width=\"100%\" height=\"{$svgHeight}\" preserveAspectRatio=\"xMidYMid meet\" role=\"img\" aria-label=\"Barcode {$value}\">{$rects}</svg>";
    }

    public static function toDataUri(string $value, int $height = 36, float $moduleWidth = 1.4, string $color = '#10223D'): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::render($value, $height, $moduleWidth, $color));
    }
}
