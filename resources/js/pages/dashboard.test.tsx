import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import type { DashboardProps } from '@/types';
import Dashboard from './dashboard';

// <Head> needs a running Inertia app; the rest of the page does not.
vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    Head: () => null,
    Link: ({ href, children }: { href: string; children: React.ReactNode }) => (
        <a href={href}>{children}</a>
    ),
}));

const props: DashboardProps = {
    totalClients: 3,
    overdueSum: '0.000',
    activeProjects: 2,
    invoicesByStatus: {
        draft: { count: 0, sum: '0.000' },
        pending: { count: 1, sum: '750.000' },
        paid: { count: 12, sum: '9800.250' },
        overdue: { count: 0, sum: '0.000' },
    },
    dueSoon: [
        {
            id: 41,
            project_id: 4,
            purpose: null,
            amount: '750.000',
            due_date: '2026-12-28',
            status: 'pending',
            created_at: '2026-12-01T00:00:00.000000Z',
            updated_at: '2026-12-01T00:00:00.000000Z',
            project: {
                id: 4,
                title: 'Website Redesign',
                client: { id: 7, name: 'Al-Madar Digital' },
            },
        },
    ],
};

const render = (change: Partial<DashboardProps> = {}) =>
    renderToStaticMarkup(<Dashboard {...props} {...change} />);

describe('dashboard page', () => {
    it('shows the client count, the active projects and the overdue sum in LYD', () => {
        const html = render({
            totalClients: 1234,
            activeProjects: 56,
            overdueSum: '1250.500',
        });

        expect(html).toContain('>1,234<');
        expect(html).toContain('>56<');
        expect(html).toContain('>1,250.500 د.ل<');
    });

    it('offers to add the first client only when there are none, instead of empty lists', () => {
        const html = render({ totalClients: 0 });

        expect(html).toContain('href="/clients/create"');
        expect(html).not.toContain('Due soon');
        expect(render()).not.toContain('/clients/create');
    });

    it('turns the overdue sum red only when something is overdue', () => {
        expect(render({ overdueSum: '0.125' })).toContain(
            'text-destructive-foreground',
        );
        expect(render()).not.toContain('text-destructive-foreground');
    });

    it('shows the count and sum of every status, linked to the filtered list', () => {
        const html = render();

        for (const status of ['draft', 'pending', 'paid', 'overdue']) {
            expect(html).toContain(`href="/invoices?status=${status}"`);
        }

        expect(html).toContain('>12 invoices<');
        expect(html).toContain('>9,800.250 د.ل<');
    });

    it('lists the invoices due soon, linked to their edit page', () => {
        const html = render();

        expect(html).toContain('href="/invoices/41/edit"');
        expect(html).toContain('Website Redesign');
        expect(html).toContain('Al-Madar Digital');
        expect(html).toContain('dateTime="2026-12-28"');
    });

    it('says so when no invoice is due soon', () => {
        expect(render({ dueSoon: [] })).toContain(
            'No pending invoices are due.',
        );
    });
});
