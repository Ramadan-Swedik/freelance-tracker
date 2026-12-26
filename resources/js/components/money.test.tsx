import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { Money } from './money';

describe('<Money>', () => {
    it('shows the formatted amount and keeps the raw value for machines', () => {
        const html = renderToStaticMarkup(<Money amount="1250.500" />);

        expect(html).toContain('value="1250.500"');
        expect(html).toContain('>1,250.500 د.ل</data>');
    });

    it('uses equal-width digits and never wraps', () => {
        const html = renderToStaticMarkup(<Money amount="7" />);

        expect(html).toContain('tabular-nums');
        expect(html).toContain('whitespace-nowrap');
    });
});
