import { Head } from '@inertiajs/react';
import { InvoiceForm } from '@/components/invoice-form';
import { invoiceNumber } from '@/lib/invoice';
import { invoiceUrls } from '@/lib/invoice-urls';
import type { InvoicesEditProps } from '@/types';

export default function InvoicesEdit({ invoice, projects }: InvoicesEditProps) {
    const number = invoiceNumber(invoice.id);

    return (
        <>
            <Head title={`Edit ${number}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="grid gap-1">
                    <h1 className="text-xl font-semibold tracking-tight text-heading">
                        Edit invoice
                    </h1>
                    <p className="text-sm text-muted-foreground tabular-nums">
                        {number}
                    </p>
                </div>
                <InvoiceForm
                    key={invoice.id}
                    invoice={invoice}
                    projects={projects}
                />
            </div>
        </>
    );
}

InvoicesEdit.layout = ({ invoice }: InvoicesEditProps) => ({
    breadcrumbs: [
        { title: 'Invoices', href: invoiceUrls.index },
        { title: 'Edit invoice', href: invoiceUrls.edit(invoice.id) },
    ],
});
