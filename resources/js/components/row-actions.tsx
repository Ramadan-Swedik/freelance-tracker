import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { DeleteButton } from '@/components/delete-button';
import { Button } from '@/components/ui/button';

/** Edit and delete, at the end of a list row. */
export function RowActions({
    name,
    editUrl,
    deleteUrl,
    warning,
    onDeleted,
}: {
    /** The row, as the user knows it: "Al-Madar Digital". Names both buttons. */
    name: string;
    editUrl: string;
    deleteUrl: string;
    warning: string;
    onDeleted: () => void;
}) {
    return (
        <div className="flex justify-end gap-2">
            <Button asChild variant="outline" size="icon">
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
