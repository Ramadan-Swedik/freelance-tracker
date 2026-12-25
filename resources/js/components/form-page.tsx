/** The page around every add and edit form: the title and the form share one column in the middle. */
export function FormPage({
    title,
    subtitle,
    children,
}: {
    title: string;
    /** What is being edited: "Al-Madar Digital". */
    subtitle?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex flex-1 flex-col p-4 md:p-6">
            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-6">
                <div className="grid gap-1">
                    <h1 className="text-xl font-semibold tracking-tight text-heading">
                        {title}
                    </h1>
                    {subtitle && (
                        <p className="text-sm wrap-anywhere text-muted-foreground tabular-nums">
                            {subtitle}
                        </p>
                    )}
                </div>
                {children}
            </div>
        </div>
    );
}
