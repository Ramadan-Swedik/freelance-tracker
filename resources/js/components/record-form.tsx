import { Form, Link } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { useState } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

/**
 * The frame of every add and edit form: the card, Cancel and Save, the message when saving fails,
 * and the jump to the first field with an error. The children are the fields.
 */
export function RecordForm<Fields extends object>({
    what,
    action,
    isNew,
    cancelUrl,
    fieldOrder,
    children,
}: {
    /** What is saved: "client". */
    what: string;
    action: string;
    isNew: boolean;
    cancelUrl: string;
    /** The fields from top to bottom. */
    fieldOrder: readonly (keyof Fields & string)[];
    children: (
        errors: Partial<Record<keyof Fields & string, string>>,
    ) => React.ReactNode;
}) {
    const [notSaved, setNotSaved] = useState(false);

    const fail = () => {
        setNotSaved(true);

        // Stops Inertia's own error screen: the form stays, with what was typed.
        return false;
    };

    return (
        <Form
            action={action}
            method={isNew ? 'post' : 'put'}
            // The server checks every field, so all errors show the same way: next to the field.
            noValidate
            options={{ preserveScroll: true }}
            onStart={() => setNotSaved(false)}
            onError={(errors) => {
                const first = fieldOrder.find((field) => errors[field]);

                if (first) {
                    document.getElementById(first)?.focus();
                }
            }}
            onHttpException={fail}
            onNetworkError={fail}
        >
            {({ processing, errors }) => (
                <Card className="max-w-2xl">
                    <CardContent className="grid grid-cols-1 gap-6">
                        {notSaved && (
                            <Alert variant="destructive">
                                <CircleAlert aria-hidden="true" />
                                <AlertTitle>
                                    The {what} was not saved
                                </AlertTitle>
                                <AlertDescription>
                                    The server had a problem or could not be
                                    reached. What you typed is still here, so
                                    save again in a moment.
                                </AlertDescription>
                            </Alert>
                        )}

                        {children(errors as Parameters<typeof children>[0])}

                        <div className="flex flex-wrap justify-end gap-3">
                            <Button variant="outline" asChild>
                                <Link href={cancelUrl}>Cancel</Link>
                            </Button>
                            <Button type="submit" loading={processing}>
                                {isNew ? `Add ${what}` : 'Save changes'}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}
        </Form>
    );
}
