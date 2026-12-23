import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import Dashboard from './dashboard';

// <Head> needs a running Inertia app; the rest of the page does not.
vi.mock('@inertiajs/react', async (original) => ({
    ...(await original<typeof import('@inertiajs/react')>()),
    Head: () => null,
    Link: ({ href, children }: { href: string; children: React.ReactNode }) => (
        <a href={href}>{children}</a>
    ),
}));

const render = (totalClients: number, overdueSum: string) =>
    renderToStaticMarkup(
        <Dashboard totalClients={totalClients} overdueSum={overdueSum} />,
    );

describe('dashboard page', () => {
    it('shows the client count and the overdue sum in LYD', () => {
        const html = render(1234, '1250.500');

        expect(html).toContain('>1,234<');
        expect(html).toContain('>1,250.500 د.ل<');
    });

    it('offers to add the first client only when there are none', () => {
        expect(render(0, '0.000')).toContain('href="/clients/create"');
        expect(render(1, '0.000')).not.toContain('/clients/create');
    });

    it('turns the overdue sum red only when something is overdue', () => {
        expect(render(3, '0.125')).toContain('text-destructive-foreground');
        expect(render(3, '0.000')).not.toContain('text-destructive-foreground');
    });
});
