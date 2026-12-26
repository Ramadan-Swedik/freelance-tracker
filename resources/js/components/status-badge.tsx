import {
    CircleAlert,
    CircleCheck,
    CircleCheckBig,
    CirclePlay,
    Clock,
    FilePen,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { Status } from '@/types';

/** Label, icon and colour of every status. Colour is never the only signal: each has its own icon and text. */
export const STATUS_STYLES: Record<
    Status,
    { label: string; icon: LucideIcon; className: string }
> = {
    active: {
        label: 'Active',
        icon: CirclePlay,
        className: 'bg-status-info text-status-info-foreground',
    },
    completed: {
        label: 'Completed',
        icon: CircleCheckBig,
        className: 'bg-status-brand text-status-brand-foreground',
    },
    draft: {
        label: 'Draft',
        icon: FilePen,
        className: 'bg-status-neutral text-status-neutral-foreground',
    },
    pending: {
        label: 'Pending',
        icon: Clock,
        className: 'bg-status-warning text-status-warning-foreground',
    },
    paid: {
        label: 'Paid',
        icon: CircleCheck,
        className: 'bg-status-success text-status-success-foreground',
    },
    overdue: {
        label: 'Overdue',
        icon: CircleAlert,
        className: 'bg-status-danger text-status-danger-foreground',
    },
};

const ALL_STYLES = Object.values(STATUS_STYLES);

/** Fades between two statuses. `visibility` too, so screen readers never read a hidden label. */
const FADE =
    'col-start-1 row-start-1 transition-[opacity,visibility] duration-300 motion-reduce:transition-none';

/**
 * The status of a project or invoice. Every badge is as wide as the longest label,
 * so a table column does not jump when a status changes. A change fades from one to the other.
 */
export function StatusBadge({
    status,
    className,
}: {
    status: Status;
    className?: string;
}) {
    const { label, className: tone } = STATUS_STYLES[status];
    const shown = (text: string) => text !== label && 'invisible opacity-0';

    return (
        <Badge
            data-status={status}
            className={cn(
                'gap-1.5 rounded-full border-transparent px-2.5 py-1 transition-colors duration-300 motion-reduce:transition-none',
                tone,
                className,
            )}
        >
            {/* All icons share one grid cell, and all labels another; only the current ones are visible. */}
            <span className="inline-grid" aria-hidden="true">
                {ALL_STYLES.map(({ label: text, icon: Icon }) => (
                    <Icon
                        key={text}
                        className={cn('size-4', FADE, shown(text))}
                    />
                ))}
            </span>
            <span className="inline-grid justify-items-start">
                {ALL_STYLES.map(({ label: text }) => (
                    <span key={text} className={cn(FADE, shown(text))}>
                        {text}
                    </span>
                ))}
            </span>
        </Badge>
    );
}
