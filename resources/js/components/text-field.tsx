import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** One labelled text input of a form, with its error under it. `name` is also its id. */
export function TextField({
    name,
    label,
    error,
    required = false,
    ...props
}: Omit<React.ComponentProps<typeof Input>, 'id' | 'name'> & {
    name: string;
    label: string;
    error?: string;
}) {
    const errorId = `${name}-error`;

    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>
                {label}
                {!required && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            <Input
                id={name}
                name={name}
                required={required}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? errorId : undefined}
                {...props}
            />
            <InputError id={errorId} message={error} />
        </div>
    );
}
