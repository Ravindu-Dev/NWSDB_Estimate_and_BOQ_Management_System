import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    FolderOpen,
    History,
    LayoutDashboard,
    ShieldCheck,
    Users,
    UsersRound,
    Waves,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage().props;
    const workspaces: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutDashboard },
    ];
    if (auth.permissions.includes('projects.view')) {
        workspaces.push({
            title: 'My projects',
            href: '/projects',
            icon: FolderOpen,
        });
    }
    const administration = [
        {
            permission: 'projects.members.manage',
            title: 'Project membership',
            href: '/administration/project-memberships',
            icon: UsersRound,
        },
        {
            permission: 'users.manage',
            title: 'Employees',
            href: '/administration/users',
            icon: Users,
        },
        {
            permission: 'roles.manage',
            title: 'Roles & permissions',
            href: '/administration/roles',
            icon: ShieldCheck,
        },
        {
            permission: 'organizations.manage',
            title: 'Organizational units',
            href: '/administration/organizations',
            icon: Building2,
        },
        {
            permission: 'audit_logs.view',
            title: 'Audit history',
            href: '/administration/audit',
            icon: History,
        },
    ].filter((item) => auth.permissions.includes(item.permission));

    return (
        <Sidebar
            collapsible="icon"
            variant="sidebar"
            className="nwsdb-sidebar border-r border-sidebar-border"
        >
            <SidebarHeader className="border-b border-sidebar-border px-4 py-6 group-data-[collapsible=icon]:px-1">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="h-auto rounded-xl p-1 group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:p-0! hover:bg-transparent"
                        >
                            <Link
                                href={dashboard()}
                                prefetch
                                aria-label="EstiBOQ dashboard"
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent className="gap-7 py-6">
                <NavMain items={workspaces} label="Workspace" />
                <NavMain items={administration} label="Administration" />
                <div className="mx-6 mt-auto space-y-3 rounded-xl border border-white/10 bg-white/[0.03] p-4 text-slate-400 group-data-[collapsible=icon]:hidden">
                    <Waves className="size-6 text-sky-400" />
                    <p className="text-xs leading-relaxed">
                        National Water Supply &amp; Drainage Board
                    </p>
                    <p className="text-[10px] tracking-[0.14em] text-slate-500 uppercase">
                        Sri Lanka
                    </p>
                </div>
            </SidebarContent>
            <SidebarFooter className="border-t border-sidebar-border p-3">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
