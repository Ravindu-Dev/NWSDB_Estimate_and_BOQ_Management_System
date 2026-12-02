import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    Building2,
    FolderOpen,
    History,
    IdCard,
    LayoutGrid,
    ShieldCheck,
    Users,
    UsersRound,
    Waves,
} from 'lucide-react';
import { dashboard } from '@/routes';

export default function Dashboard() {
    const { auth } = usePage().props;
    const actions = [
        {
            permission: 'projects.view',
            title: 'My projects',
            description:
                'Prepare estimates and bills for the projects assigned to you.',
            href: '/projects',
            icon: FolderOpen,
            tone: 'blue',
            action: 'Open projects',
        },
        {
            permission: 'users.manage',
            title: 'Employees',
            description:
                'Manage employee accounts, passwords and access assignments.',
            href: '/administration/users',
            icon: Users,
            tone: 'blue',
            action: 'Manage employees',
        },
        {
            permission: 'projects.members.manage',
            title: 'Project membership',
            description:
                'Connect the right people to projects within your office scope.',
            href: '/administration/project-memberships',
            icon: UsersRound,
            tone: 'teal',
            action: 'Manage membership',
        },
        {
            permission: 'roles.manage',
            title: 'Roles & permissions',
            description:
                'Review role defaults and individual employee permissions.',
            href: '/administration/roles',
            icon: ShieldCheck,
            tone: 'violet',
            action: 'Review access',
        },
        {
            permission: 'organizations.manage',
            title: 'Organizational units',
            description: 'Organise offices and the teams working within them.',
            href: '/administration/organizations',
            icon: Building2,
            tone: 'amber',
            action: 'Manage offices',
        },
        {
            permission: 'audit_logs.view',
            title: 'Audit history',
            description:
                'Follow recorded account, project and estimate activity.',
            href: '/administration/audit',
            icon: History,
            tone: 'slate',
            action: 'View history',
        },
    ].filter((action) => auth.permissions.includes(action.permission));
    const primary = actions[0];
    const roleNames = auth.roles ?? [];
    const firstName = auth.user.name.split(' ')[0];

    return (
        <>
            <Head title="Dashboard" />
            <div className="page-container space-y-8">
                <section className="dashboard-hero relative isolate overflow-hidden rounded-2xl p-6 text-white sm:p-8 lg:p-10">
                    <div
                        className="water-contours pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-40"
                        aria-hidden="true"
                    />
                    <div className="relative flex flex-wrap items-center justify-between gap-8">
                        <div className="max-w-xl space-y-4">
                            <div className="flex items-center gap-2 text-[10px] font-semibold tracking-[0.2em] text-sky-200 uppercase">
                                <Waves className="size-4" /> NWSDB · ESTIMATE
                                &amp; BOQ MANAGEMENT
                            </div>
                            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                                Welcome back, {firstName}.
                            </h1>
                            <p className="max-w-lg text-sm leading-7 text-slate-300">
                                Your workspace for project estimates, bills of
                                quantities and the people behind them.
                            </p>
                            {primary && (
                                <Link
                                    href={primary.href}
                                    className="inline-flex items-center gap-3 rounded-xl bg-sky-400 px-5 py-3 text-sm font-semibold text-slate-950 transition-colors hover:bg-sky-300"
                                >
                                    {primary.action}
                                    <ArrowRight className="size-4" />
                                </Link>
                            )}
                        </div>
                        <div className="hidden max-w-72 min-w-52 space-y-3 rounded-2xl border border-white/15 bg-white/[0.06] p-5 backdrop-blur-sm lg:block">
                            <div className="flex items-center gap-2 text-[10px] font-semibold tracking-[0.14em] text-sky-200 uppercase">
                                <Building2 className="size-3.5" />
                                Your office
                            </div>
                            <p className="text-lg font-semibold">
                                {auth.office || 'Office assigned'}
                            </p>
                            <div className="h-px bg-white/10" />
                            <p className="text-xs leading-5 text-slate-300">
                                {roleNames.length
                                    ? roleNames.join(' · ')
                                    : 'No role assigned'}
                            </p>
                        </div>
                    </div>
                </section>
                <div className="grid gap-4 sm:grid-cols-3">
                    <div className="account-summary">
                        <span className="summary-icon">
                            <IdCard className="size-5" />
                        </span>
                        <div>
                            <p className="summary-label">Employee number</p>
                            <p className="summary-value">
                                {auth.user.employee_number}
                            </p>
                        </div>
                    </div>
                    <div className="account-summary">
                        <span className="summary-icon">
                            <Building2 className="size-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="summary-label">Assigned office</p>
                            <p className="summary-value truncate">
                                {auth.office || 'Office assigned'}
                            </p>
                        </div>
                    </div>
                    <div className="account-summary">
                        <span className="summary-icon">
                            <LayoutGrid className="size-5" />
                        </span>
                        <div>
                            <p className="summary-label">
                                Available workspaces
                            </p>
                            <p className="summary-value">
                                {actions.length.toString().padStart(2, '0')}
                            </p>
                        </div>
                    </div>
                </div>
                <section className="space-y-5">
                    <div className="flex items-end justify-between gap-4">
                        <div>
                            <p className="mb-1 text-[10px] font-semibold tracking-[0.16em] text-primary uppercase">
                                Your workspace
                            </p>
                            <h2 className="text-xl font-bold tracking-tight">
                                What would you like to work on?
                            </h2>
                        </div>
                        <span className="hidden text-xs text-muted-foreground sm:block">
                            Access based on your permissions
                        </span>
                    </div>
                    {actions.length ? (
                        <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                            {actions.map((action) => (
                                <Link
                                    href={action.href}
                                    key={action.href}
                                    className="workspace-card group flex flex-col gap-5 rounded-2xl border border-border bg-card p-6"
                                >
                                    <div className="flex items-center justify-between">
                                        <span
                                            className="workspace-icon"
                                            data-tone={action.tone}
                                        >
                                            <action.icon className="size-5" />
                                        </span>
                                        <ArrowUpRight className="size-4 text-muted-foreground/60 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-primary" />
                                    </div>
                                    <div className="flex-1 space-y-2">
                                        <h3 className="text-base font-bold tracking-tight">
                                            {action.title}
                                        </h3>
                                        <p className="text-[13px] leading-6 text-muted-foreground">
                                            {action.description}
                                        </p>
                                    </div>
                                    <span className="flex items-center gap-2 border-t border-border pt-4 text-xs font-semibold text-primary">
                                        {action.action}
                                        <ArrowRight className="size-3.5" />
                                    </span>
                                </Link>
                            ))}
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-border bg-card p-8 text-sm leading-relaxed text-muted-foreground">
                            No workspace permissions have been assigned to your
                            account. Contact your administrator to request
                            access.
                        </div>
                    )}
                </section>
                <footer className="flex flex-wrap justify-between gap-2 border-t border-border pt-5 text-[11px] text-muted-foreground">
                    <span>National Water Supply &amp; Drainage Board</span>
                    <span>EstiBOQ · Estimate &amp; BOQ Management</span>
                </footer>
            </div>
        </>
    );
}

Dashboard.layout = { breadcrumbs: [{ title: 'Dashboard', href: dashboard() }] };
