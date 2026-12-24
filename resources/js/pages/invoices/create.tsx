import { Head } from '@inertiajs/react';
import { AddProjectFirst } from '@/components/add-project-first';
import { InvoiceForm } from '@/components/invoice-form';
import { invoiceUrls } from '@/lib/invoice-urls';
import type { InvoicesCreateProps } from '@/types';

export default function InvoicesCreate({ projects }: InvoicesCreateProps) {
    return (
        <>
            <Head title="New invoice" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold tracking-tight text-heading">
                    New invoice
                </h1>
                {projects.length > 0 ? (
                    <InvoiceForm projects={projects} />
                ) : (
                    <AddProjectFirst />
                )}
            </div>
        </>
    );
}

InvoicesCreate.layout = {
    breadcrumbs: [
        { title: 'Invoices', href: invoiceUrls.index },
        { title: 'New invoice', href: invoiceUrls.create },
    ],
};
