import { Form, Link } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { useState } from 'react';
import { TextField } from '@/components/text-field';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { clientUrls } from '@/lib/client-urls';
import type { Client, ClientForm as ClientFields } from '@/types';

const FIELD_ORDER = ['name', 'company', 'email', 'phone'] as const;

/** The add and edit form. With a `client` it edits that client, without one it adds a new one. */
export function ClientForm({ client }: { client?: Client }) {
    const [notSaved, setNotSaved] = useState(false);

    const fail = () => {
        setNotSaved(true);

        // Stops Inertia's own error screen: the form stays, with what was typed.
        return false;
    };

    return (
        <Form<ClientFields>
            action={client ? clientUrls.update(client.id) : clientUrls.store}
            method={client ? 'put' : 'post'}
            // The server checks every field, so all errors show the same way: next to the field.
            noValidate
            options={{ preserveScroll: true }}
            onStart={() => setNotSaved(false)}
            onError={(errors) => {
                const first = FIELD_ORDER.find((field) => errors[field]);

                if (first) {
                    document.getElementById(first)?.focus();
                }
            }}
            onHttpException={fail}
            onNetworkError={fail}
        >
            {({ processing, errors }) => (
                <Card className="max-w-2xl">
                    <CardContent className="grid gap-6">
                        {notSaved && (
                            <Alert variant="destructive">
                                <CircleAlert aria-hidden="true" />
                                <AlertTitle>
                                    The client was not saved
                                </AlertTitle>
                                <AlertDescription>
                                    The server had a problem or could not be
                                    reached. What you typed is still here, so
                                    save again in a moment.
                                </AlertDescription>
                            </Alert>
                        )}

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

                        <div className="flex flex-wrap justify-end gap-3">
                            <Button variant="outline" asChild>
                                <Link href={clientUrls.index}>Cancel</Link>
                            </Button>
                            <Button type="submit" loading={processing}>
                                {client ? 'Save changes' : 'Add client'}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}
        </Form>
    );
}
