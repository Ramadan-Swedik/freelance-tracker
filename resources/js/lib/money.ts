/**
 * The one place that turns an amount into text (RULES.md: money goes through one helper).
 *
 * Amounts arrive from Laravel as strings, because `decimal(12,3)` columns are cast to strings
 * so no precision is lost (for example "1250.500"). Adding USD later (#28) means changing this
 * file only.
 */

/** Libyan dinar. The symbol is د.ل in logical order: dal (U+062F), full stop, lam (U+0644). */
export const CURRENCY = {
    code: 'LYD',
    symbol: 'د.ل',
    decimals: 3,
} as const;

/** An amount as Laravel sends it ("1250.500"), or a plain number in tests and sums. */
export type Amount = string | number;

const NUMERIC = /^-?\d+(\.\d+)?$/;

const formatter = new Intl.NumberFormat('en-US', {
    minimumFractionDigits: CURRENCY.decimals,
    maximumFractionDigits: CURRENCY.decimals,
});

/** 1250.5 → "1,250.500 د.ل". Throws on a value that is not a number, so a bad amount fails loudly. */
export function formatMoney(amount: Amount): string {
    const value = typeof amount === 'number' ? amount : amount.trim();

    if (
        typeof value === 'number'
            ? !Number.isFinite(value)
            : !NUMERIC.test(value)
    ) {
        throw new RangeError(`formatMoney: "${amount}" is not an amount`);
    }

    return `${formatter.format(value as Intl.StringNumericLiteral | number)} ${CURRENCY.symbol}`;
}
