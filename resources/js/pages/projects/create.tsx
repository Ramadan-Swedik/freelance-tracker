import { Head } from '@inertiajs/react';
import { AddClientFirst } from '@/components/add-client-first';
import { FormPage } from '@/components/form-page';
import { ProjectForm } from '@/components/project-form';
import { create, index } from '@/routes/projects';
import type { ProjectsCreateProps } from '@/types';

export default function ProjectsCreate({ clients }: ProjectsCreateProps) {
    return (
        <>
            <Head title="New project" />
            <FormPage title="New project">
                {clients.length > 0 ? (
                    <ProjectForm clients={clients} />
                ) : (
                    <AddClientFirst />
                )}
            </FormPage>
        </>
    );
}

ProjectsCreate.layout = {
    breadcrumbs: [
        { title: 'Projects', href: index() },
        { title: 'New project', href: create() },
    ],
};
