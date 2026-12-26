import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import AppearancePicker from './appearance-picker';

describe('AppearancePicker', () => {
    const html = renderToStaticMarkup(<AppearancePicker />);
    const cards = html
        .split('<label')
        .filter((part) => part.includes('type="radio"'));

    it.each([
        ['light', 'Light', ['light']],
        ['dark', 'Dark', ['dark']],
        ['system', 'System', ['light', 'dark']],
    ])('shows the %s theme in its picture', (value, label, themes) => {
        const card = cards.find((html) => html.includes(`value="${value}"`));

        expect(card).toContain(`>${label}<`);
        expect(
            [...card!.matchAll(/class="(light|dark) /g)].map(([, t]) => t),
        ).toEqual(themes);
    });

    it('starts with the galaxy on, in the light and the dark picture', () => {
        expect(html).toMatch(/aria-checked="true"[^>]*galaxy-label/);
        expect(html.match(/class="galaxy-stars"/g)).toHaveLength(4);
    });

    it('selects one theme only', () => {
        expect(
            cards.filter((html) => html.includes('checked=""')),
        ).toHaveLength(1);
    });
});
