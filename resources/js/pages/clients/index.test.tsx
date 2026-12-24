import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import type { ClientListItem, ClientsIndexProps } from '@/types';
import ClientsIndex from './index';

// <Head> needs a running Inertia app; the rest of the page does not.
vi.mock('@inertiajs/react', () => ({
    router: {},
    Head: () => null,
    Link: ({ children, ...props }: React.ComponentProps<'a'>) => (
        <a {...props}>{children}</a>
    ),
}));

const client: ClientListItem = {
    id: 7,
    name: 'Al-Madar Digital',
    email: null,
    phone: '+218 91 340 8821',
    company: 'Al-Madar Holding',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
    projects_count: 3,
    invoices_count: 5,
};

function render(data: ClientListItem[], total: number, search = '') {
    const clients = {
        data,
        total,
        from: data.length ? 1 : null,
        to: data.length || null,
        current_page: 1,
        last_page: Math.max(1, Math.ceil(total / 10)),
        next_page_url: total > 10 ? '/clients?page=2' : null,
        prev_page_url: null,
    } as ClientsIndexProps['clients'];

    return renderToStaticMarkup(
        <ClientsIndex clients={clients} filters={{ search }} />,
    );
}

describe('clients list', () => {
    it('shows a client with edit and delete buttons that name them', () => {
        const html = render([client], 1);

        expect(html).toContain('Al-Madar Digital');
        expect(html).toContain('Al-Madar Holding');
        expect(html).toContain('+218 91 340 8821');
        expect(html).toMatch(
            /href="\/clients\/7\/edit" aria-label="Edit Al-Madar Digital"/,
        );
        expect(html).toContain('aria-label="Delete Al-Madar Digital"');
    });

    it('tells screen readers how many clients were found', () => {
        expect(render([client], 1)).toContain('>1 client found<');
        expect(render([client], 14)).toContain('>14 clients found<');
    });

    it('shows page buttons only when there is more than one page', () => {
        expect(render([client], 14)).toContain('Next');
        expect(render([client], 1)).not.toContain('Next');
    });

    it('invites a new freelancer to add a client, without a search box', () => {
        const html = render([], 0);

        expect(html).toContain('No clients yet');
        expect(html).toContain('href="/clients/create"');
        expect(html).not.toContain('type="search"');
    });

    it('says what was searched when nothing matches, and keeps the search box', () => {
        const html = render([], 0, 'zzz');

        expect(html).toContain('matches “zzz”');
        expect(html).toContain('type="search"');
        expect(html).not.toContain('No clients yet');
    });
});
