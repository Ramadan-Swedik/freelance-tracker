import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import type { Status } from '@/types';

/** Saves a new status from a button in a list row. Put `button` on it as its ref, and `saving` as its loading. */
export function useStatusChange<S extends Status>({
    name,
    url,
    onChanged,
}: {
    /** The row, as the user knows it: "Website Redesign". */
    name: string;
    url: string;
    onChanged: () => void;
}) {
    const [saving, setSaving] = useState(false);
    const button = useRef<HTMLButtonElement>(null);
    const clicked = useRef(false);

    // The button is disabled while saving, which drops the keyboard focus: give it back.
    useEffect(() => {
        if (!saving && clicked.current) {
            clicked.current = false;

            if (document.activeElement === document.body) {
                button.current?.focus();
            }
        }
    }, [saving]);

    function change(status: S) {
        const fail = () => {
            toast.error(
                `Marking “${name}” as ${status} did not finish. The server had a problem or could not be reached. Try again in a moment.`,
            );

            // Stops Inertia's own error screen: the list stays.
            return false;
        };

        clicked.current = true;
        setSaving(true);
        router.patch(
            url,
            { status },
            {
                preserveScroll: true,
                onSuccess: onChanged,
                onHttpException: fail,
                onNetworkError: fail,
                onFinish: () => setSaving(false),
            },
        );
    }

    return { saving, button, change };
}
