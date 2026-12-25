import { ArrowLeftRight } from 'lucide-react';
import { StatusButton, StatusControl } from '@/components/status-control';
import { useStatusChange } from '@/hooks/use-status-change';
import { status } from '@/routes/projects';
import type { ProjectListItem, ProjectStatus } from '@/types';

const OTHER: Record<ProjectStatus, ProjectStatus> = {
    active: 'completed',
    completed: 'active',
};

/** One click turns an active project into a completed one, and back. */
export function ProjectStatusToggle({
    project,
    onChanged,
}: {
    project: ProjectListItem;
    onChanged: () => void;
}) {
    const { saving, button, change } = useStatusChange<ProjectStatus>({
        name: project.title,
        url: status.url(project.id),
        onChanged,
    });
    const next = OTHER[project.status];

    return (
        <StatusControl status={project.status}>
            <StatusButton
                ref={button}
                loading={saving}
                aria-label={`Mark ${project.title} as ${next}`}
                title={`Mark as ${next}`}
                onClick={() => change(next)}
            >
                <ArrowLeftRight aria-hidden="true" />
            </StatusButton>
        </StatusControl>
    );
}
