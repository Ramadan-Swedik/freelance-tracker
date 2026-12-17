import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col bg-background">
            <header className="p-4 md:p-6">
                <Link
                    href={home()}
                    className="inline-flex items-center gap-1 rounded-md p-1 outline-none focus-visible:ring-3 focus-visible:ring-ring/50"
                >
                    <AppLogo />
                </Link>
            </header>

            <main className="flex flex-1 items-center justify-center px-4 pb-16 md:px-10">
                <div className="w-full max-w-sm rounded-lg border bg-card p-6 shadow-xs md:p-8">
                    <div className="flex flex-col gap-8">
                        <div className="space-y-2 text-center">
                            <h1 className="text-xl font-semibold text-heading">
                                {title}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                        {children}
                    </div>
                </div>
            </main>
        </div>
    );
}
