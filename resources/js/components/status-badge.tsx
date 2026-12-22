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

const LABELS = Object.values(STATUS_STYLES).map((style) => style.label);

/**
 * The status of a project or invoice. Every badge is as wide as the longest label,
 * so a table column does not jump when a status changes.
 */
export function StatusBadge({
    status,
    className,
}: {
    status: Status;
    className?: string;
}) {
    const { label, icon: Icon, className: tone } = STATUS_STYLES[status];

    return (
        <Badge
            data-status={status}
            className={cn(
                'gap-1.5 rounded-full border-transparent px-2.5 py-1 [&>svg]:size-4',
                tone,
                className,
            )}
        >
            <Icon aria-hidden="true" />
            {/* All labels share one grid cell; only the current one is visible, so the width never changes. */}
            <span className="inline-grid justify-items-start">
                {LABELS.map((text) => (
                    <span
                        key={text}
                        className={cn(
                            'col-start-1 row-start-1',
                            text !== label && 'invisible',
                        )}
                    >
                        {text}
                    </span>
                ))}
            </span>
        </Badge>
    );
}
