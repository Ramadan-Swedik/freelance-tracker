<?php

namespace Tests\Unit;

use App\Support\PdfText;
use PHPUnit\Framework\TestCase;

class PdfTextTest extends TestCase
{
    public function test_returns_null_and_empty_strings_unchanged(): void
    {
        $this->assertNull(PdfText::shape(null));
        $this->assertSame('', PdfText::shape(''));
    }

    public function test_returns_english_numbers_and_emails_unchanged(): void
    {
        $this->assertSame('Corporate Website Redesign', PdfText::shape('Corporate Website Redesign'));
        $this->assertSame('billing@almadar.ly', PdfText::shape('billing@almadar.ly'));
        $this->assertSame('+218 91 210 4410', PdfText::shape('+218 91 210 4410'));
        $this->assertSame('1,250.500', PdfText::shape('1,250.500'));
    }

    public function test_shapes_arabic_text_and_preserves_western_digits(): void
    {
        $input = 'تصميم موقع شركة المدار 2026';
        $shaped = PdfText::shape($input, 55);

        $this->assertNotNull($shaped);
        $this->assertNotSame($input, $shaped);
        $this->assertStringContainsString('2026', $shaped);
        $this->assertStringNotContainsString('٢٠٢٦', $shaped);
    }

    public function test_preserves_multiline_paragraphs_and_untouched_english_lines(): void
    {
        $input = "تطوير واجهة المستخدم\r\nPhase 2: API Integration\nتسليم النسخة النهائية 2026";
        $shaped = PdfText::shape($input, 65);

        $this->assertNotNull($shaped);
        $lines = explode("\n", $shaped);

        $this->assertCount(3, $lines);
        $this->assertNotSame('تطوير واجهة المستخدم', $lines[0]);
        $this->assertSame('Phase 2: API Integration', $lines[1]);
        $this->assertNotSame('تسليم النسخة النهائية 2026', $lines[2]);
        $this->assertStringContainsString('2026', $lines[2]);
    }
}
