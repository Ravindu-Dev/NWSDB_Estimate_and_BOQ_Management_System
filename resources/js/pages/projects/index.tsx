import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AdminPagination from '@/components/admin-pagination';
import type { Pagination } from '@/components/admin-pagination';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { ProjectRow } from '@/types/projects';

export default function Projects({
    projects,
    search,
    canCreate,
}: {
    projects: Pagination & { data: ProjectRow[] };
    search: string;
    canCreate: boolean;
}) {
    const [query, setQuery] = useState(search);
    return (
        <>
            <Head title="Projects" />
            <div className="page-container space-y-7">
                <Heading
                    title="Projects"
                    description="Open the projects assigned to you in your office."
                />
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <form
                        className="flex gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.get(
                                '/projects',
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
                    {canCreate && (
                        <Button asChild>
                            <Link href="/projects/create">New project</Link>
                        </Button>
                    )}
                </div>
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                {[
                                    'Project',
                                    'Contract number',
                                    'Office',
                                    'Actions',
                                ].map((heading) => (
                                    <th className="p-3" key={heading}>
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {projects.data.map((project) => (
                                <tr className="border-t" key={project.id}>
                                    <td className="p-3 font-medium">
                                        {project.name}
                                    </td>
                                    <td className="p-3">
                                        {project.contract_number ||
                                            'Not specified'}
                                    </td>
                                    <td className="p-3">{project.office}</td>
                                    <td className="p-3">
                                        <div className="flex gap-4">
                                            <Link
                                                className="underline"
                                                href={'/projects/' + project.id}
                                            >
                                                Open
                                            </Link>
                                            {project.can_update && (
                                                <Link
                                                    className="underline"
                                                    href={
                                                        '/projects/' +
                                                        project.id +
                                                        '/edit'
                                                    }
                                                >
                                                    Edit
                                                </Link>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                            {projects.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        No assigned projects found.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <AdminPagination page={projects} />
            </div>
        </>
    );
}

Projects.layout = { breadcrumbs: [{ title: 'Projects', href: '/projects' }] };
