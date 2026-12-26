import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';

type FieldProps = {
    /** Also the id of the control, so a form can focus the first field with an error. */
    name: string;
    label: string;
    /** A short line of help under the control. */
    hint?: string;
    error?: string;
    required?: boolean;
};

/** The label above a control, and the hint and the error under it. */
function Field({
    name,
    label,
    hint,
    error,
    required,
    children,
}: FieldProps & { children: React.ReactNode }) {
    return (
        <div className="grid grid-cols-1 gap-2">
            <Label htmlFor={name}>
                {label}
                {!required && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            {children}
            {hint && (
                <p
                    id={`${name}-hint`}
                    className="text-sm text-muted-foreground"
                >
                    {hint}
                </p>
            )}
            <InputError id={`${name}-error`} message={error} />
        </div>
    );
}

/** Ties the control to its hint and error for screen readers, and turns its border red. */
function controlProps({ name, hint, error }: FieldProps) {
    const describedBy = [hint && `${name}-hint`, error && `${name}-error`]
        .filter(Boolean)
        .join(' ');

    return {
        id: name,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': describedBy || undefined,
    };
}

export function TextField({
    name,
    label,
    hint,
    error,
    required = false,
    ...props
}: FieldProps & Omit<React.ComponentProps<typeof Input>, 'id'>) {
    const field = { name, label, hint, error, required };

    return (
        <Field {...field}>
            <Input
                name={name}
                required={required}
                {...controlProps(field)}
                {...props}
            />
        </Field>
    );
}

export function TextareaField({
    name,
    label,
    hint,
    error,
    required = false,
    ...props
}: FieldProps & Omit<React.ComponentProps<typeof Textarea>, 'id'>) {
    const field = { name, label, hint, error, required };

    return (
        <Field {...field}>
            <Textarea
                name={name}
                required={required}
                {...controlProps(field)}
                {...props}
            />
        </Field>
    );
}

export function SelectField({
    options,
    placeholder,
    defaultValue,
    ...field
}: FieldProps & {
    options: { value: string; label: string }[];
    placeholder?: string;
    defaultValue?: string;
}) {
    return (
        <Field {...field}>
            <Select
                name={field.name}
                required={field.required}
                defaultValue={defaultValue}
            >
                <SelectTrigger className="w-full" {...controlProps(field)}>
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent className="max-w-(--radix-select-trigger-width)">
                    {options.map(({ value, label }) => (
                        <SelectItem
                            key={value}
                            value={value}
                            className="wrap-anywhere"
                        >
                            {label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}
