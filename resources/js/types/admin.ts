export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type AdminPermission = {
    id: number;
    name: string;
    slug?: string | null;
    module?: string | null;
    guard_name: string;
    description?: string | null;
    roles?: Array<{
        id: number;
        name: string;
        guard_name: string;
    }>;
    created_at?: string;
    updated_at?: string;
};

export type AdminRole = {
    id: number;
    name: string;
    slug?: string | null;
    guard_name: string;
    description?: string | null;
    permissions: AdminPermission[];
    users_count?: number;
    permissions_count?: number;
    created_at?: string;
    updated_at?: string;
};

export type AdminTenant = {
    id: number;
    name: string;
    slug: string;
    domain: string | null;
    phone: string | null;
    email: string | null;
    drug_license_no: string | null;
    document_path: string | null;
    plan: string;
    trial_ends_at: string | null;
    status: 'active' | 'suspended' | 'inactive';
    users_count?: number;
    medicines_count?: number;
    products_count?: number;
    customers_count?: number;
    suppliers_count?: number;
    sales_invoices_count?: number;
    created_at: string;
    updated_at: string;
};

export type AdminTenantUser = {
    id: number;
    tenant_id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    created_at: string;
    roles: Array<{
        id: number;
        name: string;
        slug?: string | null;
        guard_name: string;
    }>;
};

export type AdminStats = {
    tenants_total: number;
    tenants_active: number;
    tenants_suspended: number;
    tenants_inactive: number;
    users_total: number;
    roles_total: number;
    permissions_total: number;
    admins_total: number;
};

export type AdminActivityLog = {
    id: number;
    action: string;
    description: string | null;
    created_at: string;
    user?: {
        id: number;
        name: string;
        email: string;
    } | null;
};
