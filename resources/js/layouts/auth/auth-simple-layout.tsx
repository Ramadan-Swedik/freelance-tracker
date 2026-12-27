import AppLogo from '@/components/app-logo';
import { GalaxyBackground } from '@/components/galaxy-background';
import { cn } from '@/lib/utils';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
    intro = false,
}: AuthLayoutProps) {
    return (
        <div
            className={cn(
                'dark relative isolate flex min-h-svh flex-col overflow-hidden text-foreground',
                intro && 'auth-intro',
            )}
        >
            <GalaxyBackground />

            {/* The bright cloud drifts behind this header, so its grey text is lighter here. */}
            <header className="flex items-center gap-1 p-5 [--muted-foreground:var(--foreground)] md:p-7">
                <AppLogo />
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
