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
    error?: string;
    required?: boolean;
};

/** The label above a control and the error under it. */
function Field({
    name,
    label,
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
            <InputError id={`${name}-error`} message={error} />
        </div>
    );
}

/** Ties the control to its error for screen readers, and turns its border red. */
function controlProps({ name, error }: FieldProps) {
    return {
        id: name,
        'aria-invalid': error ? true : undefined,
        'aria-describedby': error ? `${name}-error` : undefined,
    };
}

export function TextField({
    name,
    label,
    error,
    required = false,
    ...props
}: FieldProps & Omit<React.ComponentProps<typeof Input>, 'id'>) {
    const field = { name, label, error, required };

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
    error,
    required = false,
    ...props
}: FieldProps & Omit<React.ComponentProps<typeof Textarea>, 'id'>) {
    const field = { name, label, error, required };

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
