import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { GalaxyBackground } from '@/components/galaxy-background';
import { SidebarProvider } from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import type { AppVariant } from '@/types';

type Props = {
    children: ReactNode;
    variant?: AppVariant;
};

export function AppShell({ children, variant = 'sidebar' }: Props) {
    const isOpen = usePage().props.sidebarOpen;
    const { galaxy } = useAppearance();

    if (variant === 'header') {
        return (
            <div className="flex min-h-screen w-full flex-col">{children}</div>
        );
    }

    return (
        <SidebarProvider defaultOpen={isOpen} className="galaxy:isolate">
            {galaxy && <GalaxyBackground still />}
            {children}
        </SidebarProvider>
    );
}
