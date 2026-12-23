import { Head } from '@inertiajs/react';
import { ClientForm } from '@/components/client-form';
import { clientUrls } from '@/lib/client-urls';
import type { ClientsEditProps } from '@/types';

export default function ClientsEdit({ client }: ClientsEditProps) {
    return (
        <>
            <Head title={`Edit ${client.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="grid gap-1">
                    <h1 className="text-xl font-semibold tracking-tight text-heading">
                        Edit client
                    </h1>
                    <p className="text-sm wrap-anywhere text-muted-foreground">
                        {client.name}
                    </p>
                </div>
                <ClientForm key={client.id} client={client} />
            </div>
        </>
    );
}

ClientsEdit.layout = ({ client }: ClientsEditProps) => ({
    breadcrumbs: [
        { title: 'Clients', href: clientUrls.index },
        { title: 'Edit client', href: clientUrls.edit(client.id) },
    ],
});
