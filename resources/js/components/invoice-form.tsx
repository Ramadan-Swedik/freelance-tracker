import { SelectField, TextField } from '@/components/form-field';
import { RecordForm } from '@/components/record-form';
import { STATUS_STYLES } from '@/components/status-badge';
import { projectLabel, statusChoices } from '@/lib/invoice';
import { index, store, update } from '@/routes/invoices';
import type {
    Invoice,
    InvoiceForm as InvoiceFields,
    ProjectOption,
} from '@/types';

/** The add and edit form. With an `invoice` it edits that invoice, without one it adds a new one. */
export function InvoiceForm({
    invoice,
    projects,
}: {
    invoice?: Invoice;
    projects: ProjectOption[];
}) {
    return (
        <RecordForm<InvoiceFields>
            what="invoice"
            action={invoice ? update.url(invoice.id) : store.url()}
            isNew={!invoice}
            cancelUrl={index.url()}
            fieldOrder={[
                'project_id',
                'purpose',
                'amount',
                'due_date',
                'status',
            ]}
        >
            {(errors) => (
                <>
                    <SelectField
                        name="project_id"
                        label="Project"
                        required
                        placeholder="Choose a project"
                        options={projects.map((project) => ({
                            value: String(project.id),
                            label: projectLabel(project),
                        }))}
                        defaultValue={invoice && String(invoice.project_id)}
                        error={errors.project_id}
                    />
                    <TextField
                        name="purpose"
                        label="Purpose"
                        maxLength={255}
                        autoComplete="off"
                        hint="For example: First payment. It also shows in the PDF and its file name."
                        defaultValue={invoice?.purpose ?? undefined}
                        error={errors.purpose}
                    />
                    <TextField
                        name="amount"
                        label="Amount in LYD"
                        required
                        // Not type="number": scrolling over that one changes the amount.
                        inputMode="decimal"
                        autoComplete="off"
                        className="tabular-nums"
                        hint="Up to 3 decimals, without commas: 1250.500"
                        defaultValue={invoice?.amount}
                        error={errors.amount}
                    />
                    <TextField
                        name="due_date"
                        label="Due date"
                        type="date"
                        // Without a max, the browser lets the year grow to 6 digits while typing.
                        max="9999-12-31"
                        required
                        defaultValue={invoice?.due_date}
                        error={errors.due_date}
                    />
                    <SelectField
                        name="status"
                        label="Status"
                        required
                        hint="A draft not changed for 30 days is deleted. A pending invoice becomes overdue after its due date."
                        options={statusChoices(invoice?.status).map(
                            (status) => ({
                                value: status,
                                label: STATUS_STYLES[status].label,
                            }),
                        )}
                        defaultValue={invoice?.status ?? 'draft'}
                        error={errors.status}
                    />
                </>
            )}
        </RecordForm>
    );
}
