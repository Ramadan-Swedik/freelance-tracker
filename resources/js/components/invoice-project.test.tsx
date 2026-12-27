import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { InvoiceProject } from './invoice-project';

const project = {
    id: 1,
    title: 'Corporate Website Redesign',
    client: { id: 1, name: 'Al-Madar Digital' },
};

/** The text of each line, top to bottom. */
function lines(purpose: string | null) {
    const html = renderToStaticMarkup(
        <InvoiceProject invoice={{ project, purpose }} />,
    );

    return [...html.matchAll(/<p[^>]*>(.*?)<\/p>/g)].map(([, text]) => text);
}

describe('InvoiceProject', () => {
    it('shows the purpose between the project and the client', () => {
        expect(lines('First payment')).toEqual([
            'Corporate Website Redesign',
            'First payment',
            'Al-Madar Digital',
        ]);
    });

    it('leaves no empty line without a purpose', () => {
        expect(lines(null)).toEqual([
            'Corporate Website Redesign',
            'Al-Madar Digital',
        ]);
    });
});
