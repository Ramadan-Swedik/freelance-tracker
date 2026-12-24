import { Head, Link } from '@inertiajs/react';
import { FileDown, Plus, ReceiptText, SearchX } from 'lucide-react';
import { useRef, useState } from 'react';
import { AddProjectFirst } from '@/components/add-project-first';
import { FilterSelect } from '@/components/filter-select';
import { InvoiceStatusMenu } from '@/components/invoice-status-menu';
import { ListBody } from '@/components/list-body';
import { ListEmpty } from '@/components/list-empty';
import { ListPagination } from '@/components/list-pagination';
import { Money } from '@/components/money';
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
import { countOf, deleteWarning } from '@/lib/delete-warning';
import { dueNote, invoiceNumber, projectLabel } from '@/lib/invoice';
import { invoiceUrls } from '@/lib/invoice-urls';
import { create, destroy, edit, index } from '@/routes/invoices';
import type { InvoiceListItem, InvoicesIndexProps } from '@/types';

type Filters = InvoicesIndexProps['filters'];

const NO_FILTERS: Filters = { search: '', project_id: null, status: null };
const STATUSES = ['draft', 'pending', 'paid', 'overdue'] as const;

function listUrl({ search, project_id, status }: Filters) {
    const query = new URLSearchParams();

    if (search.trim()) {
        query.set('search', search.trim());
    }

    if (project_id !== null) {
        query.set('project_id', String(project_id));
    }

    if (status) {
        query.set('status', status);
    }

    return query.size ? `${index.url()}?${query}` : index.url();
}

export default function InvoicesIndex({
    invoices,
    filters: applied,
    statusCounts,
    projects,
}: InvoicesIndexProps) {
    // What the user picked. It can be ahead of `applied`, the filters of the rows on screen.
    const [filters, setFilters] = useState(applied);
    const { loading, failed, visit, visitAfterPause, retry } = useListVisit();
    const heading = useRef<HTMLHeadingElement>(null);

    const hasNoInvoices =
        invoices.total === 0 && listUrl(applied) === index.url();
    const isFiltering = listUrl(filters) !== index.url();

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

    // Under "Pending", an invoice marked as paid leaves the list, and its button with it.
    function afterStatusChange() {
        if (applied.status) {
            heading.current?.focus();
        }
    }

    const rows = {
        invoices: invoices.data,
        onDeleted: afterDelete,
        onStatusChanged: afterStatusChange,
    };

    return (
        <>
            <Head title="Invoices" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1
                        ref={heading}
                        tabIndex={-1}
                        className="text-xl font-semibold tracking-tight text-heading outline-none"
                    >
                        Invoices
                    </h1>
                    {!hasNoInvoices && <NewInvoiceButton label="New invoice" />}
                </div>

                {(!hasNoInvoices || isFiltering) && (
                    <div className="flex flex-col gap-4">
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <SearchField
                                label="Search invoices"
                                placeholder="Project, client or INV-41"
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
                                label="Project"
                                allLabel="All projects"
                                options={projects.map((project) => ({
                                    id: project.id,
                                    name: projectLabel(project),
                                }))}
                                value={filters.project_id}
                                onChange={(project_id) =>
                                    filterBy({ project_id })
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

                <ListBody
                    what="invoices"
                    found={countOf(invoices.total, 'invoice')}
                    loading={loading}
                    failed={failed}
                    onRetry={retry}
                >
                    {hasNoInvoices ? (
                        <NoInvoicesYet hasProjects={projects.length > 0} />
                    ) : invoices.data.length === 0 ? (
                        <ListEmpty
                            icon={SearchX}
                            title="No invoices found"
                            description={
                                listUrl(applied) === index.url()
                                    ? 'There are no invoices on this page.'
                                    : 'No invoice matches this search and these filters.'
                            }
                        >
                            <Button
                                variant="outline"
                                onClick={() => filterBy(NO_FILTERS)}
                            >
                                Show all invoices
                            </Button>
                        </ListEmpty>
                    ) : (
                        <>
                            <InvoicesTable {...rows} />
                            <InvoiceCards {...rows} />
                            <ListPagination
                                page={invoices}
                                label="Invoices pages"
                                onVisit={visit}
                            />
                        </>
                    )}
                </ListBody>
            </div>
        </>
    );
}

type InvoiceRowsProps = {
    invoices: InvoiceListItem[];
    onDeleted: () => void;
    onStatusChanged: () => void;
};

/** From 1280px up: with the sidebar open, these columns need that much. */
function InvoicesTable({
    invoices,
    onDeleted,
    onStatusChanged,
}: InvoiceRowsProps) {
    return (
        <Card className="hidden overflow-hidden py-0 xl:block">
            <Table>
                <TableHeader className="bg-muted">
                    <TableRow>
                        <TableHead className="px-4">Invoice</TableHead>
                        <TableHead className="px-4">Project</TableHead>
                        <TableHead className="px-4">Client</TableHead>
                        <TableHead className="px-4 text-right">
                            Amount
                        </TableHead>
                        <TableHead className="px-4">Due date</TableHead>
                        <TableHead className="px-4">Status</TableHead>
                        <TableHead className="px-4 text-right">
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {invoices.map((invoice) => (
                        <TableRow key={invoice.id}>
                            <TableCell className="px-4 py-3 font-medium tabular-nums">
                                {invoiceNumber(invoice.id)}
                            </TableCell>
                            <TableCell className="px-4 py-3 wrap-anywhere whitespace-normal">
                                {invoice.project.title}
                            </TableCell>
                            <TableCell className="px-4 py-3 wrap-anywhere whitespace-normal text-muted-foreground">
                                {invoice.project.client.name}
                            </TableCell>
                            <TableCell className="px-4 py-3 text-right font-medium">
                                <Money amount={invoice.amount} />
                            </TableCell>
                            <TableCell className="px-4 py-3">
                                <DueDate invoice={invoice} />
                            </TableCell>
                            <TableCell className="px-1 py-3">
                                <InvoiceStatusMenu
                                    invoice={invoice}
                                    onChanged={onStatusChanged}
                                />
                            </TableCell>
                            <TableCell className="px-4 py-3">
                                <InvoiceActions
                                    invoice={invoice}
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

/** Below 1280px, where a table would scroll sideways. */
function InvoiceCards({
    invoices,
    onDeleted,
    onStatusChanged,
}: InvoiceRowsProps) {
    return (
        <ul className="grid grid-cols-1 gap-3 lg:grid-cols-2 xl:hidden">
            {invoices.map((invoice) => (
                <li key={invoice.id}>
                    <Card className="h-full justify-between gap-4 p-4">
                        <div className="space-y-3 text-sm">
                            <div className="-mr-3 flex items-center justify-between gap-3">
                                <h2 className="text-base font-medium tabular-nums">
                                    {invoiceNumber(invoice.id)}
                                </h2>
                                <InvoiceStatusMenu
                                    invoice={invoice}
                                    onChanged={onStatusChanged}
                                />
                            </div>
                            <div className="space-y-1 wrap-anywhere">
                                <p>{invoice.project.title}</p>
                                <p className="text-muted-foreground">
                                    {invoice.project.client.name}
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-end justify-between gap-3 text-sm">
                            <div className="space-y-1">
                                <Money
                                    amount={invoice.amount}
                                    className="text-base font-medium"
                                />
                                <DueDate invoice={invoice} />
                            </div>
                            <InvoiceActions
                                invoice={invoice}
                                onDeleted={onDeleted}
                            />
                        </div>
                    </Card>
                </li>
            ))}
        </ul>
    );
}

function DueDate({ invoice }: { invoice: InvoiceListItem }) {
    const note = dueNote(invoice);

    return (
        <div className="tabular-nums">
            <time dateTime={invoice.due_date}>{invoice.due_date}</time>
            {note && <div className="text-muted-foreground">{note}</div>}
        </div>
    );
}

function InvoiceActions({
    invoice,
    onDeleted,
}: {
    invoice: InvoiceListItem;
    onDeleted: () => void;
}) {
    const number = invoiceNumber(invoice.id);

    return (
        <RowActions
            name={number}
            editUrl={edit.url(invoice.id)}
            deleteUrl={destroy.url(invoice.id)}
            warning={deleteWarning({})}
            onDeleted={onDeleted}
        >
            <Button asChild variant="outline" size="icon">
                {/* A file, not a page, so not a <Link>. `download` keeps the list open if it fails. */}
                <a
                    href={invoiceUrls.pdf(invoice.id)}
                    download
                    aria-label={`Download PDF of ${number}`}
                    title="Download PDF"
                >
                    <FileDown aria-hidden="true" />
                </a>
            </Button>
        </RowActions>
    );
}

function NewInvoiceButton({ label }: { label: string }) {
    return (
        <Button asChild>
            <Link href={create.url()}>
                <Plus aria-hidden="true" />
                {label}
            </Link>
        </Button>
    );
}

function NoInvoicesYet({ hasProjects }: { hasProjects: boolean }) {
    return hasProjects ? (
        <ListEmpty
            icon={ReceiptText}
            title="No invoices yet"
            description="Create your first invoice, then download it as a PDF for your client."
        >
            <NewInvoiceButton label="Create your first invoice" />
        </ListEmpty>
    ) : (
        <AddProjectFirst />
    );
}

InvoicesIndex.layout = {
    breadcrumbs: [{ title: 'Invoices', href: index() }],
};
