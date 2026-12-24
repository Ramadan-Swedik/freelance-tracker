import { Link } from '@inertiajs/react';
import { FolderKanban, Plus } from 'lucide-react';
import { ListEmpty } from '@/components/list-empty';
import { Button } from '@/components/ui/button';
import { projectUrls } from '@/lib/project-urls';

/** Shown on the invoices pages while there are no projects: every invoice belongs to one. */
export function AddProjectFirst() {
    return (
        <ListEmpty
            icon={FolderKanban}
            title="Add a project first"
            description="Every invoice belongs to a project, and you have no projects yet."
        >
            <Button asChild>
                <Link href={projectUrls.create}>
                    <Plus aria-hidden="true" />
                    Add your first project
                </Link>
            </Button>
        </ListEmpty>
    );
}
