export type RowType = 'heading' | 'measured' | 'lump_sum';
export type BillRow = {
    id: number | null;
    row_type: RowType;
    item_number: string | null;
    sls_code: string | null;
    description: string;
    unit: string | null;
    quantity: string | null;
    rate: string | null;
    amount: string | null;
};
export type BillData = {
    id: number;
    bill_number: string;
    title: string;
    lock_version: number;
    items: BillRow[];
    total: string;
};
export type BillSummary = {
    id: number;
    bill_number: string;
    title: string;
    total: string;
};
export type BillEstimate = {
    id: number;
    estimate_number: string;
    title: string;
};
