import { Head } from '@inertiajs/react';
import { ClientForm } from '@/components/client-form';
import { clientUrls } from '@/lib/client-urls';

export default function ClientsCreate() {
    return (
        <>
            <Head title="New client" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold tracking-tight text-heading">
                    New client
                </h1>
                <ClientForm />
            </div>
        </>
    );
}

ClientsCreate.layout = {
    breadcrumbs: [
        { title: 'Clients', href: clientUrls.index },
        { title: 'New client', href: clientUrls.create },
    ],
};
