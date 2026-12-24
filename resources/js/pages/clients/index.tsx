import { Head, Link } from '@inertiajs/react';
import { Plus, SearchX, Users } from 'lucide-react';
import { useRef, useState } from 'react';
import { ListEmpty } from '@/components/list-empty';
import { ListPagination } from '@/components/list-pagination';
import { LoadError } from '@/components/load-error';
import { RowActions } from '@/components/row-actions';
import { SearchField } from '@/components/search-field';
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
import { cn } from '@/lib/utils';
import type { ClientListItem, ClientsIndexProps } from '@/types';

function searchUrl(search: string) {
    const text = search.trim();

    return text
        ? `${clientUrls.index}?${new URLSearchParams({ search: text })}`
        : clientUrls.index;
}

export default function ClientsIndex({ clients, filters }: ClientsIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const { loading, failed, visit, visitAfterPause, retry } = useListVisit();
    const isNewFreelancer = clients.total === 0 && filters.search === '';

    const heading = useRef<HTMLHeadingElement>(null);

    // The server answers a delete with the full list, and the deleted row's button is gone.
    function afterDelete() {
        setSearch('');
        heading.current?.focus();
    }

    function clearSearch() {
        setSearch('');
        visit(clientUrls.index, { replace: true });
    }

    return (
        <>
            <Head title="Clients" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1
                        ref={heading}
                        tabIndex={-1}
                        className="text-xl font-semibold tracking-tight text-heading outline-none"
                    >
                        Clients
                    </h1>
                    {!isNewFreelancer && <NewClientButton label="New client" />}
                </div>

                {(!isNewFreelancer || search !== '') && (
                    <SearchField
                        label="Search clients"
                        placeholder="Name, email or phone"
                        value={search}
                        loading={loading}
                        onChange={(value) => {
                            setSearch(value);
                            visitAfterPause(searchUrl(value));
                        }}
                        onSubmit={() =>
                            visit(searchUrl(search), { replace: true })
                        }
                    />
                )}

                <p role="status" className="sr-only">
                    {!loading && !failed && `${clients.total} clients found`}
                </p>

                {failed ? (
                    <LoadError
                        what="clients"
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
                        {isNewFreelancer ? (
                            <NoClientsYet />
                        ) : clients.data.length === 0 ? (
                            <NothingFound
                                search={filters.search}
                                onClear={clearSearch}
                            />
                        ) : (
                            <>
                                <ClientsTable
                                    clients={clients.data}
                                    onDeleted={afterDelete}
                                />
                                <ClientCards
                                    clients={clients.data}
                                    onDeleted={afterDelete}
                                />
                                <ListPagination
                                    page={clients}
                                    label="Clients pages"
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

type ClientRowsProps = {
    clients: ClientListItem[];
    onDeleted: () => void;
};

/** From 768px up. */
function ClientsTable({ clients, onDeleted }: ClientRowsProps) {
    return (
        <Card className="hidden overflow-hidden py-0 md:block">
            <Table>
                <TableHeader className="bg-muted">
                    <TableRow>
                        <TableHead className="px-4">Name</TableHead>
                        <TableHead className="px-4">Email</TableHead>
                        <TableHead className="px-4">Phone</TableHead>
                        <TableHead className="px-4 text-right">
                            Projects
                        </TableHead>
                        <TableHead className="px-4 text-right">
                            Actions
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {clients.map((client) => (
                        <TableRow key={client.id}>
                            <TableCell className="px-4 py-3 wrap-anywhere whitespace-normal">
                                <div className="font-medium">{client.name}</div>
                                {client.company && (
                                    <div className="text-muted-foreground">
                                        {client.company}
                                    </div>
                                )}
                            </TableCell>
                            <TableCell className="px-4 py-3 wrap-anywhere whitespace-normal text-muted-foreground">
                                <OrNone value={client.email} />
                            </TableCell>
                            <TableCell className="px-4 py-3 tabular-nums">
                                <OrNone value={client.phone} />
                            </TableCell>
                            <TableCell className="px-4 py-3 text-right tabular-nums">
                                {client.projects_count}
                            </TableCell>
                            <TableCell className="px-4 py-3 text-right">
                                <ClientActions
                                    client={client}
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
function ClientCards({ clients, onDeleted }: ClientRowsProps) {
    return (
        <ul className="flex flex-col gap-3 md:hidden">
            {clients.map((client) => (
                <li key={client.id}>
                    <Card className="flex-row items-start justify-between gap-3 p-4">
                        <div className="min-w-0 space-y-1 text-sm wrap-anywhere">
                            <h2 className="text-base font-medium">
                                {client.name}
                            </h2>
                            {client.company && <p>{client.company}</p>}
                            {client.email && (
                                <p className="text-muted-foreground">
                                    {client.email}
                                </p>
                            )}
                            {client.phone && (
                                <p className="tabular-nums">{client.phone}</p>
                            )}
                            <p className="text-muted-foreground">
                                {countOf(client.projects_count, 'project')}
                            </p>
                        </div>
                        <ClientActions client={client} onDeleted={onDeleted} />
                    </Card>
                </li>
            ))}
        </ul>
    );
}

function OrNone({ value }: { value: string | null }) {
    return (
        value ?? (
            <>
                <span aria-hidden="true">—</span>
                <span className="sr-only">None</span>
            </>
        )
    );
}

function ClientActions({
    client,
    onDeleted,
}: {
    client: ClientListItem;
    onDeleted: () => void;
}) {
    return (
        <RowActions
            name={client.name}
            editUrl={clientUrls.edit(client.id)}
            deleteUrl={clientUrls.destroy(client.id)}
            warning={deleteWarning({
                project: client.projects_count,
                invoice: client.invoices_count,
            })}
            onDeleted={onDeleted}
        />
    );
}

function NewClientButton({ label }: { label: string }) {
    return (
        <Button asChild>
            <Link href={clientUrls.create}>
                <Plus aria-hidden="true" />
                {label}
            </Link>
        </Button>
    );
}

function NoClientsYet() {
    return (
        <ListEmpty
            icon={Users}
            title="No clients yet"
            description="Add your first client, then create projects and invoices for them."
        >
            <NewClientButton label="Add your first client" />
        </ListEmpty>
    );
}

function NothingFound({
    search,
    onClear,
}: {
    search: string;
    onClear: () => void;
}) {
    return (
        <ListEmpty
            icon={SearchX}
            title="No clients found"
            description={
                search
                    ? `No name, email or phone matches “${search}”.`
                    : 'There are no clients on this page.'
            }
        >
            <Button variant="outline" onClick={onClear}>
                Show all clients
            </Button>
        </ListEmpty>
    );
}

ClientsIndex.layout = {
    breadcrumbs: [{ title: 'Clients', href: clientUrls.index }],
};
