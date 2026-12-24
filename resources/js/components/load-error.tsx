import { CircleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

/** Shown in place of a list that did not load. `what` is the list's name: "clients". */
export function LoadError({
    what,
    retrying,
    onRetry,
}: {
    what: string;
    retrying: boolean;
    onRetry: () => void;
}) {
    return (
        <Alert variant="destructive">
            <CircleAlert aria-hidden="true" />
            <AlertTitle>The {what} did not load</AlertTitle>
            <AlertDescription className="gap-3">
                <p>
                    The server had a problem or could not be reached. Try again
                    in a moment.
                </p>
                <Button
                    variant="outline"
                    size="sm"
                    className="text-foreground"
                    loading={retrying}
                    onClick={onRetry}
                >
                    Try again
                </Button>
            </AlertDescription>
        </Alert>
    );
}
