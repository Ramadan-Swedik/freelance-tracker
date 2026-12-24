import { TextField } from '@/components/form-field';
import { RecordForm } from '@/components/record-form';
import { clientUrls } from '@/lib/client-urls';
import type { Client, ClientForm as ClientFields } from '@/types';

/** The add and edit form. With a `client` it edits that client, without one it adds a new one. */
export function ClientForm({ client }: { client?: Client }) {
    return (
        <RecordForm<ClientFields>
            what="client"
            action={client ? clientUrls.update(client.id) : clientUrls.store}
            isNew={!client}
            cancelUrl={clientUrls.index}
            fieldOrder={['name', 'company', 'email', 'phone']}
        >
            {(errors) => (
                <>
                    <TextField
                        name="name"
                        label="Name"
                        required
                        autoComplete="off"
                        defaultValue={client?.name}
                        error={errors.name}
                    />
                    <TextField
                        name="company"
                        label="Company"
                        autoComplete="off"
                        defaultValue={client?.company ?? ''}
                        error={errors.company}
                    />
                    <TextField
                        name="email"
                        label="Email"
                        type="email"
                        autoComplete="off"
                        defaultValue={client?.email ?? ''}
                        error={errors.email}
                    />
                    <TextField
                        name="phone"
                        label="Phone"
                        type="tel"
                        autoComplete="off"
                        defaultValue={client?.phone ?? ''}
                        error={errors.phone}
                    />
                </>
            )}
        </RecordForm>
    );
}
