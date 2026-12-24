import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it, vi } from 'vitest';
import type { ProjectListItem, ProjectsIndexProps } from '@/types';
import ProjectsIndex from './index';

// <Head> needs a running Inertia app; the rest of the page does not.
vi.mock('@inertiajs/react', () => ({
    router: {},
    Head: () => null,
    Link: ({ children, ...props }: React.ComponentProps<'a'>) => (
        <a {...props}>{children}</a>
    ),
}));

const project: ProjectListItem = {
    id: 4,
    client_id: 7,
    title: 'Website Redesign',
    description: null,
    status: 'active',
    created_at: '2026-12-01T00:00:00.000000Z',
    updated_at: '2026-12-01T00:00:00.000000Z',
    client: { id: 7, name: 'Al-Madar Digital' },
    invoices_count: 2,
};

function render(data: ProjectListItem[], props: Partial<ProjectsIndexProps>) {
    const projects = {
        data,
        total: data.length,
        from: data.length ? 1 : null,
        to: data.length || null,
        current_page: 1,
        last_page: 1,
        next_page_url: null,
        prev_page_url: null,
    } as ProjectsIndexProps['projects'];

    return renderToStaticMarkup(
        <ProjectsIndex
            projects={projects}
            filters={{ search: '', client_id: null, status: null }}
            statusCounts={{ all: 12, active: 8, completed: 4 }}
            clients={[project.client]}
            {...props}
        />,
    );
}

describe('projects list', () => {
    it('shows a project with its client, and buttons that name it', () => {
        const html = render([project], {});

        expect(html).toContain('Website Redesign');
        expect(html).toContain('Al-Madar Digital');
        expect(html).toContain(
            'aria-label="Active. Mark Website Redesign as completed"',
        );
        expect(html).toContain('href="/projects/4/edit"');
        expect(html).toContain('aria-label="Delete Website Redesign"');
    });

    it('offers to make a completed project active again', () => {
        expect(render([{ ...project, status: 'completed' }], {})).toContain(
            'aria-label="Completed. Mark Website Redesign as active"',
        );
    });

    it('counts the projects of every status, and marks the chosen one', () => {
        const html = render([project], {
            filters: { search: '', client_id: null, status: 'active' },
        });
        const chips = [
            ...html.matchAll(/<button[^>]*role="radio"[^>]*>[^<]*/g),
        ].map(([chip]) => [
            chip.replace(/<[^>]*>/, ''),
            chip.includes('aria-checked="true"'),
        ]);

        expect(chips).toEqual([
            ['All (12)', false],
            ['Active (8)', true],
            ['Completed (4)', false],
        ]);
    });

    it('asks for a first project, or for a client when there is none', () => {
        expect(render([], {})).toContain('href="/projects/create"');

        const noClients = render([], { clients: [] });

        expect(noClients).toContain('Add a client first');
        expect(noClients).toContain('href="/clients/create"');
        expect(noClients).not.toContain('href="/projects/create"');
    });

    it('keeps the filters on screen when nothing matches them', () => {
        const html = render([], {
            filters: { search: '', client_id: 7, status: null },
        });

        expect(html).toContain('No projects found');
        expect(html).toContain('type="search"');
        expect(html).not.toContain('No projects yet');
    });
});
