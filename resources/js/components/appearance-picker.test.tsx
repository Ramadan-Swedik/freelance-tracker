import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import AppearancePicker from './appearance-picker';

describe('AppearancePicker', () => {
    const cards = renderToStaticMarkup(<AppearancePicker />)
        .split('<label')
        .slice(1);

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

    it('selects one theme only', () => {
        expect(
            cards.filter((html) => html.includes('checked=""')),
        ).toHaveLength(1);
    });
});
