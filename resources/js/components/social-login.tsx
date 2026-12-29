import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/social';
import type { SocialProvider } from '@/types';

const LABELS: Record<SocialProvider, string> = {
    google: 'Google',
    github: 'GitHub',
};

function GoogleMark() {
    return (
        <svg
            viewBox="0 0 24 24"
            aria-hidden="true"
            className="size-4 fill-current"
        >
            <path d="M23.5 12.27c0-.85-.08-1.67-.22-2.45H12v4.64h6.45a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.57-5.17 3.57-8.81ZM12 24c3.24 0 5.96-1.07 7.94-2.9l-3.88-3.02c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.95H1.28v3.11A12 12 0 0 0 12 24ZM5.29 14.28A7.2 7.2 0 0 1 4.91 12c0-.79.14-1.56.38-2.28V6.61H1.28a12 12 0 0 0 0 10.78l4.01-3.11ZM12 4.77c1.76 0 3.34.61 4.59 1.8l3.44-3.44A11.97 11.97 0 0 0 12 0 12 12 0 0 0 1.28 6.61l4.01 3.11C6.23 6.88 8.88 4.77 12 4.77Z" />
        </svg>
    );
}

function GitHubMark() {
    return (
        <svg
            viewBox="0 0 24 24"
            aria-hidden="true"
            className="size-4 fill-current"
        >
            <path d="M12 .3a12 12 0 0 0-3.8 23.38c.6.12.83-.26.83-.57v-2.23c-3.34.73-4.04-1.42-4.04-1.42-.55-1.39-1.33-1.76-1.33-1.76-1.09-.74.08-.73.08-.73 1.2.09 1.84 1.24 1.84 1.24 1.07 1.83 2.81 1.3 3.5 1 .1-.78.42-1.31.76-1.61-2.67-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.14-.3-.54-1.52.1-3.18 0 0 1-.32 3.3 1.23a11.5 11.5 0 0 1 6 0c2.28-1.55 3.29-1.23 3.29-1.23.64 1.66.24 2.88.12 3.18a4.65 4.65 0 0 1 1.23 3.22c0 4.61-2.8 5.62-5.48 5.92.42.36.81 1.1.81 2.22v3.29c0 .32.21.7.82.58A12 12 0 0 0 12 .3Z" />
        </svg>
    );
}

const MARKS: Record<SocialProvider, () => ReactNode> = {
    google: GoogleMark,
    github: GitHubMark,
};

/**
 * "Continue with Google / GitHub" under the email form. Shows only the providers the server has
 * keys for, so with no keys set nothing appears. These are plain links, not Inertia visits,
 * because the browser has to leave the app for the provider's sign-in page.
 * `tabIndex` matches the page's link below the form, so the keyboard reaches these first.
 */
export default function SocialLogin({
    providers,
    tabIndex,
}: {
    providers: SocialProvider[];
    tabIndex?: number;
}) {
    const error = usePage().props.errors?.social;

    if (providers.length === 0 && !error) {
        return null;
    }

    return (
        <div className="grid gap-4">
            {providers.length > 0 && (
                <>
                    <div className="flex items-center gap-3 text-xs text-muted-foreground">
                        <span className="h-px flex-1 bg-border" />
                        or
                        <span className="h-px flex-1 bg-border" />
                    </div>

                    <div className="grid gap-2">
                        {providers.map((provider) => {
                            const Mark = MARKS[provider];

                            return (
                                <Button
                                    key={provider}
                                    asChild
                                    variant="outline"
                                    className="w-full"
                                >
                                    <a
                                        href={redirect.url({ provider })}
                                        tabIndex={tabIndex}
                                        data-test={`social-${provider}`}
                                    >
                                        <Mark />
                                        Continue with {LABELS[provider]}
                                    </a>
                                </Button>
                            );
                        })}
                    </div>
                </>
            )}

            <InputError role="alert" message={error} className="text-center" />
        </div>
    );
}
