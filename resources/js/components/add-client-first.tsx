import { Link } from '@inertiajs/react';
import { Plus, Users } from 'lucide-react';
import { ListEmpty } from '@/components/list-empty';
import { Button } from '@/components/ui/button';
import { clientUrls } from '@/lib/client-urls';

/** Shown on the projects pages while there are no clients: every project belongs to one. */
export function AddClientFirst() {
    return (
        <ListEmpty
            icon={Users}
            title="Add a client first"
            description="Every project belongs to a client, and you have no clients yet."
        >
            <Button asChild>
                <Link href={clientUrls.create}>
                    <Plus aria-hidden="true" />
                    Add your first client
                </Link>
            </Button>
        </ListEmpty>
    );
}
