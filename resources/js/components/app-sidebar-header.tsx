import { Link, usePage } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import ThemeToggle from '@/components/theme-toggle';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage().props;
    return (
        <header className="app-topbar sticky top-0 z-30 flex h-[76px] shrink-0 items-center justify-between gap-4 border-b border-border bg-card/90 px-4 backdrop-blur-xl md:px-8">
            <div className="flex min-w-0 items-center gap-3">
                <SidebarTrigger className="-ml-1 shrink-0 rounded-lg text-muted-foreground" />
                <div className="h-5 w-px shrink-0 bg-border" />
                <div className="min-w-0 overflow-hidden">
                    {breadcrumbs.length ? (
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    ) : (
                        <span className="text-sm font-medium">Workspace</span>
                    )}
                </div>
            </div>
            <div className="flex shrink-0 items-center gap-3">
                {auth.office && (
                    <div className="hidden max-w-56 items-center gap-2 rounded-full border border-border bg-muted/70 px-3 py-1.5 text-xs font-medium text-muted-foreground lg:flex">
                        <Building2 className="size-3.5 shrink-0 text-primary" />
                        <span className="truncate">{auth.office}</span>
                    </div>
                )}
                <ThemeToggle />
                <Link
                    href="/settings/profile"
                    className="flex items-center gap-3 rounded-xl py-1 pr-2 pl-1 transition-colors hover:bg-muted"
                    aria-label="Open your profile"
                >
                    <div className="hidden max-w-40 text-right sm:block">
                        <p className="truncate text-xs font-semibold">
                            {auth.user.name}
                        </p>
                        <p className="text-[10px] text-muted-foreground">
                            Employee {auth.user.employee_number}
                        </p>
                    </div>
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-sm font-bold text-primary">
                        {auth.user.name.charAt(0).toUpperCase()}
                    </span>
                </Link>
            </div>
        </header>
    );
}
