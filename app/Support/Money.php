<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    public const string CURRENCY_CODE = 'LYD';

    /**
     * Libyan dinar symbol in logical order: dal (U+062F), full stop, lam (U+0644).
     */
    public const string CURRENCY_SYMBOL = "\u{062F}.\u{0644}";

    /**
     * Visual LTR order for DomPDF: DomPDF draws glyphs strictly left-to-right without
     * BiDi reordering, so reversing the isolated 3-character د.ل symbol makes it visually
     * match resources/js/lib/money.ts in the rendered PDF.
     */
    private const string PDF_CURRENCY_SYMBOL = "\u{0644}.\u{062F}";

    public const int DECIMALS = 3;

    /**
     * Format an amount in LYD using logical order (e.g. "1,250.500 د.ل").
     */
    public static function format(string|int|float $amount): string
    {
        return self::formatNumber($amount).' '.self::CURRENCY_SYMBOL;
    }

    /**
     * Format an amount in LYD for DomPDF rendering (visual LTR order for د.ل).
     */
    public static function formatForPdf(string|int|float $amount): string
    {
        return self::formatNumber($amount).' '.self::PDF_CURRENCY_SYMBOL;
    }

    /**
     * Format the numeric portion with en-US thousands separators and 3 decimal places.
     */
    private static function formatNumber(string|int|float $amount): string
    {
        if (is_string($amount)) {
            $amount = trim($amount);

            if (! is_numeric($amount)) {
                throw new InvalidArgumentException("Money: \"{$amount}\" is not a valid amount.");
            }
        }

        return number_format((float) $amount, self::DECIMALS, '.', ',');
    }
}
