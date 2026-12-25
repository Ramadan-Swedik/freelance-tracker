import type { Client } from './clients';
import type { Paginated } from './pagination';
import type { ProjectStatus } from './status';

/*
 * Page contracts for projects (FR3). Back end: #18. Front end: #21.
 *
 * Routes: `Route::resource('projects', ProjectController::class)->except('show')`
 *   index   GET    /projects?search=&client_id=&status=&page=   → page `projects/index`
 *   create  GET    /projects/create                             → page `projects/create`
 *   store   POST   /projects                                    → redirect to index
 *   edit    GET    /projects/{project}/edit                     → page `projects/edit`
 *   update  PUT    /projects/{project}                          → redirect to index
 *   destroy DELETE /projects/{project}                          → redirect to index
 * and the one-click toggle, named `projects.status`:
 *   PATCH /projects/{project}/status with `ProjectStatusForm`   → back(), so the filters stay
 *
 * Every write flashes a toast, as in clients.ts. Validation errors come back under the
 * `ProjectForm` field names.
 */

/** A client in a picker or next to a project: `with('client:id,name')`. */
export type ClientOption = Pick<Client, 'id' | 'name'>;

/** A project as the pages receive it. */
export type Project = {
    id: number;
    client_id: number;
    title: string;
    description: string | null;
    status: ProjectStatus;
    created_at: string;
    updated_at: string;
};

/** A row of the list. The count also feeds the delete warning: "This also deletes its 2 invoices." */
export type ProjectListItem = Project & {
    client: ClientOption;
    invoices_count: number;
};

/** `projects/index`: 10 projects per page, newest first. The search matches the title or the client's name. */
export type ProjectsIndexProps = {
    projects: Paginated<ProjectListItem>;
    /** The filters as the server applied them; '' or null when there is none. */
    filters: {
        search: string;
        client_id: number | null;
        status: ProjectStatus | null;
    };
    /**
     * The numbers on the filter chips: "All (12)", "Active (8)", "Completed (4)". They follow the
     * search and the client filter but not the status filter. Every status is present, 0 included.
     */
    statusCounts: Record<'all' | ProjectStatus, number>;
    /** Every client of the freelancer, by name. An empty list makes the page ask for a client first. */
    clients: ClientOption[];
};

/** `projects/create`. An empty `clients` list makes the page ask for a client first. */
export type ProjectsCreateProps = {
    clients: ClientOption[];
};

/** `projects/edit`: the project being edited. */
export type ProjectsEditProps = {
    project: Project;
    clients: ClientOption[];
};

/**
 * What the add and edit forms send. Rules (#18): client_id required and one of the freelancer's own
 * clients (null only while nothing is picked); title required, max 255; description optional, ''
 * is stored as null; status required.
 */
export type ProjectForm = {
    client_id: number | null;
    title: string;
    description: string;
    status: ProjectStatus;
};

/** What the toggle sends: the status it should become, so a double click cannot flip it back. */
export type ProjectStatusForm = Pick<ProjectForm, 'status'>;
