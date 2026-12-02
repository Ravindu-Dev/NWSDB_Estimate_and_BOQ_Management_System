export type Office = { id: number; name: string; parent_id?: number | null };
export type PermissionOption = { id: number; key: string; description: string };
export type RoleOption = {
    id: number;
    name: string;
    key: string;
    permission_keys: string[];
};
export type Employee = {
    id: number;
    name: string;
    employee_number: string;
    email: string | null;
    organizational_unit_id: number;
    is_active: boolean;
    role_ids: number[];
    permission_ids: number[];
    effective_permissions: string[];
    inherited_permissions: string[];
};
