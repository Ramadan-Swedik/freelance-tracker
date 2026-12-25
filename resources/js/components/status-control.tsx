import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import type { Status } from '@/types';

/** A status with the button that changes it. Only the button reacts to the mouse, not the badge. */
export function StatusControl({
    status,
    children,
}: {
    status: Status;
    children: React.ReactNode;
}) {
    return (
        <div className="flex items-center gap-1">
            <StatusBadge status={status} />
            {children}
        </div>
    );
}

/** The small icon button beside the badge. While saving, only the icon turns into a spinner. */
export function StatusButton(
    props: Omit<React.ComponentProps<typeof Button>, 'variant' | 'size'>,
) {
    return <Button variant="ghost" size="icon" className="size-8" {...props} />;
}
