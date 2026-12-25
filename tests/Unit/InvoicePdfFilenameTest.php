<?php

namespace Tests\Unit;

use App\Support\InvoicePdfFilename;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\HeaderUtils;

class InvoicePdfFilenameTest extends TestCase
{
    public function test_builds_project_first_filename_for_ascii_project_title(): void
    {
        $this->assertSame(
            'Corporate Website Redesign - INV-3.pdf',
            InvoicePdfFilename::utf8('Corporate Website Redesign', 3)
        );
        $this->assertSame(
            'Corporate Website Redesign - INV-3.pdf',
            InvoicePdfFilename::asciiFallback('Corporate Website Redesign', 3)
        );
    }

    public function test_sanitizes_forbidden_path_and_header_characters(): void
    {
        $title = "  Web / Mobile: Redesign?*<>|%\"\\\r\n  Sprint.. ";

        $this->assertSame(
            'Web Mobile Redesign Sprint - INV-7.pdf',
            InvoicePdfFilename::utf8($title, 7)
        );
        $this->assertSame(
            'Web Mobile Redesign Sprint - INV-7.pdf',
            InvoicePdfFilename::asciiFallback($title, 7)
        );
    }

    public function test_caps_long_project_title_while_preserving_invoice_number_suffix(): void
    {
        $longTitle = str_repeat('A', 150);
        $expectedTitle = str_repeat('A', InvoicePdfFilename::MAX_TITLE_LENGTH);

        $this->assertSame(
            "{$expectedTitle} - INV-12.pdf",
            InvoicePdfFilename::utf8($longTitle, 12)
        );
        $this->assertSame(
            "{$expectedTitle} - INV-12.pdf",
            InvoicePdfFilename::asciiFallback($longTitle, 12)
        );
    }

    public function test_falls_back_to_invoice_number_when_title_is_null_empty_or_forbidden_only(): void
    {
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8(null, 9));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8('', 9));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8('///:::...   ', 9));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::asciiFallback('///:::...', 9));
    }

    public function test_preserves_utf8_arabic_filename_with_safe_ascii_fallback(): void
    {
        $arabicTitle = 'تصميم موقع إلكتروني';
        $utf8 = InvoicePdfFilename::utf8($arabicTitle, 5);
        $asciiFallback = InvoicePdfFilename::asciiFallback($arabicTitle, 5);

        $this->assertSame('تصميم موقع إلكتروني - INV-5.pdf', $utf8);
        $this->assertSame('INV-5.pdf', $asciiFallback);

        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $utf8,
            $asciiFallback
        );

        $this->assertStringContainsString('filename=INV-5.pdf', $disposition);
        $this->assertStringContainsString("filename*=utf-8''", $disposition);
    }
}
