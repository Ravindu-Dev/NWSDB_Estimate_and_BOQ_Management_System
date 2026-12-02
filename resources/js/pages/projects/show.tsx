import { Head, Link } from '@inertiajs/react';
import AdminPagination from '@/components/admin-pagination';
import type { Pagination } from '@/components/admin-pagination';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { EstimateSummary } from '@/types/estimates';
import type { ProjectDetails } from '@/types/projects';

export default function ProjectWorkspace({
    project,
    canUpdate,
    canManageMembers,
    canViewEstimates,
    canCreateEstimate,
    estimates,
}: {
    project: ProjectDetails;
    canUpdate: boolean;
    canManageMembers: boolean;
    canViewEstimates: boolean;
    canCreateEstimate: boolean;
    estimates: (Pagination & { data: EstimateSummary[] }) | null;
}) {
    return (
        <>
            <Head title={project.name} />
            <div className="page-container space-y-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={project.name}
                        description={project.office}
                    />
                    <div className="flex flex-wrap gap-3">
                        {canUpdate && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={'/projects/' + project.id + '/edit'}
                                >
                                    Edit project
                                </Link>
                            </Button>
                        )}
                        {canManageMembers && (
                            <Button variant="outline" asChild>
                                <Link
                                    href={
                                        '/administration/project-memberships/' +
                                        project.id +
                                        '/edit'
                                    }
                                >
                                    Manage members
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href="/projects">All projects</Link>
                        </Button>
                    </div>
                </div>
                <dl className="grid gap-6 rounded-2xl border border-border bg-card p-6 text-sm shadow-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">
                            Contract number
                        </dt>
                        <dd className="mt-1 font-medium">
                            {project.contract_number || 'Not specified'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Location</dt>
                        <dd className="mt-1 font-medium">
                            {project.location || 'Not specified'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Created by</dt>
                        <dd className="mt-1 font-medium">{project.creator}</dd>
                    </div>
                    <div className="sm:col-span-2">
                        <dt className="text-muted-foreground">Description</dt>
                        <dd className="mt-1 break-words whitespace-pre-wrap">
                            {project.description || 'No description provided.'}
                        </dd>
                    </div>
                </dl>
                <section className="space-y-4">
                    <div className="flex items-center justify-between gap-4">
                        <h2 className="text-lg font-semibold">Estimates</h2>
                        {canCreateEstimate && (
                            <Button asChild>
                                <Link
                                    href={
                                        '/projects/' +
                                        project.id +
                                        '/estimates/create'
                                    }
                                >
                                    Create estimate
                                </Link>
                            </Button>
                        )}
                    </div>
                    {!canViewEstimates ? (
                        <p className="text-sm text-muted-foreground">
                            You do not have permission to view estimates for
                            this project.
                        </p>
                    ) : estimates && estimates.data.length > 0 ? (
                        <>
                            <div className="table-panel overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-muted">
                                        <tr>
                                            {[
                                                'Estimate number',
                                                'Title',
                                                'Date',
                                                'Status',
                                                'Actions',
                                            ].map((heading) => (
                                                <th
                                                    key={heading}
                                                    className="p-3"
                                                >
                                                    {heading}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {estimates.data.map((estimate) => (
                                            <tr
                                                key={estimate.id}
                                                className="border-t"
                                            >
                                                <td className="p-3">
                                                    {estimate.estimate_number}
                                                </td>
                                                <td className="p-3">
                                                    {estimate.title}
                                                </td>
                                                <td className="p-3">
                                                    {estimate.estimate_date}
                                                </td>
                                                <td className="p-3">
                                                    {estimate.status === 'draft'
                                                        ? 'Draft'
                                                        : estimate.status}
                                                </td>
                                                <td className="p-3">
                                                    <div className="flex gap-4">
                                                        <Link
                                                            className="underline"
                                                            href={
                                                                '/projects/' +
                                                                project.id +
                                                                '/estimates/' +
                                                                estimate.id
                                                            }
                                                        >
                                                            Open
                                                        </Link>
                                                        {estimate.can_update && (
                                                            <Link
                                                                className="underline"
                                                                href={
                                                                    '/projects/' +
                                                                    project.id +
                                                                    '/estimates/' +
                                                                    estimate.id +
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
                                    </tbody>
                                </table>
                            </div>
                            <AdminPagination page={estimates} />
                        </>
                    ) : (
                        <p className="rounded-2xl border border-dashed border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            No estimates have been added to this project.
                        </p>
                    )}
                </section>
            </div>
        </>
    );
}

ProjectWorkspace.layout = {
    breadcrumbs: [{ title: 'Projects', href: '/projects' }],
};
