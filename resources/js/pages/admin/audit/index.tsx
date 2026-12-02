import { Head } from '@inertiajs/react';
import AdminLayout from '@/components/admin-layout';
import AdminPagination from '@/components/admin-pagination';
import type { Pagination } from '@/components/admin-pagination';

type AuditEntry = {
    id: number;
    action: string;
    actor: string;
    target_type: string;
    target_id: number;
    details: Record<string, unknown>;
    created_at: string;
};
export default function Audit({
    logs,
}: {
    logs: Pagination & { data: AuditEntry[] };
}) {
    return (
        <>
            <Head title="Audit history" />
            <AdminLayout
                title="Audit history"
                description="Account, role and office changes within your administration scope."
            >
                <div className="table-panel overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="bg-muted">
                            <tr>
                                {[
                                    'Time',
                                    'Actor',
                                    'Action',
                                    'Record',
                                    'Changes',
                                ].map((heading) => (
                                    <th key={heading} className="p-3">
                                        {heading}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {logs.data.map((log) => (
                                <tr key={log.id} className="border-t align-top">
                                    <td className="p-3 whitespace-nowrap">
                                        {new Date(
                                            log.created_at,
                                        ).toLocaleString('en-GB', {
                                            timeZone: 'Asia/Colombo',
                                        })}
                                    </td>
                                    <td className="p-3">{log.actor}</td>
                                    <td className="p-3">{log.action}</td>
                                    <td className="p-3">
                                        {log.target_type} #{log.target_id}
                                    </td>
                                    <td className="p-3">
                                        <details>
                                            <summary className="cursor-pointer">
                                                View changes
                                            </summary>
                                            <pre className="mt-2 max-w-lg overflow-x-auto text-xs break-words whitespace-pre-wrap">
                                                {JSON.stringify(
                                                    log.details,
                                                    null,
                                                    2,
                                                )}
                                            </pre>
                                        </details>
                                    </td>
                                </tr>
                            ))}
                            {logs.data.length === 0 && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        No administration changes recorded.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <AdminPagination page={logs} />
            </AdminLayout>
        </>
    );
}
