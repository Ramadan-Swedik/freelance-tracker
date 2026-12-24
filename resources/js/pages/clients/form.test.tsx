import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { Client } from '@/types';
import ClientsCreate from './create';
import ClientsEdit from './edit';

const form = vi.hoisted(() => ({ errors: {} as Record<string, string> }));

// <Form> needs a running Inertia app: this stands in for it, with the server's errors set by a test.
vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, ...props }: React.ComponentProps<'a'>) => (
        <a {...props}>{children}</a>
    ),
    Form: ({
        action,
        method,
        children,
    }: {
        action: string;
        method: string;
        children: (state: object) => React.ReactNode;
    }) => (
        <form action={action} data-method={method}>
            {children({ processing: false, errors: form.errors })}
        </form>
    ),
}));

const client: Client = {
    id: 7,
    name: 'Al-Madar Digital',
    email: null,
    phone: '+218 91 340 8821',
    company: 'Al-Madar Holding',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
};

describe('client form', () => {
    beforeEach(() => {
        form.errors = {};
    });

    it('adds a new client from an empty form', () => {
        const html = renderToStaticMarkup(<ClientsCreate />);

        expect(html).toContain('data-method="post" action="/clients"');
        expect(html).toContain('Add client');
        expect(html).not.toContain('aria-invalid="true"');
    });

    it('edits a client from a form filled with their details', () => {
        const html = renderToStaticMarkup(<ClientsEdit client={client} />);

        expect(html).toContain('data-method="put" action="/clients/7"');
        expect(html).toContain('value="Al-Madar Digital"');
        expect(html).toContain('value="Al-Madar Holding"');
        expect(html).toContain('value="+218 91 340 8821"');
        expect(html).toContain('Save changes');
    });

    it('ties a server error to its own field only', () => {
        form.errors = { email: 'The email has already been taken.' };

        const html = renderToStaticMarkup(<ClientsCreate />);

        expect(html).toMatch(
            /<input[^>]*id="email"[^>]*aria-invalid="true"[^>]*aria-describedby="email-error"/,
        );
        expect(html).toMatch(
            /<p id="email-error"[^>]*>The email has already been taken\./,
        );
        expect(html.match(/aria-invalid="true"/g)).toHaveLength(1);
    });
});
