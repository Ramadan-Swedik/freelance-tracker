/** Ties a control to the InputError with id `${name}-error`, and turns its border red. */
export function errorProps(name: string, error?: string) {
    return {
        'aria-invalid': error ? true : undefined,
        'aria-describedby': error ? `${name}-error` : undefined,
    };
}
