import { router } from '@inertiajs/react';
import { CircleAlert, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

/** The delete button of a list row. It asks first, and deletes only after a second "Delete". */
export function DeleteButton({
    name,
    warning,
    url,
    onDeleted,
}: {
    /** What is deleted, as the user knows it: the client's name. */
    name: string;
    warning: string;
    url: string;
    onDeleted: () => void;
}) {
    const [open, setOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [failed, setFailed] = useState(false);
    const confirmButton = useRef<HTMLButtonElement>(null);

    // The button is disabled while deleting, which drops the keyboard focus: give it back to retry.
    useEffect(() => {
        if (failed && !deleting) {
            confirmButton.current?.focus();
        }
    }, [failed, deleting]);

    const fail = () => {
        setFailed(true);

        // Stops Inertia's own error screen: the dialog stays open and says what happened.
        return false;
    };

    function destroy() {
        setFailed(false);
        setDeleting(true);
        router.delete(url, {
            onSuccess: () => {
                setOpen(false);
                onDeleted();
            },
            onHttpException: fail,
            onNetworkError: fail,
            onFinish: () => setDeleting(false),
        });
    }

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (!deleting) {
                    setOpen(next);
                    setFailed(false);
                }
            }}
        >
            <DialogTrigger asChild>
                <Button
                    variant="outline"
                    size="icon"
                    className="text-destructive-foreground hover:text-destructive-foreground"
                    aria-label={`Delete ${name}`}
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </DialogTrigger>
            <DialogContent role="alertdialog">
                <DialogHeader>
                    <DialogTitle className="px-4 leading-snug wrap-anywhere sm:pl-0">
                        Delete {name}?
                    </DialogTitle>
                    <DialogDescription>{warning}</DialogDescription>
                </DialogHeader>

                {failed && (
                    <Alert variant="destructive">
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>The delete did not finish</AlertTitle>
                        <AlertDescription>
                            The server had a problem or could not be reached.
                            Try again in a moment.
                        </AlertDescription>
                    </Alert>
                )}

                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="outline" disabled={deleting}>
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        ref={confirmButton}
                        variant="destructive"
                        loading={deleting}
                        onClick={destroy}
                    >
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
