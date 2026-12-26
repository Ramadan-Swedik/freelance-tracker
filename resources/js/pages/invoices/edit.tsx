import { Head } from '@inertiajs/react';
import { FormPage } from '@/components/form-page';
import { InvoiceForm } from '@/components/invoice-form';
import { invoiceNumber } from '@/lib/invoice';
import { edit, index } from '@/routes/invoices';
import type { InvoicesEditProps } from '@/types';

export default function InvoicesEdit({ invoice, projects }: InvoicesEditProps) {
    const number = invoiceNumber(invoice.id);

    return (
        <>
            <Head title={`Edit ${number}`} />
            <FormPage title="Edit invoice" subtitle={number}>
                <InvoiceForm
                    key={invoice.id}
                    invoice={invoice}
                    projects={projects}
                />
            </FormPage>
        </>
    );
}

InvoicesEdit.layout = ({ invoice }: InvoicesEditProps) => ({
    breadcrumbs: [
        { title: 'Invoices', href: index() },
        { title: 'Edit invoice', href: edit(invoice.id) },
    ],
});
