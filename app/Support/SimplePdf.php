<?php

namespace App\Support;

/**
 * Minimale PDF-generator (alleen tekst) voor demo-loonstroken in de seeder.
 * In productie upload de leidinggevende de echte PDF uit het salarispakket.
 */
final class SimplePdf
{
    /**
     * @param  list<array{0: float, 1: float, 2: int, 3: string, 4?: bool}>  $lines  [x, y, fontSize, tekst, vet]
     */
    public static function make(array $lines): string
    {
        $stream = '';
        foreach ($lines as $line) {
            [$x, $y, $size, $text] = $line;
            $font = ($line[4] ?? false) ? 'F2' : 'F1';
            $text = self::escape(mb_convert_encoding($text, 'Windows-1252', 'UTF-8'));
            $stream .= "BT /{$font} {$size} Tf {$x} {$y} Td ({$text}) Tj ET\n";
        }
        $stream .= "0.11 0.37 0.67 RG 2 w 50 742 m 545 742 l S\n";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
