import { Head } from '@inertiajs/react';
import { AddProjectFirst } from '@/components/add-project-first';
import { FormPage } from '@/components/form-page';
import { InvoiceForm } from '@/components/invoice-form';
import { create, index } from '@/routes/invoices';
import type { InvoicesCreateProps } from '@/types';

export default function InvoicesCreate({ projects }: InvoicesCreateProps) {
    return (
        <>
            <Head title="New invoice" />
            <FormPage title="New invoice">
                {projects.length > 0 ? (
                    <InvoiceForm projects={projects} />
                ) : (
                    <AddProjectFirst />
                )}
            </FormPage>
        </>
    );
}

InvoicesCreate.layout = {
    breadcrumbs: [
        { title: 'Invoices', href: index() },
        { title: 'New invoice', href: create() },
    ],
};
