import { SelectField, TextareaField, TextField } from '@/components/form-field';
import { RecordForm } from '@/components/record-form';
import { STATUS_STYLES } from '@/components/status-badge';
import { projectUrls } from '@/lib/project-urls';
import type {
    ClientOption,
    Project,
    ProjectForm as ProjectFields,
    ProjectStatus,
} from '@/types';

const STATUSES: ProjectStatus[] = ['active', 'completed'];

/** The add and edit form. With a `project` it edits that project, without one it adds a new one. */
export function ProjectForm({
    project,
    clients,
}: {
    project?: Project;
    clients: ClientOption[];
}) {
    return (
        <RecordForm<ProjectFields>
            what="project"
            action={
                project ? projectUrls.update(project.id) : projectUrls.store
            }
            isNew={!project}
            cancelUrl={projectUrls.index}
            fieldOrder={['title', 'client_id', 'status', 'description']}
        >
            {(errors) => (
                <>
                    <TextField
                        name="title"
                        label="Title"
                        required
                        autoComplete="off"
                        defaultValue={project?.title}
                        error={errors.title}
                    />
                    <SelectField
                        name="client_id"
                        label="Client"
                        required
                        placeholder="Choose a client"
                        options={clients.map(({ id, name }) => ({
                            value: String(id),
                            label: name,
                        }))}
                        defaultValue={project && String(project.client_id)}
                        error={errors.client_id}
                    />
                    <SelectField
                        name="status"
                        label="Status"
                        required
                        options={STATUSES.map((status) => ({
                            value: status,
                            label: STATUS_STYLES[status].label,
                        }))}
                        defaultValue={project?.status ?? 'active'}
                        error={errors.status}
                    />
                    <TextareaField
                        name="description"
                        label="Description"
                        defaultValue={project?.description ?? ''}
                        error={errors.description}
                    />
                </>
            )}
        </RecordForm>
    );
}
