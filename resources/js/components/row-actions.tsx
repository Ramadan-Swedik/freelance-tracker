import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { DeleteButton } from '@/components/delete-button';
import { Button } from '@/components/ui/button';

/** Edit and delete, at the end of a list row. The children are buttons to show before them. */
export function RowActions({
    name,
    editUrl,
    deleteUrl,
    warning,
    onDeleted,
    children,
}: {
    /** The row, as the user knows it: "Al-Madar Digital". Names both buttons. */
    name: string;
    editUrl: string;
    deleteUrl: string;
    warning: string;
    onDeleted: () => void;
    children?: React.ReactNode;
}) {
    return (
        <div className="flex justify-end gap-2">
            {children}
            <Button
                asChild
                variant="outline"
                size="icon"
                className="text-edit hover:text-edit"
            >
                <Link href={editUrl} aria-label={`Edit ${name}`}>
                    <Pencil aria-hidden="true" />
                </Link>
            </Button>
            <DeleteButton
                name={name}
                warning={warning}
                url={deleteUrl}
                onDeleted={onDeleted}
            />
        </div>
    );
}
