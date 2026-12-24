import { ChevronDown } from 'lucide-react';
import { STATUS_STYLES, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useStatusChange } from '@/hooks/use-status-change';
import { invoiceNumber, statusChoices } from '@/lib/invoice';
import { status as statusRoute } from '@/routes/invoices';
import type { InvoiceListItem, InvoiceStatus } from '@/types';

/** The status of an invoice, as a button that opens the statuses it can change to. */
export function InvoiceStatusMenu({
    invoice,
    onChanged,
}: {
    invoice: InvoiceListItem;
    onChanged: () => void;
}) {
    const number = invoiceNumber(invoice.id);
    const { saving, button, change } = useStatusChange<InvoiceStatus>({
        name: number,
        url: statusRoute.url(invoice.id),
        onChanged,
    });

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    ref={button}
                    variant="ghost"
                    size="sm"
                    loading={saving}
                    aria-label={`${STATUS_STYLES[invoice.status].label}. Change the status of ${number}`}
                    title="Change status"
                >
                    <StatusBadge status={invoice.status} />
                    <ChevronDown aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start">
                <DropdownMenuRadioGroup
                    value={invoice.status}
                    onValueChange={(next) => {
                        // The menu also reports a click on the status it already has.
                        if (next !== invoice.status) {
                            change(next as InvoiceStatus);
                        }
                    }}
                >
                    {statusChoices(invoice.status).map((status) => (
                        <DropdownMenuRadioItem key={status} value={status}>
                            {STATUS_STYLES[status].label}
                        </DropdownMenuRadioItem>
                    ))}
                </DropdownMenuRadioGroup>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
