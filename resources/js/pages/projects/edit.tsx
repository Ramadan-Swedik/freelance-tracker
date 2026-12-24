import { Head } from '@inertiajs/react';
import { ProjectForm } from '@/components/project-form';
import { projectUrls } from '@/lib/project-urls';
import type { ProjectsEditProps } from '@/types';

export default function ProjectsEdit({ project, clients }: ProjectsEditProps) {
    return (
        <>
            <Head title={`Edit ${project.title}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="grid gap-1">
                    <h1 className="text-xl font-semibold tracking-tight text-heading">
                        Edit project
                    </h1>
                    <p className="text-sm wrap-anywhere text-muted-foreground">
                        {project.title}
                    </p>
                </div>
                <ProjectForm
                    key={project.id}
                    project={project}
                    clients={clients}
                />
            </div>
        </>
    );
}

ProjectsEdit.layout = ({ project }: ProjectsEditProps) => ({
    breadcrumbs: [
        { title: 'Projects', href: projectUrls.index },
        { title: 'Edit project', href: projectUrls.edit(project.id) },
    ],
});
