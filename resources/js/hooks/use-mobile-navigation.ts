import { useCallback } from 'react';
import { useSidebar } from '@/components/ui/sidebar';

export type CleanupFn = () => void;

/** Call it when a menu link is followed: the phone menu must not stay open over the new page. */
export function useMobileNavigation(): CleanupFn {
    const { setOpenMobile } = useSidebar();

    return useCallback(() => {
        setOpenMobile(false);

        // Remove pointer-events style from body...
        document.body.style.removeProperty('pointer-events');
    }, [setOpenMobile]);
}
