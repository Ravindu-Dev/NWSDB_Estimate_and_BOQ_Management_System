export type ProjectDetails = {
    id: number;
    name: string;
    contract_number: string | null;
    location: string | null;
    description: string | null;
    office: string;
    creator?: string;
};

export type ProjectRow = {
    id: number;
    name: string;
    contract_number: string | null;
    office: string;
    can_update?: boolean;
    members_count?: number;
};

export type ProjectMetadata = Pick<
    ProjectDetails,
    'id' | 'name' | 'contract_number' | 'office'
>;
