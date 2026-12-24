import { renderToStaticMarkup } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { Project } from '@/types';
import ProjectsCreate from './create';
import ProjectsEdit from './edit';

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

const clients = [{ id: 7, name: 'Al-Madar Digital' }];

const project: Project = {
    id: 4,
    client_id: 7,
    title: 'Website Redesign',
    description: 'Arabic and English',
    status: 'active',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
};

describe('project form', () => {
    beforeEach(() => {
        form.errors = {};
    });

    it('adds a new project, with a client to choose', () => {
        const html = renderToStaticMarkup(<ProjectsCreate clients={clients} />);

        expect(html).toContain('data-to="post /projects"');
        expect(html).toContain('Choose a client');
        expect(html).toContain('Add project');
    });

    it('asks for a client first when there is none, instead of a form', () => {
        const html = renderToStaticMarkup(<ProjectsCreate clients={[]} />);

        expect(html).toContain('href="/clients/create"');
        expect(html).not.toContain('<form');
    });

    it('edits a project from a form filled with its details', () => {
        const html = renderToStaticMarkup(
            <ProjectsEdit project={project} clients={clients} />,
        );

        expect(html).toContain('data-to="put /projects/4"');
        expect(html).toContain('value="Website Redesign"');
        expect(html).toContain('Arabic and English</textarea>');
        expect(html).not.toContain('Choose a client');
    });

    it('ties a server error to the client picker', () => {
        form.errors = { client_id: 'Choose a client.' };

        const html = renderToStaticMarkup(<ProjectsCreate clients={clients} />);

        expect(html).toMatch(
            /<button[^>]*id="client_id"[^>]*aria-invalid="true"[^>]*aria-describedby="client_id-error"/,
        );
        expect(html).toMatch(/<p id="client_id-error"[^>]*>Choose a client\.</);
    });
});
