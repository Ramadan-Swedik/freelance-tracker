import { Head } from '@inertiajs/react';
import { ClientForm } from '@/components/client-form';
import { FormPage } from '@/components/form-page';
import { create, index } from '@/routes/clients';

export default function ClientsCreate() {
    return (
        <>
            <Head title="New client" />
            <FormPage title="New client">
                <ClientForm />
            </FormPage>
        </>
    );
}

ClientsCreate.layout = {
    breadcrumbs: [
        { title: 'Clients', href: index() },
        { title: 'New client', href: create() },
    ],
};
