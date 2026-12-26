import { Search } from 'lucide-react';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';

/** The search box above a list. The icon turns into a spinner of the same size while it loads. */
export function SearchField({
    label,
    placeholder,
    value,
    loading,
    onChange,
    onSubmit,
}: {
    label: string;
    placeholder: string;
    value: string;
    loading: boolean;
    onChange: (value: string) => void;
    onSubmit: () => void;
}) {
    return (
        <form
            role="search"
            className="relative w-full max-w-md"
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
        >
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-foreground">
                {loading ? (
                    <Spinner />
                ) : (
                    <Search className="size-4" aria-hidden="true" />
                )}
            </span>
            <Input
                type="search"
                name="search"
                aria-label={label}
                placeholder={placeholder}
                className="bg-card pl-9"
                value={value}
                onChange={(event) => onChange(event.target.value)}
            />
        </form>
    );
}
