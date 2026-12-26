import { Card } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';

export type ListColumn = {
    label: string;
    /** A width class, "w-24". Columns without one share the room that is left. */
    width?: string;
    align?: 'right';
};

/**
 * The table of every list page. The columns keep their width whatever the rows hold,
 * so nothing moves when the list is filtered. `className` says from which screen width it shows.
 */
export function ListTable({
    columns,
    className,
    children,
}: {
    columns: readonly ListColumn[];
    className: string;
    children: React.ReactNode;
}) {
    return (
        <Card className={cn('hidden overflow-hidden py-0', className)}>
            <Table className="table-fixed">
                <TableHeader className="bg-muted">
                    <TableRow>
                        {columns.map(({ label, width, align }) => (
                            <TableHead
                                key={label}
                                className={cn(
                                    'px-4',
                                    width,
                                    align === 'right' && 'text-right',
                                )}
                            >
                                {label}
                            </TableHead>
                        ))}
                    </TableRow>
                </TableHeader>
                <TableBody>{children}</TableBody>
            </Table>
        </Card>
    );
}

/** A cell of a `ListTable`. Long text wraps inside its column. */
export function ListCell({
    className,
    ...props
}: React.ComponentProps<typeof TableCell>) {
    return (
        <TableCell
            className={cn(
                'px-4 py-3 wrap-anywhere whitespace-normal',
                className,
            )}
            {...props}
        />
    );
}
