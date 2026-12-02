import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout from '@/components/admin-layout';
import AdminPagination from '@/components/admin-pagination';
import type { Pagination } from '@/components/admin-pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { ProjectRow } from '@/types/projects';

export default function ProjectMemberships({
    projects,
    search,
}: {
    projects: Pagination & { data: ProjectRow[] };
    search: string;
}) {
    const [query, setQuery] = useState(search);
    return (
        <>
            <Head title="Project membership" />
            <AdminLayout
                title="Project membership"
                description="Manage members of projects within your administration scope."
            >
                <form
                    className="flex max-w-lg gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.get(
                            '/administration/project-memberships',
                            { search: query },
                            { preserveState: true },
                        );
                    }}
                >
                    <Input
                        aria-label="Search projects"
                        placeholder="Project or contract number"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                    />
                    <Button variant="outline">Search</Button>
                </form>
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                {[
                                    'Project',
                                    'Contract number',
                                    'Office',
                                    'Members',
                                    'Action',
                                ].map((heading) => (
                                    <th key={heading} className="p-3">
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {projects.data.map((project) => (
                                <tr key={project.id} className="border-t">
                                    <td className="p-3 font-medium">
                                        {project.name}
                                    </td>
                                    <td className="p-3">
                                        {project.contract_number ||
                                            'Not specified'}
                                    </td>
                                    <td className="p-3">{project.office}</td>
                                    <td className="p-3">
                                        {project.members_count}
                                    </td>
                                    <td className="p-3">
                                        <Link
                                            className="underline"
                                            href={
                                                '/administration/project-memberships/' +
                                                project.id +
                                                '/edit'
                                            }
                                        >
                                            Manage members
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                            {projects.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        No projects found in your administration
                                        scope.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <AdminPagination page={projects} />
            </AdminLayout>
        </>
    );
}
