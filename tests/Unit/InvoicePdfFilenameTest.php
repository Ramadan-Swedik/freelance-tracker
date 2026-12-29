<?php

namespace Tests\Unit;

use App\Support\InvoicePdfFilename;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\HeaderUtils;

class InvoicePdfFilenameTest extends TestCase
{
    public function test_builds_project_first_filename_without_purpose(): void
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

    public function test_builds_filename_with_project_title_and_purpose(): void
    {
        $this->assertSame(
            'Corporate Website Redesign - First payment - INV-3.pdf',
            InvoicePdfFilename::utf8('Corporate Website Redesign', 3, 'First payment')
        );
        $this->assertSame(
            'Corporate Website Redesign - First payment - INV-3.pdf',
            InvoicePdfFilename::asciiFallback('Corporate Website Redesign', 3, 'First payment')
        );
    }

    public function test_omits_purpose_when_null_empty_or_sanitizes_to_empty(): void
    {
        $this->assertSame(
            'Corporate Website Redesign - INV-3.pdf',
            InvoicePdfFilename::utf8('Corporate Website Redesign', 3, null)
        );
        $this->assertSame(
            'Corporate Website Redesign - INV-3.pdf',
            InvoicePdfFilename::utf8('Corporate Website Redesign', 3, '   ')
        );
        $this->assertSame(
            'Corporate Website Redesign - INV-3.pdf',
            InvoicePdfFilename::utf8('Corporate Website Redesign', 3, '///:::...?')
        );
    }

    public function test_sanitizes_slashes_and_forbidden_characters_with_spaces(): void
    {
        $title = "  Web / Mobile: Redesign?*<>|%\"\\\r\n  Sprint.. ";
        $purpose = 'Q1/Q2\\Milestone: Phase?1';

        $this->assertSame(
            'Web Mobile Redesign Sprint - Q1 Q2 Milestone Phase 1 - INV-7.pdf',
            InvoicePdfFilename::utf8($title, 7, $purpose)
        );
        $this->assertSame(
            'Web Mobile Redesign Sprint - Q1 Q2 Milestone Phase 1 - INV-7.pdf',
            InvoicePdfFilename::asciiFallback($title, 7, $purpose)
        );
    }

    public function test_budgets_bytes_per_segment_so_long_title_does_not_crowd_out_purpose(): void
    {
        $longTitle = str_repeat('A', 150);
        $longPurpose = str_repeat('P', 150);
        $expectedTitle = str_repeat('A', InvoicePdfFilename::MAX_TITLE_BYTES);
        $expectedPurpose = str_repeat('P', InvoicePdfFilename::MAX_PURPOSE_BYTES);

        $filename = InvoicePdfFilename::utf8($longTitle, 12, $longPurpose);

        $this->assertSame("{$expectedTitle} - {$expectedPurpose} - INV-12.pdf", $filename);
        $this->assertSame($filename, InvoicePdfFilename::asciiFallback($longTitle, 12, $longPurpose));
    }

    public function test_utf8_byte_truncation_keeps_arabic_characters_valid_and_preserves_suffix(): void
    {
        $longArabicTitle = str_repeat('مشروع ', 30);
        $longArabicPurpose = str_repeat('دفعة ', 30);

        $utf8 = InvoicePdfFilename::utf8($longArabicTitle, 42, $longArabicPurpose);
        $asciiFallback = InvoicePdfFilename::asciiFallback($longArabicTitle, 42, $longArabicPurpose);

        $this->assertTrue(mb_check_encoding($utf8, 'UTF-8'));
        $this->assertStringEndsWith(' - INV-42.pdf', $utf8);
        $this->assertLessThanOrEqual(
            InvoicePdfFilename::MAX_TITLE_BYTES + InvoicePdfFilename::MAX_PURPOSE_BYTES + 20,
            strlen($utf8)
        );
        $this->assertSame('INV-42.pdf', $asciiFallback);

        $disposition = HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $utf8,
            $asciiFallback
        );
        $this->assertStringContainsString('filename=INV-42.pdf', $disposition);
        $this->assertStringContainsString("filename*=utf-8''", $disposition);
    }

    public function test_falls_back_to_invoice_number_when_title_and_purpose_are_empty(): void
    {
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8(null, 9));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8('', 9, ''));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::utf8('///:::...   ', 9, '???'));
        $this->assertSame('INV-9.pdf', InvoicePdfFilename::asciiFallback('///:::...', 9, '???'));
    }

    public function test_preserves_utf8_arabic_filename_and_purpose_with_safe_ascii_fallback(): void
    {
        $arabicTitle = 'تصميم موقع إلكتروني';
        $arabicPurpose = 'الدفعة الأولى';
        $utf8 = InvoicePdfFilename::utf8($arabicTitle, 5, $arabicPurpose);
        $asciiFallback = InvoicePdfFilename::asciiFallback($arabicTitle, 5, $arabicPurpose);

        $this->assertSame('تصميم موقع إلكتروني - الدفعة الأولى - INV-5.pdf', $utf8);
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
