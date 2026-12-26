import { Head } from '@inertiajs/react';
import { ClientForm } from '@/components/client-form';
import { FormPage } from '@/components/form-page';
import { edit, index } from '@/routes/clients';
import type { ClientsEditProps } from '@/types';

export default function ClientsEdit({ client }: ClientsEditProps) {
    return (
        <>
            <Head title={`Edit ${client.name}`} />
            <FormPage title="Edit client" subtitle={client.name}>
                <ClientForm key={client.id} client={client} />
            </FormPage>
        </>
    );
}

ClientsEdit.layout = ({ client }: ClientsEditProps) => ({
    breadcrumbs: [
        { title: 'Clients', href: index() },
        { title: 'Edit client', href: edit(client.id) },
    ],
});
