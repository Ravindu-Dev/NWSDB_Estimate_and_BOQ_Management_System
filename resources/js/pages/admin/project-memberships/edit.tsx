import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout from '@/components/admin-layout';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ProjectMetadata } from '@/types/projects';

type Member = {
    id: number;
    name: string;
    employee_number: string;
    has_access?: boolean;
};

export default function ProjectMembers({
    project,
    members,
    candidates,
    search,
    canOpenProject,
}: {
    project: ProjectMetadata;
    members: Member[];
    candidates: Member[];
    search: string;
    canOpenProject: boolean;
}) {
    const [query, setQuery] = useState(search);
    const add = useForm({ user_id: '' });
    const remove = useForm({});
    const base = '/administration/project-memberships/' + project.id;

    return (
        <>
            <Head title={'Members - ' + project.name} />
            <AdminLayout
                title={project.name}
                description={
                    project.office +
                    ' · ' +
                    (project.contract_number || 'No contract number')
                }
            >
                <div className="flex flex-wrap gap-3">
                    <Button variant="outline" asChild>
                        <Link href="/administration/project-memberships">
                            All memberships
                        </Link>
                    </Button>
                    {canOpenProject && (
                        <Button variant="outline" asChild>
                            <Link href={'/projects/' + project.id}>
                                Open project
                            </Link>
                        </Button>
                    )}
                </div>
                <p className="text-sm text-muted-foreground">
                    Membership works together with an employee’s permissions and
                    office assignment. Adding a member does not grant
                    permissions.
                </p>
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                {[
                                    'Employee number',
                                    'Name',
                                    'Project access',
                                    'Action',
                                ].map((heading) => (
                                    <th className="p-3" key={heading}>
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {members.map((member) => (
                                <tr key={member.id} className="border-t">
                                    <td className="p-3">
                                        {member.employee_number}
                                    </td>
                                    <td className="p-3">{member.name}</td>
                                    <td className="p-3">
                                        {member.has_access
                                            ? 'Available'
                                            : 'Currently unavailable'}
                                    </td>
                                    <td className="p-3">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={remove.processing}
                                            onClick={() =>
                                                remove.delete(
                                                    base +
                                                        '/members/' +
                                                        member.id,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Remove member
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                            {members.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        No members assigned.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <section className="max-w-2xl space-y-4">
                    <h2 className="font-semibold">Add a member</h2>
                    <p className="text-sm text-muted-foreground">
                        Select an active employee in this office with project
                        viewing permission. Search by name or employee number to
                        narrow the list.
                    </p>
                    <form
                        className="flex gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                base + '/edit',
                                { search: query },
                                { preserveState: true, preserveScroll: true },
                            );
                        }}
                    >
                        <Input
                            aria-label="Search eligible employees"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Name or employee number"
                        />
                        <Button variant="outline">Search</Button>
                    </form>
                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            add.transform((data) => ({
                                user_id: Number(data.user_id),
                            }));
                            add.post(base + '/members', {
                                preserveScroll: true,
                                onSuccess: () => add.reset(),
                            });
                        }}
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="user_id">Employee</Label>
                            <select
                                id="user_id"
                                className="h-10 rounded-lg border border-input bg-card px-3 text-sm"
                                required
                                value={add.data.user_id}
                                onChange={(event) =>
                                    add.setData('user_id', event.target.value)
                                }
                            >
                                <option value="">Choose an employee</option>
                                {candidates.map((candidate) => (
                                    <option
                                        key={candidate.id}
                                        value={candidate.id}
                                    >
                                        {candidate.employee_number} -{' '}
                                        {candidate.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={add.errors.user_id} />
                        </div>
                        {candidates.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No eligible employees match this search.
                            </p>
                        )}
                        <Button
                            disabled={add.processing || candidates.length === 0}
                        >
                            Add member
                        </Button>
                    </form>
                </section>
            </AdminLayout>
        </>
    );
}
