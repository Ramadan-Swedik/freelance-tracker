<?php

namespace App\Support;

class InvoicePdfFilename
{
    public const MAX_TITLE_BYTES = 80;

    public const MAX_PURPOSE_BYTES = 60;

    /**
     * Build a safe UTF-8 attachment filename:
     * "{Project Title} - {Purpose} - INV-{id}.pdf" when purpose is present,
     * or "{Project Title} - INV-{id}.pdf" otherwise.
     */
    public static function utf8(?string $projectTitle, int $invoiceId, ?string $purpose = null): string
    {
        $segments = array_values(array_filter([
            self::sanitizeSegment($projectTitle, self::MAX_TITLE_BYTES),
            self::sanitizeSegment($purpose, self::MAX_PURPOSE_BYTES),
        ], static fn (string $segment): bool => $segment !== ''));

        $segments[] = "INV-{$invoiceId}";

        return implode(' - ', $segments).'.pdf';
    }

    /**
     * Build a safe ASCII-only fallback filename for Content-Disposition headers.
     */
    public static function asciiFallback(?string $projectTitle, int $invoiceId, ?string $purpose = null): string
    {
        $filename = self::utf8($projectTitle, $invoiceId, $purpose);

        if (preg_match('/^[\x20-\x7E]+$/', $filename) === 1) {
            return $filename;
        }

        return "INV-{$invoiceId}.pdf";
    }

    /**
     * Sanitize and UTF-8 byte-cap a filename segment (title or purpose).
     */
    public static function sanitizeSegment(?string $value, int $maxBytes): string
    {
        if ($value === null) {
            return '';
        }

        $cleaned = preg_replace('/[\/\\\\:*?"<>|%\x00-\x1F\x7F]+/u', ' ', $value);
        $collapsed = preg_replace('/\s+/u', ' ', $cleaned ?? '');
        $trimmed = trim($collapsed ?? '', ' .');

        if ($trimmed === '') {
            return '';
        }

        if (strlen($trimmed) > $maxBytes) {
            $trimmed = rtrim(mb_strcut($trimmed, 0, $maxBytes, 'UTF-8'), ' .');
        }

        return $trimmed;
    }

    /**
     * Sanitize and byte-cap a project title for safe use in PDF download filenames.
     */
    public static function sanitizeTitle(?string $projectTitle): string
    {
        return self::sanitizeSegment($projectTitle, self::MAX_TITLE_BYTES);
    }
}
