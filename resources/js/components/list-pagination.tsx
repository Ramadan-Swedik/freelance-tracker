import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types';

/** "Showing 1–10 of 14" with Previous and Next, under every paginated list. */
export function ListPagination({
    page,
    label,
    onVisit,
}: {
    page: Omit<Paginated<unknown>, 'data'>;
    /** Names the navigation for screen readers: "Clients pages". */
    label: string;
    onVisit: (url: string) => void;
}) {
    const { from, to, total, prev_page_url: prev, next_page_url: next } = page;

    return (
        <nav
            aria-label={label}
            className="flex flex-wrap items-center justify-between gap-3"
        >
            <p className="text-sm text-muted-foreground tabular-nums">
                Showing {from ?? 0}–{to ?? 0} of {total}
            </p>
            {page.last_page > 1 && (
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!prev}
                        onClick={() => prev && onVisit(prev)}
                    >
                        <ChevronLeft aria-hidden="true" />
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!next}
                        onClick={() => next && onVisit(next)}
                    >
                        Next
                        <ChevronRight aria-hidden="true" />
                    </Button>
                </div>
            )}
        </nav>
    );
}
