import type { Paginated } from './pagination';

/*
 * Page contracts for clients (FR2). Back end: #13. Front end: #16.
 *
 * Routes: `Route::resource('clients', ClientController::class)->except('show')`
 *   index   GET    /clients?search=&page=   → page `clients/index`
 *   create  GET    /clients/create          → page `clients/create`
 *   store   POST   /clients                 → redirect to index
 *   edit    GET    /clients/{client}/edit   → page `clients/edit`
 *   update  PUT    /clients/{client}        → redirect to index
 *   destroy DELETE /clients/{client}        → redirect to index
 *
 * After store, update and destroy, the controller flashes a toast the way the settings pages do:
 *   Inertia::flash('toast', ['type' => 'success', 'message' => 'Client added.']);
 * Validation errors come back under the `ClientForm` field names.
 */

/** A client as the pages receive it. Only these fields: no `user_id`. */
export type Client = {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    company: string | null;
    created_at: string;
    updated_at: string;
};

/** A row of the list. The counts feed the delete warning: "This also deletes its 3 projects and 5 invoices." */
export type ClientListItem = Client & {
    projects_count: number;
    invoices_count: number;
};

/** `clients/index`: 10 clients per page, newest first, filtered by name, email or phone. */
export type ClientsIndexProps = {
    clients: Paginated<ClientListItem>;
    /** The search as the server applied it; '' when there is none. */
    filters: { search: string };
};

/** `clients/create`: the form starts empty, so the page needs no props. */
export type ClientsCreateProps = Record<string, never>;

/** `clients/edit`: the client being edited. */
export type ClientsEditProps = {
    client: Client;
};

/**
 * What the add and edit forms send. Empty optional fields are sent as '' and Laravel stores them
 * as null (ConvertEmptyStringsToNull). Rules (#13): name required, max 255; email optional, valid,
 * unique for this freelancer only; phone and company optional, max 255.
 */
export type ClientForm = {
    name: string;
    email: string;
    phone: string;
    company: string;
};
