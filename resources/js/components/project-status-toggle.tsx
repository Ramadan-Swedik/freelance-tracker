import { ArrowLeftRight } from 'lucide-react';
import { STATUS_STYLES, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useStatusChange } from '@/hooks/use-status-change';
import { projectUrls } from '@/lib/project-urls';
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
        url: projectUrls.status(project.id),
        onChanged,
    });
    const next = OTHER[project.status];

    return (
        <Button
            ref={button}
            variant="ghost"
            size="sm"
            loading={saving}
            aria-label={`${STATUS_STYLES[project.status].label}. Mark ${project.title} as ${next}`}
            title={`Mark as ${next}`}
            onClick={() => change(next)}
        >
            <StatusBadge status={project.status} />
            <ArrowLeftRight aria-hidden="true" />
        </Button>
    );
}
