import type { Paginated } from './pagination';
import type { ClientOption, Project } from './projects';
import type { InvoiceStatus } from './status';

/*
 * Page contracts for invoices (FR4, FR6). Back end: #19, #20. Front end: #22.
 *
 * Routes: `Route::resource('invoices', InvoiceController::class)->except('show')`
 *   index   GET    /invoices?search=&project_id=&status=&page=  → page `invoices/index`
 *   create  GET    /invoices/create                             → page `invoices/create`
 *   store   POST   /invoices                                    → redirect to index
 *   edit    GET    /invoices/{invoice}/edit                     → page `invoices/edit`
 *   update  PUT    /invoices/{invoice}                          → redirect to index
 *   destroy DELETE /invoices/{invoice}                          → redirect to index
 * and two more, named `invoices.status` and `invoices.pdf`:
 *   PATCH /invoices/{invoice}/status with `InvoiceStatusForm`   → back(), so the filters stay
 *   GET   /invoices/{invoice}/pdf                               → downloads the PDF
 *
 * The PDF's name is the project, the purpose when there is one, and the number:
 * `Website Redesign - First payment - INV-41.pdf` (#51).
 *
 * The PDF is a file, not an Inertia page, so the button is a plain <a>, not a <Link>.
 *
 * Every write flashes a toast, as in clients.ts. Validation errors come back under the
 * `InvoiceForm` field names.
 */

/** A project in a picker or next to an invoice, shown as "Website Redesign — Al-Madar Digital". */
export type ProjectOption = Pick<Project, 'id' | 'title'> & {
    client: ClientOption;
};

/** An invoice as the pages receive it. Its number is "INV-" plus the id; there is no number column. */
export type Invoice = {
    id: number;
    project_id: number;
    /** What the invoice is for, "First payment", or null. */
    purpose: string | null;
    /** LYD with 3 decimals, "1250.500": cast `decimal:3`. Shown through `<Money>`. */
    amount: string;
    /** "2026-12-22": cast `date:Y-m-d`. A plain `date` cast would send a time and a time zone too. */
    due_date: string;
    status: InvoiceStatus;
    created_at: string;
    updated_at: string;
};

/** A row of the list. */
export type InvoiceListItem = Invoice & {
    project: ProjectOption;
};

/**
 * `invoices/index`: 10 invoices per page, newest first. The search matches the project's title, the
 * client's name or the invoice number ("INV-41" or "41").
 */
export type InvoicesIndexProps = {
    invoices: Paginated<InvoiceListItem>;
    /** The filters as the server applied them; '' or null when there is none. */
    filters: {
        search: string;
        project_id: number | null;
        status: InvoiceStatus | null;
    };
    /**
     * The numbers on the filter chips. They follow the search and the project filter but not the
     * status filter. Every status is present, 0 included.
     */
    statusCounts: Record<'all' | InvoiceStatus, number>;
    /** Every project of the freelancer, by title. An empty list makes the page ask for a project first. */
    projects: ProjectOption[];
};

/** `invoices/create`. An empty `projects` list makes the page ask for a project first. */
export type InvoicesCreateProps = {
    projects: ProjectOption[];
};

/** `invoices/edit`: the invoice being edited. */
export type InvoicesEditProps = {
    invoice: Invoice;
    projects: ProjectOption[];
};

/**
 * What the add and edit forms send. Rules (#19): project_id required and one of the freelancer's own
 * projects (null only while nothing is picked); purpose optional, at most 255 characters, and an empty
 * one is saved as null (#51); amount required, 0 to 999999999.999, at most 3
 * decimals, no thousands separators; due_date required, "2026-12-22"; status required, any of the four.
 *
 * The form offers Draft, Pending and Paid, and Overdue only when the invoice already is: the nightly
 * job (#23) sets it. The server still accepts all four, so an overdue invoice can be edited and saved.
 */
export type InvoiceForm = {
    project_id: number | null;
    purpose: string;
    amount: string;
    due_date: string;
    status: InvoiceStatus;
};

/** What changing the status by hand sends, for example Pending to Paid. */
export type InvoiceStatusForm = Pick<InvoiceForm, 'status'>;
