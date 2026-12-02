import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import { useCurrentUrl } from '@/hooks/use-current-url';

export default function AdminLayout({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    const { auth } = usePage().props;
    const { currentUrl } = useCurrentUrl();
    const links = [
        ['users.manage', 'Employees', '/administration/users'],
        [
            'projects.members.manage',
            'Project membership',
            '/administration/project-memberships',
        ],
        ['roles.manage', 'Roles & permissions', '/administration/roles'],
        [
            'organizations.manage',
            'Organizational units',
            '/administration/organizations',
        ],
        ['audit_logs.view', 'Audit history', '/administration/audit'],
    ];

    return (
        <div className="page-container space-y-7">
            <Heading title={title} description={description} />
            <nav
                aria-label="Administration"
                className="admin-tabs flex gap-1 overflow-x-auto rounded-xl border border-border bg-card p-1.5 shadow-sm"
            >
                {links
                    .filter(([permission]) =>
                        auth.permissions.includes(permission),
                    )
                    .map(([, label, href]) => {
                        const active =
                            currentUrl === href ||
                            currentUrl.startsWith(href + '/');
                        return (
                            <Link
                                key={href}
                                href={href}
                                aria-current={active ? 'page' : undefined}
                                className={
                                    'shrink-0 rounded-lg px-4 py-2.5 text-xs font-semibold transition-colors ' +
                                    (active
                                        ? 'bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground')
                                }
                            >
                                {label}
                            </Link>
                        );
                    })}
            </nav>
            {children}
        </div>
    );
}
