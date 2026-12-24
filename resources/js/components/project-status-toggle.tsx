import { router } from '@inertiajs/react';
import { ArrowLeftRight } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { STATUS_STYLES, StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { projectUrls } from '@/lib/project-urls';
import type {
    ProjectListItem,
    ProjectStatus,
    ProjectStatusForm,
} from '@/types';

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
    const [saving, setSaving] = useState(false);
    const button = useRef<HTMLButtonElement>(null);
    const clicked = useRef(false);
    const next = OTHER[project.status];

    // The button is disabled while saving, which drops the keyboard focus: give it back.
    useEffect(() => {
        if (!saving && clicked.current) {
            clicked.current = false;

            if (document.activeElement === document.body) {
                button.current?.focus();
            }
        }
    }, [saving]);

    const fail = () => {
        toast.error(
            `Marking “${project.title}” as ${next} did not finish. The server had a problem or could not be reached. Try again in a moment.`,
        );

        // Stops Inertia's own error screen: the list stays.
        return false;
    };

    function toggle() {
        const data: ProjectStatusForm = { status: next };

        clicked.current = true;
        setSaving(true);
        router.patch(projectUrls.status(project.id), data, {
            preserveScroll: true,
            onSuccess: onChanged,
            onHttpException: fail,
            onNetworkError: fail,
            onFinish: () => setSaving(false),
        });
    }

    return (
        <Button
            ref={button}
            variant="ghost"
            size="sm"
            loading={saving}
            aria-label={`${STATUS_STYLES[project.status].label}. Mark ${project.title} as ${next}`}
            title={`Mark as ${next}`}
            onClick={toggle}
        >
            <StatusBadge status={project.status} />
            <ArrowLeftRight aria-hidden="true" />
        </Button>
    );
}
