import { STATUS_STYLES } from '@/components/status-badge';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { Status } from '@/types';

/** The chips above a list: "All (12)", "Active (8)", "Completed (4)". */
export function StatusFilter<S extends Status>({
    label,
    statuses,
    counts,
    value,
    onChange,
}: {
    label: string;
    statuses: readonly S[];
    counts: Record<'all' | S, number>;
    value: S | null;
    onChange: (status: S | null) => void;
}) {
    return (
        <ToggleGroup
            type="single"
            aria-label={label}
            className="flex-wrap gap-2"
            value={value ?? 'all'}
            onValueChange={(next) => {
                // '' is a click on the chip that is already on: it stays on.
                if (next) {
                    onChange(next === 'all' ? null : (next as S));
                }
            }}
        >
            {(['all', ...statuses] as const).map((status) => (
                <ToggleGroupItem
                    key={status}
                    value={status}
                    className="rounded-full border bg-card px-3 tabular-nums first:rounded-l-full last:rounded-r-full data-[state=on]:border-primary data-[state=on]:bg-primary data-[state=on]:text-primary-foreground"
                >
                    {status === 'all' ? 'All' : STATUS_STYLES[status].label} (
                    {counts[status]})
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}
