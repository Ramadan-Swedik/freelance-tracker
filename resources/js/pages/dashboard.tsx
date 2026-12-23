import { Head, Link } from '@inertiajs/react';
import { ReceiptText, UserPlus, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Money } from '@/components/money';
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
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { DashboardProps } from '@/types';

export default function Dashboard({
    totalClients,
    overdueSum,
}: DashboardProps) {
    const hasOverdue = Number(overdueSum) > 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold tracking-tight text-heading">
                    Dashboard
                </h1>

                <dl className="grid gap-4 md:grid-cols-2">
                    <Metric label="Total clients" icon={Users}>
                        <span className="tabular-nums">
                            {totalClients.toLocaleString('en-US')}
                        </span>
                    </Metric>
                    <Metric
                        label="Total overdue"
                        icon={ReceiptText}
                        className={cn(
                            hasOverdue && 'text-destructive-foreground',
                        )}
                    >
                        <Money amount={overdueSum} />
                    </Metric>
                </dl>

                {totalClients === 0 && <NoClientsYet />}
            </div>
        </>
    );
}

/** One number of the dashboard, with its name above it. */
function Metric({
    label,
    icon: Icon,
    className,
    children,
}: {
    label: string;
    icon: LucideIcon;
    className?: string;
    children: ReactNode;
}) {
    return (
        <Card className="gap-2 px-4 sm:px-6">
            <dt className="flex items-center justify-between gap-2 text-sm font-medium text-muted-foreground">
                {label}
                <Icon className="size-4" aria-hidden="true" />
            </dt>
            <dd
                className={cn(
                    'text-2xl font-semibold tracking-tight sm:text-3xl',
                    className,
                )}
            >
                {children}
            </dd>
        </Card>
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
                    {/* Becomes the generated route helper once #13 adds the clients routes. */}
                    <Link href="/clients/create">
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
