import type { InvoiceListItem } from '@/types';

/** What an invoice is for: its project, its purpose when it has one, and the client. */
export function InvoiceProject({
    invoice: { project, purpose },
}: {
    invoice: Pick<InvoiceListItem, 'project' | 'purpose'>;
}) {
    return (
        <>
            <p>{project.title}</p>
            {purpose && <p>{purpose}</p>}
            <p className="text-muted-foreground">{project.client.name}</p>
        </>
    );
}
