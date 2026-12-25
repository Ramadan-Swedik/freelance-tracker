import { LoadError } from '@/components/load-error';
import { cn } from '@/lib/utils';

/**
 * The part of a list page that loads: dimmed while loading, replaced by an error with "Try again"
 * when loading fails. Tells screen readers how many rows were found.
 */
export function ListBody({
    what,
    found,
    loading,
    failed,
    onRetry,
    children,
}: {
    /** The list's name: "clients". */
    what: string;
    /** The number of rows on all pages, in words: "12 clients". */
    found: string;
    loading: boolean;
    failed: boolean;
    onRetry: () => void;
    children: React.ReactNode;
}) {
    return (
        <>
            <p role="status" className="sr-only">
                {!loading && !failed && `${found} found`}
            </p>

            {failed ? (
                <LoadError what={what} retrying={loading} onRetry={onRetry} />
            ) : (
                <div
                    aria-busy={loading}
                    className={cn(
                        'flex flex-col gap-4 transition-opacity',
                        loading && 'opacity-60',
                    )}
                >
                    {children}
                </div>
            )}
        </>
    );
}
