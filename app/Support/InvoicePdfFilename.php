<?php

namespace App\Support;

class InvoicePdfFilename
{
    public const MAX_TITLE_LENGTH = 60;

    /**
     * Build a safe UTF-8 attachment filename: "{Project Title} - INV-{id}.pdf".
     */
    public static function utf8(?string $projectTitle, int $invoiceId): string
    {
        $title = self::sanitizeTitle($projectTitle);

        if ($title === '') {
            return "INV-{$invoiceId}.pdf";
        }

        return "{$title} - INV-{$invoiceId}.pdf";
    }

    /**
     * Build a safe ASCII-only fallback filename for Content-Disposition headers.
     */
    public static function asciiFallback(?string $projectTitle, int $invoiceId): string
    {
        $filename = self::utf8($projectTitle, $invoiceId);

        if (preg_match('/^[\x20-\x7E]+$/', $filename) === 1) {
            return $filename;
        }

        return "INV-{$invoiceId}.pdf";
    }

    /**
     * Sanitize and cap a project title for safe use in PDF download filenames.
     */
    public static function sanitizeTitle(?string $projectTitle): string
    {
        if ($projectTitle === null) {
            return '';
        }

        $cleaned = preg_replace('/[\/\\\\:*?"<>|%\x00-\x1F\x7F]+/u', ' ', $projectTitle);
        $collapsed = preg_replace('/\s+/u', ' ', $cleaned ?? '');
        $trimmed = trim($collapsed ?? '', ' .');

        if ($trimmed === '') {
            return '';
        }

        if (mb_strlen($trimmed, 'UTF-8') > self::MAX_TITLE_LENGTH) {
            $trimmed = rtrim(mb_substr($trimmed, 0, self::MAX_TITLE_LENGTH, 'UTF-8'), ' .');
        }

        return $trimmed;
    }
}
