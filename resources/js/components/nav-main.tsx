import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import type { NavItem } from '@/types';

/** A section whose page is not built yet: shown, but not clickable. */
export type UpcomingNavItem = { title: string; icon: LucideIcon };

const activeClass =
    'data-[active=true]:bg-sidebar-primary data-[active=true]:text-sidebar-primary-foreground data-[active=true]:hover:bg-sidebar-primary data-[active=true]:hover:text-sidebar-primary-foreground';

export function NavMain({
    items,
    upcoming = [],
}: {
    items: NavItem[];
    upcoming?: UpcomingNavItem[];
}) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const closeMobileMenu = useMobileNavigation();

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>Workspace</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={isCurrentOrParentUrl(item.href)}
                            tooltip={{ children: item.title }}
                            className={activeClass}
                        >
                            <Link
                                href={item.href}
                                prefetch
                                onClick={closeMobileMenu}
                            >
                                {item.icon && <item.icon />}
                                <span>{item.title}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
                {upcoming.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton disabled>
                            <item.icon />
                            <span>{item.title}</span>
                        </SidebarMenuButton>
                        <SidebarMenuBadge className="text-muted-foreground">
                            Soon
                        </SidebarMenuBadge>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
