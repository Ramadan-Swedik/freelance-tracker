import { Head, Link } from '@inertiajs/react';
import { FolderKanban, ReceiptText, UserPlus, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { DueDate } from '@/components/due-date';
import { Money } from '@/components/money';
import { StatusBadge } from '@/components/status-badge';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { countOf } from '@/lib/delete-warning';
import { INVOICE_STATUSES, invoiceNumber } from '@/lib/invoice';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create } from '@/routes/clients';
import { edit, index as invoicesIndex } from '@/routes/invoices';
import type { DashboardProps } from '@/types';

export default function Dashboard({
    totalClients,
    overdueSum,
    activeProjects,
    invoicesByStatus,
    dueSoon,
}: DashboardProps) {
    const hasOverdue = Number(overdueSum) > 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold tracking-tight text-heading">
                    Dashboard
                </h1>

                <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <Metric label="Total clients" icon={Users}>
                        <span className="tabular-nums">
                            {totalClients.toLocaleString('en-US')}
                        </span>
                    </Metric>
                    <Metric label="Active projects" icon={FolderKanban}>
                        <span className="tabular-nums">
                            {activeProjects.toLocaleString('en-US')}
                        </span>
                    </Metric>
                    <Metric
                        label="Total overdue"
                        icon={ReceiptText}
                        cardClassName="sm:max-xl:col-span-2"
                        className={cn(
                            hasOverdue && 'text-destructive-foreground',
                        )}
                    >
                        <Money amount={overdueSum} />
                    </Metric>
                </dl>

                {totalClients === 0 ? (
                    <NoClientsYet />
                ) : (
                    <>
                        <InvoicesByStatus totals={invoicesByStatus} />
                        <DueSoon invoices={dueSoon} />
                    </>
                )}
            </div>
        </>
    );
}

/** One number of the dashboard, with its name above it. */
function Metric({
    label,
    icon: Icon,
    cardClassName,
    className,
    children,
}: {
    label: string;
    icon: LucideIcon;
    cardClassName?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <Card className={cn('gap-2 px-4 sm:px-6', cardClassName)}>
            <dt className="flex items-center justify-between gap-2 text-sm font-medium text-muted-foreground">
                {label}
                <Icon className="size-4" aria-hidden="true" />
            </dt>
            <dd
                className={cn(
                    'text-2xl font-semibold tracking-tight',
                    className,
                )}
            >
                {children}
            </dd>
        </Card>
    );
}

/** One card per status. Each opens the invoice list with that status picked. */
function InvoicesByStatus({
    totals,
}: {
    totals: DashboardProps['invoicesByStatus'];
}) {
    return (
        <section aria-labelledby="by-status" className="space-y-3">
            <h2 id="by-status" className="font-semibold text-heading">
                Invoices by status
            </h2>
            <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {INVOICE_STATUSES.map((status) => (
                    <li key={status}>
                        <Link
                            href={invoicesIndex.url({ query: { status } })}
                            className="block rounded-xl outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                        >
                            <Card className="gap-3 p-4 transition-colors hover:bg-accent">
                                <div className="flex items-center justify-between gap-2 text-sm">
                                    <StatusBadge status={status} />
                                    <span className="text-muted-foreground tabular-nums">
                                        {countOf(
                                            totals[status].count,
                                            'invoice',
                                        )}
                                    </span>
                                </div>
                                <Money
                                    amount={totals[status].sum}
                                    className="text-lg font-semibold"
                                />
                            </Card>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

/** The pending invoices to be paid next. Each opens its edit page. */
function DueSoon({ invoices }: { invoices: DashboardProps['dueSoon'] }) {
    return (
        <section aria-labelledby="due-soon" className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id="due-soon" className="font-semibold text-heading">
                    Due soon
                </h2>
                {invoices.length > 0 && (
                    <TextLink
                        href={invoicesIndex.url({
                            query: { status: 'pending' },
                        })}
                        className="text-sm"
                    >
                        All pending invoices
                    </TextLink>
                )}
            </div>
            <Card className="gap-0 overflow-hidden py-0 text-sm">
                {invoices.length === 0 ? (
                    <p className="p-4 text-muted-foreground">
                        No pending invoices are due. New ones show here when
                        their status is Pending.
                    </p>
                ) : (
                    <ul className="divide-y">
                        {invoices.map((invoice) => (
                            <li key={invoice.id}>
                                <Link
                                    href={edit.url(invoice.id)}
                                    className="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 p-4 transition-colors outline-none hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:ring-inset"
                                >
                                    <div className="min-w-0 flex-1 basis-60 wrap-anywhere">
                                        <div className="font-medium">
                                            <span className="tabular-nums">
                                                {invoiceNumber(invoice.id)}
                                            </span>{' '}
                                            {invoice.project.title}
                                        </div>
                                        <div className="text-muted-foreground">
                                            {invoice.project.client.name}
                                        </div>
                                    </div>
                                    <div className="flex flex-1 basis-60 items-center justify-between gap-6 sm:flex-none">
                                        <div className="sm:w-28">
                                            <DueDate invoice={invoice} />
                                        </div>
                                        <Money
                                            amount={invoice.amount}
                                            className="text-right font-medium sm:w-36"
                                        />
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
        </section>
    );
}

function NoClientsYet() {
    return (
        <Empty className="border">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Users aria-hidden="true" />
                </EmptyMedia>
                <EmptyTitle>
                    <h2>No clients yet</h2>
                </EmptyTitle>
                <EmptyDescription>
                    Add your first client, then create projects and invoices for
                    them.
                </EmptyDescription>
            </EmptyHeader>
            <EmptyContent>
                <Button asChild>
                    <Link href={create.url()}>
                        <UserPlus aria-hidden="true" />
                        Add your first client
                    </Link>
                </Button>
            </EmptyContent>
        </Empty>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
