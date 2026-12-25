import { Head } from '@inertiajs/react';
import { FormPage } from '@/components/form-page';
import { ProjectForm } from '@/components/project-form';
import { edit, index } from '@/routes/projects';
import type { ProjectsEditProps } from '@/types';

export default function ProjectsEdit({ project, clients }: ProjectsEditProps) {
    return (
        <>
            <Head title={`Edit ${project.title}`} />
            <FormPage title="Edit project" subtitle={project.title}>
                <ProjectForm
                    key={project.id}
                    project={project}
                    clients={clients}
                />
            </FormPage>
        </>
    );
}

ProjectsEdit.layout = ({ project }: ProjectsEditProps) => ({
    breadcrumbs: [
        { title: 'Projects', href: index() },
        { title: 'Edit project', href: edit(project.id) },
    ],
});
