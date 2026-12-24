import { Head, Link } from '@inertiajs/react';
import { FolderKanban, Plus, SearchX, Users } from 'lucide-react';
import { useRef, useState } from 'react';
import { FilterSelect } from '@/components/filter-select';
import { ListEmpty } from '@/components/list-empty';
import { ListPagination } from '@/components/list-pagination';
import { LoadError } from '@/components/load-error';
import { ProjectStatusToggle } from '@/components/project-status-toggle';
import { RowActions } from '@/components/row-actions';
import { SearchField } from '@/components/search-field';
import { StatusFilter } from '@/components/status-filter';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useListVisit } from '@/hooks/use-list-visit';
import { clientUrls } from '@/lib/client-urls';
import { countOf, deleteWarning } from '@/lib/delete-warning';
import { projectUrls } from '@/lib/project-urls';
import { cn } from '@/lib/utils';
import type { ProjectListItem, ProjectsIndexProps } from '@/types';

type Filters = ProjectsIndexProps['filters'];

const NO_FILTERS: Filters = { search: '', client_id: null, status: null };
const STATUSES = ['active', 'completed'] as const;

function listUrl({ search, client_id, status }: Filters) {
    const query = new URLSearchParams();

    if (search.trim()) {
        query.set('search', search.trim());
    }

    if (client_id !== null) {
        query.set('client_id', String(client_id));
    }

    if (status) {
        query.set('status', status);
    }

    return query.size ? `${projectUrls.index}?${query}` : projectUrls.index;
}

export default function ProjectsIndex({
    projects,
    filters: applied,
    statusCounts,
    clients,
}: ProjectsIndexProps) {
    // What the user picked. It can be ahead of `applied`, the filters of the rows on screen.
    const [filters, setFilters] = useState(applied);
    const { loading, failed, visit, visitAfterPause, retry } = useListVisit();
    const heading = useRef<HTMLHeadingElement>(null);

    const hasNoProjects =
        projects.total === 0 && listUrl(applied) === projectUrls.index;
    const isFiltering = listUrl(filters) !== projectUrls.index;

    function filterBy(change: Partial<Filters>) {
        const next = { ...filters, ...change };

        setFilters(next);
        visit(listUrl(next), { replace: true });
    }

    // The server answers a delete with the full list, and the deleted row's button is gone.
    function afterDelete() {
        setFilters(NO_FILTERS);
        heading.current?.focus();
    }

    // Under "Active", a project marked as completed leaves the list, and its button with it.
    function afterStatusChange() {
        if (applied.status) {
            heading.current?.focus();
        }
    }

    const rows = {
        projects: projects.data,
        onDeleted: afterDelete,
        onStatusChanged: afterStatusChange,
    };

    return (
        <>
            <Head title="Projects" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1
                        ref={heading}
                        tabIndex={-1}
                        className="text-xl font-semibold tracking-tight text-heading outline-none"
                    >
                        Projects
                    </h1>
                    {!hasNoProjects && <NewProjectButton label="New project" />}
                </div>

                {(!hasNoProjects || isFiltering) && (
                    <div className="flex flex-col gap-4">
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <SearchField
                                label="Search projects"
                                placeholder="Project or client"
                                value={filters.search}
                                loading={loading}
                                onChange={(search) => {
                                    const next = { ...filters, search };

                                    setFilters(next);
                                    visitAfterPause(listUrl(next));
                                }}
                                onSubmit={() => filterBy({})}
                            />
                            <FilterSelect
                                label="Client"
                                allLabel="All clients"
                                options={clients}
                                value={filters.client_id}
                                onChange={(client_id) =>
                                    filterBy({ client_id })
                                }
                            />
                        </div>
                        <StatusFilter
                            label="Status"
                            statuses={STATUSES}
                            counts={statusCounts}
                            value={filters.status}
                            onChange={(status) => filterBy({ status })}
                        />
                    </div>
                )}

                <p role="status" className="sr-only">
                    {!loading &&
                        !failed &&
                        `${countOf(projects.total, 'project')} found`}
                </p>

                {failed ? (
                    <LoadError
                        what="projects"
                        retrying={loading}
                        onRetry={retry}
                    />
                ) : (
                    <div
                        aria-busy={loading}
                        className={cn(
                            'flex flex-col gap-4 transition-opacity',
                            loading && 'opacity-60',
                        )}
                    >
                        {hasNoProjects ? (
                            <NoProjectsYet hasClients={clients.length > 0} />
                        ) : projects.data.length === 0 ? (
                            <ListEmpty
                                icon={SearchX}
                                title="No projects found"
                                description={
                                    listUrl(applied) === projectUrls.index
                                        ? 'There are no projects on this page.'
                                        : 'No project matches this search and these filters.'
                                }
                            >
                                <Button
                                    variant="outline"
                                    onClick={() => filterBy(NO_FILTERS)}
                                >
                                    Show all projects
                                </Button>
                            </ListEmpty>
                        ) : (
                            <>
                                <ProjectsTable {...rows} />
                                <ProjectCards {...rows} />
                                <ListPagination
                                    page={projects}
                                    label="Projects pages"
                                    onVisit={visit}
                                />
                            </>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

type ProjectRowsProps = {
    projects: ProjectListItem[];
    onDeleted: () => void;
    onStatusChanged: () => void;
};

/** From 768px up. */
function ProjectsTable({
    projects,
    onDeleted,
    onStatusChanged,
}: ProjectRowsProps) {
    return (
        <Card className="hidden overflow-hidden py-0 md:block">
            <Table>
                <TableHeader className="bg-muted">
                    <TableRow>
                        <TableHead className="px-4">Title</TableHead>
                        <TableHead className="px-4">Client</TableHead>
                        <TableHead className="px-4">Status</TableHead>
                        <TableHead className="px-4 text-right">
                            Invoices
                        </TableHead>
                        <TableHead className="px-4 text-right">
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {projects.map((project) => (
                        <TableRow key={project.id}>
                            <TableCell className="px-4 py-3 font-medium wrap-anywhere whitespace-normal">
                                {project.title}
                            </TableCell>
                            <TableCell className="px-4 py-3 wrap-anywhere whitespace-normal text-muted-foreground">
                                {project.client.name}
                            </TableCell>
                            <TableCell className="px-1 py-3">
                                <ProjectStatusToggle
                                    project={project}
                                    onChanged={onStatusChanged}
                                />
                            </TableCell>
                            <TableCell className="px-4 py-3 text-right tabular-nums">
                                {project.invoices_count}
                            </TableCell>
                            <TableCell className="px-4 py-3 text-right">
                                <ProjectActions
                                    project={project}
                                    onDeleted={onDeleted}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </Card>
    );
}

/** Below 768px, where a table would scroll sideways. */
function ProjectCards({
    projects,
    onDeleted,
    onStatusChanged,
}: ProjectRowsProps) {
    return (
        <ul className="flex flex-col gap-3 md:hidden">
            {projects.map((project) => (
                <li key={project.id}>
                    <Card className="gap-3 p-4">
                        <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0 space-y-1 text-sm wrap-anywhere">
                                <h2 className="text-base font-medium">
                                    {project.title}
                                </h2>
                                <p>{project.client.name}</p>
                                <p className="text-muted-foreground">
                                    {countOf(project.invoices_count, 'invoice')}
                                </p>
                            </div>
                            <ProjectActions
                                project={project}
                                onDeleted={onDeleted}
                            />
                        </div>
                        <div className="-ml-3">
                            <ProjectStatusToggle
                                project={project}
                                onChanged={onStatusChanged}
                            />
                        </div>
                    </Card>
                </li>
            ))}
        </ul>
    );
}

function ProjectActions({
    project,
    onDeleted,
}: {
    project: ProjectListItem;
    onDeleted: () => void;
}) {
    return (
        <RowActions
            name={project.title}
            editUrl={projectUrls.edit(project.id)}
            deleteUrl={projectUrls.destroy(project.id)}
            warning={deleteWarning({ invoice: project.invoices_count })}
            onDeleted={onDeleted}
        />
    );
}

function NewProjectButton({ label }: { label: string }) {
    return (
        <Button asChild>
            <Link href={projectUrls.create}>
                <Plus aria-hidden="true" />
                {label}
            </Link>
        </Button>
    );
}

/** A project belongs to a client, so without clients the next step is to add one. */
function NoProjectsYet({ hasClients }: { hasClients: boolean }) {
    return hasClients ? (
        <ListEmpty
            icon={FolderKanban}
            title="No projects yet"
            description="Add your first project, then create invoices for it."
        >
            <NewProjectButton label="Add your first project" />
        </ListEmpty>
    ) : (
        <ListEmpty
            icon={Users}
            title="Add a client first"
            description="Every project belongs to a client, and you have no clients yet."
        >
            <Button asChild>
                <Link href={clientUrls.create}>
                    <Plus aria-hidden="true" />
                    Add your first client
                </Link>
            </Button>
        </ListEmpty>
    );
}

ProjectsIndex.layout = {
    breadcrumbs: [{ title: 'Projects', href: projectUrls.index }],
};
