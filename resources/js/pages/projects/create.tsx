import { Head } from '@inertiajs/react';
import { AddClientFirst } from '@/components/add-client-first';
import { ProjectForm } from '@/components/project-form';
import { projectUrls } from '@/lib/project-urls';
import type { ProjectsCreateProps } from '@/types';

export default function ProjectsCreate({ clients }: ProjectsCreateProps) {
    return (
        <>
            <Head title="New project" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold tracking-tight text-heading">
                    New project
                </h1>
                {clients.length > 0 ? (
                    <ProjectForm clients={clients} />
                ) : (
                    <AddClientFirst />
                )}
            </div>
        </>
    );
}

ProjectsCreate.layout = {
    breadcrumbs: [
        { title: 'Projects', href: projectUrls.index },
        { title: 'New project', href: projectUrls.create },
    ],
};
