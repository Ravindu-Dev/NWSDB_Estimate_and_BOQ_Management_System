import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    label = 'Workspace',
}: {
    items: NavItem[];
    label?: string;
}) {
    const { currentUrl } = useCurrentUrl();
    const { isMobile, setOpenMobile } = useSidebar();

    if (items.length === 0) {
        return null;
    }

    return (
        <SidebarGroup className="px-3 py-0">
            <SidebarGroupLabel className="mb-2 px-3 text-[10px] font-semibold tracking-[0.16em] text-slate-400 uppercase">
                {label}
            </SidebarGroupLabel>
            <SidebarMenu className="gap-1.5">
                {items.map((item) => {
                    const target = toUrl(item.href).split('?')[0];
                    const active =
                        currentUrl === target ||
                        currentUrl.startsWith(target + '/');
                    return (
                        <SidebarMenuItem
                            key={item.title}
                            className="group-data-[collapsible=icon]:flex group-data-[collapsible=icon]:justify-center"
                        >
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: item.title }}
                                className="workspace-nav-link h-11 rounded-xl px-3 text-[13px] font-medium"
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                    onClick={() => {
                                        if (isMobile) {
                                            setOpenMobile(false);
                                        }
                                    }}
                                >
                                    {item.icon && (
                                        <item.icon className="size-[18px]" />
                                    )}
                                    <span>{item.title}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
