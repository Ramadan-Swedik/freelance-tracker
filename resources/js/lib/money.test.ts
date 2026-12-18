import { describe, expect, it } from 'vitest';
import { CURRENCY, formatMoney } from './money';

const LYD = 'د.ل';

describe('formatMoney', () => {
    it('shows 3 decimals, thousands separators and the dinar symbol', () => {
        expect(formatMoney('1250.500')).toBe(`1,250.500 ${LYD}`);
    });

    it('pads amounts that have fewer than 3 decimals', () => {
        expect(formatMoney('0')).toBe(`0.000 ${LYD}`);
        expect(formatMoney('12.5')).toBe(`12.500 ${LYD}`);
        expect(formatMoney(1250.5)).toBe(`1,250.500 ${LYD}`);
    });

    it('keeps every digit of the largest decimal(12,3) amount', () => {
        expect(formatMoney('999999999.999')).toBe(`999,999,999.999 ${LYD}`);
    });

    it('keeps the minus sign of a negative amount', () => {
        expect(formatMoney('-250.125')).toBe(`-250.125 ${LYD}`);
    });

    it('refuses a value that is not an amount', () => {
        expect(() => formatMoney('abc')).toThrow(RangeError);
        expect(() => formatMoney('')).toThrow(RangeError);
        expect(() => formatMoney(Number.NaN)).toThrow(RangeError);
    });

    it('writes the symbol in logical order: dal, full stop, lam', () => {
        const codes = [0, 1, 2].map((i) => CURRENCY.symbol.charCodeAt(i));

        expect(CURRENCY.symbol).toHaveLength(3);
        expect(codes).toEqual([0x062f, 0x2e, 0x0644]);
    });
});
