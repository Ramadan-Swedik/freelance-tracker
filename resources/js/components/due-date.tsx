import { dueNote } from '@/lib/invoice';
import type { Invoice } from '@/types';

/** The due date of an invoice, and how far away it is under it. */
export function DueDate({
    invoice,
}: {
    invoice: Pick<Invoice, 'due_date' | 'status'>;
}) {
    const note = dueNote(invoice);

    return (
        <div className="tabular-nums">
            <time dateTime={invoice.due_date}>{invoice.due_date}</time>
            {note && <div className="text-muted-foreground">{note}</div>}
        </div>
    );
}
