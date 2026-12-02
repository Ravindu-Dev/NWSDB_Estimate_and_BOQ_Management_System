import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/boq';
import type { BillSummary } from '@/types/bills';
import type { EstimateDetails, EstimateProject } from '@/types/estimates';

export default function EstimateWorkspace({
    project,
    estimate,
    canUpdate,
    estimateTotal,
    bills,
    canViewBills,
    canCreateBill,
}: {
    project: EstimateProject;
    estimate: EstimateDetails;
    canUpdate: boolean;
    estimateTotal: string | null;
    bills: BillSummary[] | null;
    canViewBills: boolean;
    canCreateBill: boolean;
}) {
    const base = '/projects/' + project.id + '/estimates/' + estimate.id;
    return (
        <>
            <Head title={'Estimate ' + estimate.estimate_number} />
            <div className="page-container space-y-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={
                            'Estimate ' +
                            estimate.estimate_number +
                            ' - ' +
                            estimate.title
                        }
                        description={project.name}
                    />
                    <div className="flex gap-3">
                        {canUpdate && (
                            <Button variant="outline" asChild>
                                <Link href={base + '/edit'}>Edit estimate</Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href={'/projects/' + project.id}>
                                Back to project
                            </Link>
                        </Button>
                    </div>
                </div>
                <dl className="grid gap-6 rounded-2xl border border-border bg-card p-6 text-sm shadow-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted-foreground">Status</dt>
                        <dd className="mt-2">
                            <Badge variant="secondary">
                                {estimate.status === 'draft'
                                    ? 'Draft'
                                    : estimate.status}
                            </Badge>
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Estimate date</dt>
                        <dd className="mt-1">{estimate.estimate_date}</dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">
                            Contract number
                        </dt>
                        <dd className="mt-1">
                            {project.contract_number || 'Not specified'}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted-foreground">Prepared by</dt>
                        <dd className="mt-1">{estimate.creator}</dd>
                    </div>
                    <div className="sm:col-span-2">
                        <dt className="text-muted-foreground">Description</dt>
                        <dd className="mt-1 break-words whitespace-pre-wrap">
                            {estimate.description || 'No description provided.'}
                        </dd>
                    </div>
                </dl>
                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">Bills</h2>
                        {canCreateBill && (
                            <Button asChild>
                                <Link href={base + '/bills/create'}>
                                    {bills?.length === 0
                                        ? 'Create Bill 01'
                                        : 'New bill'}
                                </Link>
                            </Button>
                        )}
                    </div>
                    {!canViewBills ? (
                        <p className="text-sm text-muted-foreground">
                            You do not have permission to view bills for this
                            estimate.
                        </p>
                    ) : bills && bills.length > 0 ? (
                        <div className="table-panel overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="bg-muted">
                                    <tr>
                                        {[
                                            'Bill number',
                                            'Title',
                                            'Total (Rs.)',
                                            'Action',
                                        ].map((heading) => (
                                            <th key={heading} className="p-3">
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {bills.map((bill) => (
                                        <tr key={bill.id} className="border-t">
                                            <td className="p-3">
                                                {bill.bill_number}
                                            </td>
                                            <td className="p-3">
                                                {bill.title}
                                            </td>
                                            <td className="p-3">
                                                {formatMoney(bill.total)}
                                            </td>
                                            <td className="p-3">
                                                <Link
                                                    className="underline"
                                                    href={
                                                        base +
                                                        '/bills/' +
                                                        bill.id
                                                    }
                                                >
                                                    Open bill
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="rounded-2xl border border-dashed border-border bg-card p-8 text-center text-sm text-muted-foreground">
                            No bills have been added to this estimate.
                        </p>
                    )}
                    {estimateTotal !== null && (
                        <p className="text-right font-semibold">
                            Estimate total: Rs. {formatMoney(estimateTotal)}
                        </p>
                    )}
                </section>
            </div>
        </>
    );
}

EstimateWorkspace.layout = {
    breadcrumbs: [{ title: 'Projects', href: '/projects' }],
};
