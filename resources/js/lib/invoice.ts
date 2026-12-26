import { countOf } from '@/lib/delete-warning';
import type { Invoice, InvoiceStatus, ProjectOption } from '@/types';

/** Every status, in the order the pages show them. */
export const INVOICE_STATUSES = [
    'draft',
    'pending',
    'paid',
    'overdue',
] as const;

/** 41 → "INV-41". */
export function invoiceNumber(id: number) {
    return `INV-${id}`;
}

/** "Website Redesign — Al-Madar Digital": two clients can have a project with the same title. */
export function projectLabel({ title, client }: ProjectOption) {
    return `${title} — ${client.name}`;
}

/**
 * The statuses the user can pick. Overdue is only there when the invoice already is: the nightly
 * job sets it when the due date has passed.
 */
export function statusChoices(current?: InvoiceStatus): InvoiceStatus[] {
    return current === 'overdue'
        ? ['draft', 'pending', 'paid', 'overdue']
        : ['draft', 'pending', 'paid'];
}

const DAY_MS = 24 * 60 * 60 * 1000;

/**
 * How far away the due date is: "Due in 5 days", "3 days overdue". Null when nobody is waiting for
 * the money: the invoice is paid, or it is a draft the client never got.
 */
export function dueNote(
    { due_date, status }: Pick<Invoice, 'due_date' | 'status'>,
    today = new Date(),
) {
    if (status === 'paid' || status === 'draft') {
        return null;
    }

    // Both days as UTC midnights, so a clock change never makes a day shorter or longer.
    const days =
        (Date.parse(due_date) -
            Date.UTC(today.getFullYear(), today.getMonth(), today.getDate())) /
        DAY_MS;

    if (days === 0) {
        return 'Due today';
    }

    return days > 0
        ? `Due in ${countOf(days, 'day')}`
        : `${countOf(-days, 'day')} overdue`;
}
