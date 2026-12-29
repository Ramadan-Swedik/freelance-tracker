import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { Invoice, ProjectOption } from '@/types';
import InvoicesCreate from './create';
import InvoicesEdit from './edit';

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
        <form data-to={`${method} ${action}`}>
            {children({ processing: false, errors: form.errors })}
        </form>
    ),
}));

const projects: ProjectOption[] = [
    {
        id: 4,
        title: 'Website Redesign',
        client: { id: 7, name: 'Al-Madar Digital' },
    },
];

const invoice: Invoice = {
    id: 41,
    project_id: 4,
    purpose: 'First payment',
    amount: '1250.500',
    due_date: '2026-12-22',
    status: 'pending',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
};

describe('invoice form', () => {
    beforeEach(() => {
        form.errors = {};
    });

    it('adds a new invoice, with a project to choose', () => {
        const html = renderToStaticMarkup(
            <InvoicesCreate projects={projects} />,
        );

        expect(html).toContain('data-to="post /invoices"');
        expect(html).toContain('Choose a project');
        expect(html).toContain('Add invoice');
    });

    it('asks for a project first when there is none, instead of a form', () => {
        const html = renderToStaticMarkup(<InvoicesCreate projects={[]} />);

        expect(html).toContain('href="/projects/create"');
        expect(html).not.toContain('<form');
    });

    it('edits an invoice from a form filled with its details', () => {
        const html = renderToStaticMarkup(
            <InvoicesEdit invoice={invoice} projects={projects} />,
        );

        expect(html).toContain('data-to="put /invoices/41"');
        expect(html).toContain('INV-41');
        expect(html).toContain('value="First payment"');
        expect(html).toContain('value="1250.500"');
        expect(html).toContain('value="2026-12-22"');
        expect(html).not.toContain('Choose a project');
    });

    it('has an optional purpose that is empty when the invoice has none', () => {
        const html = renderToStaticMarkup(
            <InvoicesEdit
                invoice={{ ...invoice, purpose: null }}
                projects={projects}
            />,
        );
        const [box] = html.match(/<input[^>]*id="purpose"[^>]*>/)!;

        expect(box).toMatch(/maxlength="255"/i);
        expect(box).not.toMatch(/required|value=/);
    });

    it('keeps the year of the due date to 4 digits', () => {
        const html = renderToStaticMarkup(
            <InvoicesCreate projects={projects} />,
        );

        expect(html).toMatch(
            /<input(?=[^>]*id="due_date")[^>]*max="9999-12-31"/,
        );
    });

    it('says under the status that old drafts are deleted', () => {
        const html = renderToStaticMarkup(
            <InvoicesCreate projects={projects} />,
        );

        expect(html).toMatch(
            /<button[^>]*id="status"[^>]*aria-describedby="status-hint"/,
        );
        expect(html).toMatch(
            /<p id="status-hint"[^>]*>A draft not changed for 30 days is deleted\./,
        );
    });

    it('ties the hint and the server error to the amount', () => {
        form.errors = { amount: 'Enter an amount.' };

        const html = renderToStaticMarkup(
            <InvoicesCreate projects={projects} />,
        );

        expect(html).toMatch(
            /<input[^>]*id="amount"[^>]*aria-describedby="amount-hint amount-error"/,
        );
        expect(html).toMatch(/<p id="amount-hint"/);
        expect(html).toMatch(/<p id="amount-error"[^>]*>Enter an amount\.</);
    });
});
