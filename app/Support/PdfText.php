<?php

namespace App\Support;

use ArPHP\I18N\Arabic;

class PdfText
{
    /**
     * Shape Arabic text into visual RTL presentation glyphs for DomPDF.
     *
     * Non-Arabic strings (English, emails, numbers) are returned unchanged.
     */
    public static function shape(?string $text, int $maxChars = 55): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        if (preg_match('/\p{Arabic}/u', $text) !== 1) {
            return $text;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $arabic = new Arabic;

        $shapedLines = array_map(
            static function (string $line) use ($arabic, $maxChars): string {
                if ($line === '' || preg_match('/\p{Arabic}/u', $line) !== 1) {
                    return $line;
                }

                return $arabic->utf8Glyphs($line, $maxChars, false);
            },
            explode("\n", $normalized)
        );

        return implode("\n", $shapedLines);
    }
}
