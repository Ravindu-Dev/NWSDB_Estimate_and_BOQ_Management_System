import { Head, Link } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import { Button } from '@/components/ui/button';

type RoleRow = {
    id: number;
    name: string;
    is_system: boolean;
    permissions: string[];
    can_update: boolean;
};
export default function Roles({ roles }: { roles: RoleRow[] }) {
    return (
        <>
            <Head title="Roles and permissions" />
            <AdminLayout
                title="Roles and permissions"
                description="Preset roles retain their initial defaults. Custom roles apply within the office where they are created."
            >
                <p className="text-sm text-muted-foreground">
                    System Administrators can delegate the preset engineering
                    permissions without automatically receiving access to
                    estimate contents. Engineer/QS preparation exceptions are
                    not enabled.
                </p>
                <Button asChild>
                    <Link href="/administration/roles/create">
                        New custom role
                    </Link>
                </Button>
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                <th className="p-3">Role</th>
                                <th className="p-3">Permissions</th>
                                <th className="p-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            {roles.map((role) => (
                                <tr key={role.id} className="border-t">
                                    <td className="p-3">
                                        {role.name}
                                        <span className="block text-xs text-muted-foreground">
                                            {role.is_system
                                                ? 'Preset'
                                                : 'Custom'}
                                        </span>
                                    </td>
                                    <td className="p-3">
                                        {role.permissions.join(', ') ||
                                            'No permissions'}
                                    </td>
                                    <td className="p-3">
                                        {role.can_update && (
                                            <Link
                                                className="underline"
                                                href={
                                                    '/administration/roles/' +
                                                    role.id +
                                                    '/edit'
                                                }
                                            >
                                                Edit
                                            </Link>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </AdminLayout>
        </>
    );
}
