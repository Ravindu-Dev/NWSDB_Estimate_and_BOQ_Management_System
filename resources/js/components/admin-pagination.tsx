import { Link } from '@inertiajs/react';

export type Pagination = {
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
};

export default function AdminPagination({ page }: { page: Pagination }) {
    return (
        <nav
            aria-label="Pagination"
            className="flex items-center justify-between gap-4 text-sm"
        >
            <span>
                Page {page.current_page} of {page.last_page} · {page.total}{' '}
                records
            </span>
            <div className="flex gap-4">
                {page.prev_page_url && (
                    <Link href={page.prev_page_url}>Previous</Link>
                )}
                {page.next_page_url && (
                    <Link href={page.next_page_url}>Next</Link>
                )}
            </div>
        </nav>
    );
}
