import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import type { InvoiceListItem, InvoicesIndexProps } from '@/types';
import InvoicesIndex from './index';

// <Head> needs a running Inertia app; the rest of the page does not.
vi.mock('@inertiajs/react', () => ({
    router: {},
    Head: () => null,
    Link: ({ children, ...props }: React.ComponentProps<'a'>) => (
        <a {...props}>{children}</a>
    ),
}));

const invoice: InvoiceListItem = {
    id: 41,
    project_id: 4,
    purpose: 'First payment',
    amount: '1250.500',
    due_date: '2026-12-22',
    status: 'pending',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
    project: {
        id: 4,
        title: 'Website Redesign',
        client: { id: 7, name: 'Al-Madar Digital' },
    },
};

function render(data: InvoiceListItem[], props: Partial<InvoicesIndexProps>) {
    const invoices = {
        data,
        total: data.length,
        from: data.length ? 1 : null,
        to: data.length || null,
        current_page: 1,
        last_page: 1,
        next_page_url: null,
        prev_page_url: null,
    } as InvoicesIndexProps['invoices'];

    return renderToStaticMarkup(
        <InvoicesIndex
            invoices={invoices}
            filters={{ search: '', project_id: null, status: null }}
            statusCounts={{
                all: 18,
                draft: 2,
                pending: 5,
                paid: 8,
                overdue: 3,
            }}
            projects={[invoice.project]}
            {...props}
        />,
    );
}

describe('invoices list', () => {
    it('shows an invoice with its number, project, purpose, client, amount and due date', () => {
        const html = render([invoice], {});

        for (const text of [
            'INV-41',
            'Website Redesign',
            'First payment',
            'Al-Madar Digital',
            '1,250.500 د.ل',
            '2026-12-22',
        ]) {
            expect(html).toContain(text);
        }
    });

    it('has buttons that name the invoice, and a PDF link that downloads', () => {
        const html = render([invoice], {});

        expect(html).toMatch(
            /<a[^>]*href="\/invoices\/41\/pdf" download=""[^>]*aria-label="Download PDF of INV-41"/,
        );
        expect(html).toContain('aria-label="Change the status of INV-41"');
        expect(html).toContain('href="/invoices/41/edit"');
        expect(html).toContain('aria-label="Delete INV-41"');
    });

    it('counts the invoices of every status', () => {
        const chips = [
            ...render([invoice], {}).matchAll(
                /<button[^>]*role="radio"[^>]*>([^<]*)/g,
            ),
        ].map(([, text]) => text);

        expect(chips).toEqual([
            'All (18)',
            'Draft (2)',
            'Pending (5)',
            'Paid (8)',
            'Overdue (3)',
        ]);
    });

    it('asks for a first invoice, or for a project when there is none', () => {
        expect(render([], {})).toContain('href="/invoices/create"');

        const noProjects = render([], { projects: [] });

        expect(noProjects).toContain('href="/projects/create"');
        expect(noProjects).not.toContain('href="/invoices/create"');
    });

    it('keeps the filters on screen when nothing matches them', () => {
        const html = render([], {
            filters: { search: '', project_id: null, status: 'overdue' },
        });

        expect(html).toContain('No invoices found');
        expect(html).toContain('type="search"');
        expect(html).not.toContain('No invoices yet');
    });
});
