export default function AppLogo() {
    return (
        <>
            <div className="brand-mark flex size-10 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow-sm group-data-[collapsible=icon]:size-8">
                <img
                    src="/images/nwsdb-logo.png"
                    alt="NWSDB"
                    className="size-full object-contain"
                />
            </div>
            <div className="brand-copy ml-1 grid flex-1 gap-0.5 text-left group-data-[collapsible=icon]:hidden">
                <span className="text-base font-bold tracking-tight text-white">
                    EstiBOQ<span className="text-sky-400">.</span>
                </span>
                <span className="text-[9px] font-semibold tracking-[0.16em] text-slate-400">
                    ESTIMATE &amp; BOQ MANAGEMENT
                </span>
            </div>
        </>
    );
}
