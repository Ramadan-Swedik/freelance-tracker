import { renderToStaticMarkup } from 'react-dom/server';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { SidebarProvider } from '@/components/ui/sidebar';
import { TooltipProvider } from '@/components/ui/tooltip';
import { AppSidebar } from './app-sidebar';

const { links, setOpenMobile } = vi.hoisted(() => ({
    links: [] as (() => void)[],
    setOpenMobile: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({ url: '/clients', props: { auth: { user: null } } }),
    Link: ({ onClick }: { onClick?: () => void }) => {
        links.push(onClick ?? (() => {}));

        return null;
    },
}));

vi.mock('@/components/ui/sidebar', async (original) => ({
    ...(await original<typeof import('@/components/ui/sidebar')>()),
    useSidebar: () => ({ setOpenMobile }),
}));

afterEach(() => vi.unstubAllGlobals());

describe('sidebar', () => {
    it('closes the phone menu when any of its links is followed', () => {
        renderToStaticMarkup(
            <TooltipProvider>
                <SidebarProvider>
                    <AppSidebar />
                </SidebarProvider>
            </TooltipProvider>,
        );
        // These tests run without a browser; following a link needs these two.
        vi.stubGlobal('window', { clearTimeout });
        vi.stubGlobal('document', {
            body: { style: { removeProperty: vi.fn() } },
        });

        // The logo, Dashboard, Clients and Projects.
        expect(links.length).toBeGreaterThanOrEqual(4);

        for (const follow of links) {
            setOpenMobile.mockClear();
            follow();
            expect(setOpenMobile).toHaveBeenCalledWith(false);
        }
    });
});
