import { Link } from '@inertiajs/react';
import { FileText, Waves } from 'lucide-react';
import ThemeToggle from '@/components/theme-toggle';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-[0.95fr_1.05fr]">
            <aside className="dashboard-hero relative hidden flex-col justify-between overflow-hidden p-12 text-white lg:flex xl:p-16">
                <div
                    className="water-contours pointer-events-none absolute inset-0 opacity-30"
                    aria-hidden="true"
                />
                <Link
                    href={home()}
                    className="relative flex items-center gap-4 self-start"
                >
                    <span className="flex size-14 items-center justify-center rounded-2xl bg-white p-1.5">
                        <img
                            src="/images/nwsdb-logo.png"
                            alt="NWSDB"
                            className="size-full object-contain"
                        />
                    </span>
                    <span>
                        <span className="block text-2xl font-bold tracking-tight">
                            EstiBOQ<span className="text-sky-400">.</span>
                        </span>
                        <span className="text-[10px] font-semibold tracking-[0.18em] text-sky-200 uppercase">
                            NWSDB Sri Lanka
                        </span>
                    </span>
                </Link>
                <div className="relative my-16 max-w-lg space-y-7">
                    <div className="inline-flex items-center gap-2 rounded-full border border-sky-300/20 bg-sky-300/10 px-4 py-2 text-xs text-sky-200">
                        <FileText className="size-4" />
                        Estimate &amp; BOQ Management
                    </div>
                    <h2 className="text-4xl leading-tight font-bold tracking-tight xl:text-5xl">
                        Project estimates.
                        <br />
                        Every detail in place.
                    </h2>
                    <p className="max-w-md text-sm leading-7 text-slate-300">
                        Prepare estimates, organise bills of quantities and keep
                        project costs together in one workspace.
                    </p>
                    <div className="flex items-center gap-3 pt-3 text-xs text-sky-200">
                        <Waves className="size-5" />
                        <span>National Water Supply &amp; Drainage Board</span>
                    </div>
                </div>
                <p className="relative text-[11px] text-slate-400">
                    Employee access · National Water Supply &amp; Drainage Board
                </p>
            </aside>
            <main className="relative flex flex-col items-center justify-center p-6 py-16 sm:p-12">
                <div className="absolute top-5 right-5">
                    <ThemeToggle />
                </div>
                <div className="w-full max-w-[410px]">
                    <Link
                        href={home()}
                        className="mb-10 flex items-center gap-3 lg:hidden"
                    >
                        <span className="size-12 rounded-xl border border-border bg-white p-1.5">
                            <img
                                src="/images/nwsdb-logo.png"
                                alt="NWSDB"
                                className="size-full object-contain"
                            />
                        </span>
                        <span className="text-2xl font-bold tracking-tight">
                            EstiBOQ<span className="text-primary">.</span>
                        </span>
                    </Link>
                    <div className="mb-8 space-y-3">
                        <p className="text-[10px] font-semibold tracking-[0.18em] text-primary uppercase">
                            NWSDB Employee Portal
                        </p>
                        <h1 className="text-[28px] font-bold tracking-tight">
                            {title}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <div className="auth-form">{children}</div>
                    <p className="mt-10 border-t border-border pt-5 text-center text-[11px] text-muted-foreground">
                        EstiBOQ · National Water Supply &amp; Drainage Board
                    </p>
                </div>
            </main>
        </div>
    );
}
