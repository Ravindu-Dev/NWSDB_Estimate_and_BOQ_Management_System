export type EstimateSummary = {
    id: number;
    estimate_number: string;
    title: string;
    estimate_date: string;
    status: string;
    can_update?: boolean;
};

export type EstimateDetails = EstimateSummary & {
    description: string | null;
    creator?: string;
};
export type EstimateProject = {
    id: number;
    name: string;
    contract_number: string | null;
};
