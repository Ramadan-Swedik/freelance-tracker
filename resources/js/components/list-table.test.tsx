import { renderToStaticMarkup } from 'react-dom/server';
import { expect, it } from 'vitest';
import { ListTable } from './list-table';

it('fixes the column widths, so filtering the rows never moves them', () => {
    const html = renderToStaticMarkup(
        <ListTable
            className="lg:block"
            columns={[
                { label: 'Title' },
                { label: 'Invoices', width: 'w-28', align: 'right' },
            ]}
        >
            <tr />
        </ListTable>,
    );

    expect(html).toMatch(/<table[^>]*class="[^"]*table-fixed/);
    expect(html).toMatch(/<th[^>]*class="[^"]*w-28[^"]*"[^>]*>Invoices/);
});
