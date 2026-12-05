import { Head, Link, router } from '@inertiajs/react';
import { Eye, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { AdminTenant, Paginated } from '@/types/admin';

interface Props {
    tenants: Paginated<AdminTenant>;
    plans: string[];
    filters: {
        search: string;
        status: string;
        plan: string;
    };
}

function statusVariant(
    status: string,
): 'default' | 'secondary' | 'destructive' {
    switch (status) {
        case 'active':
            return 'default';
        case 'suspended':
            return 'destructive';
        default:
            return 'secondary';
    }
}

export default function AdminTenantsIndex({ tenants, plans, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? 'all');
    const [plan, setPlan] = useState(filters.plan ?? 'all');

    const applyFilters = (next?: {
        search?: string;
        status?: string;
        plan?: string;
    }) => {
        router.get(
            '/admin/tenants',
            {
                search: next?.search ?? search,
                status: next?.status ?? status,
                plan: next?.plan ?? plan,
            },
            { preserveState: true, replace: true },
        );
    };

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        applyFilters();
    };

    const handleStatusChange = (tenant: AdminTenant, newStatus: string) => {
        router.patch(
            `/admin/tenants/${tenant.id}/status`,
            { status: newStatus },
            { preserveScroll: true },
        );
    };

    const handleDelete = (tenant: AdminTenant) => {
        if (
            confirm(
                `Delete tenant "${tenant.name}"? This action cannot be undone.`,
            )
        ) {
            router.delete(`/admin/tenants/${tenant.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Manage Tenants" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Tenants
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Create, configure, suspend, or inspect tenant
                            organizations.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/tenants/create">
                            <Plus className="mr-1.5 size-4" />
                            Create Tenant
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={handleSearchSubmit}
                            className="mb-6 flex flex-col gap-3 md:flex-row md:items-center"
                        >
                            <div className="relative flex-1">
                                <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                <Input
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Search by name, slug, domain, email, or license..."
                                    className="pl-9"
                                />
                            </div>

                            <select
                                value={status}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    setStatus(val);
                                    applyFilters({ status: val });
                                }}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="all">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                                <option value="inactive">Inactive</option>
                            </select>

                            <select
                                value={plan}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    setPlan(val);
                                    applyFilters({ plan: val });
                                }}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="all">All Plans</option>
                                {plans.map((p) => (
                                    <option key={p} value={p}>
                                        {p}
                                    </option>
                                ))}
                            </select>

                            <Button type="submit" variant="secondary">
                                Filter
                            </Button>
                        </form>

                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full border-collapse text-sm">
                                <thead className="border-b bg-muted/50">
                                    <tr>
                                        <th className="p-3 text-left font-semibold">
                                            Tenant
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Domain / Contact
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Plan
                                        </th>
                                        <th className="p-3 text-center font-semibold">
                                            Users
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Status
                                        </th>
                                        <th className="p-3 text-right font-semibold">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {tenants.data.map((tenant) => (
                                        <tr
                                            key={tenant.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="p-3">
                                                <Link
                                                    href={`/admin/tenants/${tenant.id}`}
                                                    className="font-semibold hover:underline"
                                                >
                                                    {tenant.name}
                                                </Link>
                                                <div className="text-xs text-muted-foreground">
                                                    slug: {tenant.slug}
                                                    {tenant.drug_license_no &&
                                                        ` · License: ${tenant.drug_license_no}`}
                                                </div>
                                            </td>
                                            <td className="p-3 text-muted-foreground">
                                                <div>
                                                    {tenant.domain ?? '—'}
                                                </div>
                                                <div className="text-xs">
                                                    {tenant.email ?? 'No email'}
                                                </div>
                                            </td>
                                            <td className="p-3">
                                                <Badge variant="outline">
                                                    {tenant.plan}
                                                </Badge>
                                            </td>
                                            <td className="p-3 text-center font-medium">
                                                {tenant.users_count ?? 0}
                                            </td>
                                            <td className="p-3">
                                                <div className="flex items-center gap-2">
                                                    <Badge
                                                        variant={statusVariant(
                                                            tenant.status,
                                                        )}
                                                    >
                                                        {tenant.status}
                                                    </Badge>
                                                    <select
                                                        aria-label={`Change status for ${tenant.name}`}
                                                        value={tenant.status}
                                                        onChange={(e) =>
                                                            handleStatusChange(
                                                                tenant,
                                                                e.target.value,
                                                            )
                                                        }
                                                        className="h-7 rounded border border-input bg-background px-1.5 text-xs"
                                                    >
                                                        <option value="active">
                                                            active
                                                        </option>
                                                        <option value="suspended">
                                                            suspended
                                                        </option>
                                                        <option value="inactive">
                                                            inactive
                                                        </option>
                                                    </select>
                                                </div>
                                            </td>
                                            <td className="p-3 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <Button
                                                        asChild
                                                        size="icon"
                                                        variant="ghost"
                                                        title="View Tenant"
                                                    >
                                                        <Link
                                                            href={`/admin/tenants/${tenant.id}`}
                                                        >
                                                            <Eye className="size-4" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        asChild
                                                        size="icon"
                                                        variant="ghost"
                                                        title="Edit Tenant"
                                                    >
                                                        <Link
                                                            href={`/admin/tenants/${tenant.id}/edit`}
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        className="text-red-600 hover:text-red-700"
                                                        title="Delete Tenant"
                                                        onClick={() =>
                                                            handleDelete(tenant)
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                    {tenants.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="p-8 text-center text-muted-foreground"
                                            >
                                                No tenants match your filters.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {tenants.links.length > 3 && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                <p className="text-xs text-muted-foreground">
                                    Showing {tenants.from ?? 0} to{' '}
                                    {tenants.to ?? 0} of {tenants.total} tenants
                                </p>
                                <div className="flex flex-wrap gap-1">
                                    {tenants.links.map((link, idx) => (
                                        <Button
                                            key={idx}
                                            size="sm"
                                            variant={
                                                link.active
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            disabled={!link.url}
                                            onClick={() =>
                                                link.url &&
                                                router.visit(link.url, {
                                                    preserveState: true,
                                                })
                                            }
                                        >
                                            <span
                                                dangerouslySetInnerHTML={{
                                                    __html: link.label,
                                                }}
                                            />
                                        </Button>
                                    ))}
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminTenantsIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Tenants', href: '/admin/tenants' },
    ],
};
