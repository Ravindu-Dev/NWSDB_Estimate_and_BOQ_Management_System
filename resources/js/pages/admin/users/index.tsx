import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout from '@/components/admin-layout';
import AdminPagination from '@/components/admin-pagination';
import type { Pagination } from '@/components/admin-pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type EmployeeRow = {
    id: number;
    name: string;
    employee_number: string;
    office: string;
    is_active: boolean;
    roles: string[];
    can_update: boolean;
};

export default function Users({
    users,
    search,
}: {
    users: Pagination & { data: EmployeeRow[] };
    search: string;
}) {
    const [query, setQuery] = useState(search);
    return (
        <>
            <Head title="Employee administration" />
            <AdminLayout
                title="Employees"
                description="Manage accounts within your office and its child offices."
            >
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                '/administration/users',
                                { search: query },
                                { preserveState: true },
                            );
                        }}
                        className="flex gap-2"
                    >
                        <Input
                            aria-label="Search employees"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Name or employee number"
                        />
                        <Button variant="outline">Search</Button>
                    </form>
                    <Button asChild>
                        <Link href="/administration/users/create">
                            New employee
                        </Link>
                    </Button>
                </div>
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                {[
                                    'Employee number',
                                    'Name',
                                    'Office',
                                    'Roles',
                                    'Status',
                                    'Action',
                                ].map((heading) => (
                                    <th key={heading} className="p-3">
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {users.data.map((user) => (
                                <tr key={user.id} className="border-t">
                                    <td className="p-3">
                                        {user.employee_number}
                                    </td>
                                    <td className="p-3">{user.name}</td>
                                    <td className="p-3">{user.office}</td>
                                    <td className="p-3">
                                        {user.roles.join(', ') ||
                                            'No role assigned'}
                                    </td>
                                    <td className="p-3">
                                        {user.is_active ? 'Active' : 'Inactive'}
                                    </td>
                                    <td className="p-3">
                                        {user.can_update && (
                                            <Link
                                                className="underline"
                                                href={
                                                    '/administration/users/' +
                                                    user.id +
                                                    '/edit'
                                                }
                                            >
                                                Manage
                                            </Link>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {users.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        No employees found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <AdminPagination page={users} />
            </AdminLayout>
        </>
    );
}
