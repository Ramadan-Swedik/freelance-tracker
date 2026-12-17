import { Head, Link } from '@inertiajs/react';
import { FloatingLogo } from '@/components/floating-logo';
import { GalaxyBackground } from '@/components/galaxy-background';
import { Button } from '@/components/ui/button';
import { login, register } from '@/routes';

const enter =
    'animate-in fade-in slide-in-from-bottom-2 fill-mode-both duration-700 motion-reduce:animate-none';

export default function Welcome() {
    return (
        <>
            <Head title="Welcome" />
            <div className="dark relative isolate flex min-h-svh flex-col overflow-hidden text-foreground">
                <GalaxyBackground />

                <main className="flex flex-1 flex-col items-center justify-center gap-8 px-4 py-10 text-center">
                    <FloatingLogo className="w-36 sm:w-48 md:w-56" />

                    <div className={`space-y-3 ${enter} delay-150`}>
                        <h1 className="text-brand-gradient text-4xl font-bold tracking-tight sm:text-5xl">
                            Freelance
                        </h1>
                        <p className="text-lg font-medium text-foreground">
                            Client &amp; Invoice Tracker
                        </p>
                        <p className="mx-auto max-w-md text-sm text-muted-foreground sm:text-base">
                            Keep every client, project and invoice in one place,
                            and see who owes you at a glance.
                        </p>
                    </div>

                    <div
                        className={`flex w-full max-w-xs flex-col gap-3 sm:w-auto sm:max-w-none sm:flex-row ${enter} delay-300`}
                    >
                        <Button asChild size="lg">
                            <Link href={register()}>Create account</Link>
                        </Button>
                        <Button
                            asChild
                            size="lg"
                            variant="outline"
                            className="bg-transparent"
                        >
                            <Link href={login()}>Log in</Link>
                        </Button>
                    </div>
                </main>
            </div>
        </>
    );
}
