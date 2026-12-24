import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const ALL = 'all';

/** Filters a list by one of the records it belongs to, for example its client. */
export function FilterSelect({
    label,
    allLabel,
    options,
    value,
    onChange,
}: {
    label: string;
    /** The choice that takes the filter off: "All clients". */
    allLabel: string;
    options: { id: number; name: string }[];
    value: number | null;
    onChange: (id: number | null) => void;
}) {
    return (
        <Select
            value={value === null ? ALL : String(value)}
            onValueChange={(next) =>
                onChange(next === ALL ? null : Number(next))
            }
        >
            <SelectTrigger
                aria-label={label}
                className="w-full max-w-md bg-card sm:w-64"
            >
                <SelectValue />
            </SelectTrigger>
            <SelectContent className="max-w-(--radix-select-trigger-width)">
                <SelectItem value={ALL}>{allLabel}</SelectItem>
                {options.map(({ id, name }) => (
                    <SelectItem
                        key={id}
                        value={String(id)}
                        className="wrap-anywhere"
                    >
                        {name}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
