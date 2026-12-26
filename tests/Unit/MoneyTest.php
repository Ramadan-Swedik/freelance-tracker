<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_formats_amounts_with_three_decimals_and_thousands_separators(): void
    {
        $this->assertSame("1,250.500 \u{062F}.\u{0644}", Money::format('1250.500'));
        $this->assertSame("1,250.500 \u{062F}.\u{0644}", Money::format(1250.5));
        $this->assertSame("0.000 \u{062F}.\u{0644}", Money::format(0));
        $this->assertSame("0.000 \u{062F}.\u{0644}", Money::format('0'));
        $this->assertSame("1,000,000.125 \u{062F}.\u{0644}", Money::format('1000000.125'));
    }

    public function test_it_formats_amounts_for_pdf_in_visual_ltr_order(): void
    {
        $this->assertSame("1,250.500 \u{0644}.\u{062F}", Money::formatForPdf('1250.500'));
        $this->assertSame("0.000 \u{0644}.\u{062F}", Money::formatForPdf(0));
        $this->assertSame("4,800.000 \u{0644}.\u{062F}", Money::formatForPdf(4800));
    }

    public function test_it_rejects_non_numeric_strings(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::format('1,250.500');
    }
}
