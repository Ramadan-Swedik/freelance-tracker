import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const TYPING_PAUSE_MS = 300;

/**
 * Loads a list page again with other filters or another page, and tells the page whether that is
 * loading or failed. Only the newest visit counts: a slow old answer never replaces a newer one.
 */
export function useListVisit() {
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);
    const lastUrl = useRef<string | null>(null);
    const newest = useRef(0);
    const timer = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(timer.current), []);

    function visit(url: string, { replace = false } = {}) {
        clearTimeout(timer.current);
        lastUrl.current = url;
        const id = ++newest.current;

        const fail = () => {
            if (id === newest.current) {
                setFailed(true);
            }

            // Stops Inertia's own error screen: the page shows the error in place of the list.
            return false;
        };

        setLoading(true);
        router.get(
            url,
            {},
            {
                replace,
                preserveState: true,
                preserveScroll: replace,
                onSuccess: () => setFailed(false),
                onHttpException: fail,
                onNetworkError: fail,
                onFinish: () => {
                    if (id === newest.current) {
                        setLoading(false);
                    }
                },
            },
        );
    }

    /** For typing: waits for a short pause, and does not add a history entry per letter. */
    function visitAfterPause(url: string) {
        clearTimeout(timer.current);
        timer.current = setTimeout(
            () => visit(url, { replace: true }),
            TYPING_PAUSE_MS,
        );
    }

    function retry() {
        if (lastUrl.current) {
            visit(lastUrl.current, { replace: true });
        }
    }

    return { loading, failed, visit, visitAfterPause, retry };
}
