import { Head, Link, router, useForm } from '@inertiajs/react';
import { Pencil, UserPlus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AdminTenant, AdminTenantUser } from '@/types/admin';

interface RoleOption {
    id: number;
    name: string;
    slug?: string | null;
    guard_name: string;
}

interface Props {
    tenant: AdminTenant;
    users: AdminTenantUser[];
    roles: RoleOption[];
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

export default function AdminTenantsShow({ tenant, users, roles }: Props) {
    const [editingUserId, setEditingUserId] = useState<number | null>(null);
    const [selectedRoleIds, setSelectedRoleIds] = useState<number[]>([]);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        roles: [] as number[],
    });

    const startEditingRoles = (user: AdminTenantUser) => {
        setEditingUserId(user.id);
        setSelectedRoleIds(user.roles.map((r) => r.id));
    };

    const toggleEditRole = (roleId: number) => {
        setSelectedRoleIds((prev) =>
            prev.includes(roleId)
                ? prev.filter((id) => id !== roleId)
                : [...prev, roleId],
        );
    };

    const saveUserRoles = (userId: number) => {
        router.put(
            `/admin/tenants/${tenant.id}/users/${userId}/roles`,
            { roles: selectedRoleIds },
            {
                preserveScroll: true,
                onSuccess: () => setEditingUserId(null),
            },
        );
    };

    const toggleNewUserRole = (roleId: number) => {
        const next = data.roles.includes(roleId)
            ? data.roles.filter((id) => id !== roleId)
            : [...data.roles, roleId];
        setData('roles', next);
    };

    const submitNewUser = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(`/admin/tenants/${tenant.id}/users`, {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    return (
        <>
            <Head title={`Tenant - ${tenant.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <div className="flex items-center gap-3">
                            <h1 className="text-2xl font-bold tracking-tight">
                                {tenant.name}
                            </h1>
                            <Badge variant={statusVariant(tenant.status)}>
                                {tenant.status}
                            </Badge>
                            <Badge variant="outline">{tenant.plan}</Badge>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Slug: {tenant.slug}
                            {tenant.domain && ` · Domain: ${tenant.domain}`}
                            {tenant.drug_license_no &&
                                ` · License: ${tenant.drug_license_no}`}
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm">
                            <Link href={`/admin/tenants/${tenant.id}/edit`}>
                                <Pencil className="mr-1.5 size-3.5" />
                                Edit Tenant
                            </Link>
                        </Button>
                        <Button asChild variant="ghost" size="sm">
                            <Link href="/admin/tenants">Back to Tenants</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    {[
                        { label: 'Users', value: tenant.users_count ?? 0 },
                        {
                            label: 'Medicines',
                            value: tenant.medicines_count ?? 0,
                        },
                        {
                            label: 'Products',
                            value: tenant.products_count ?? 0,
                        },
                        {
                            label: 'Customers',
                            value: tenant.customers_count ?? 0,
                        },
                        {
                            label: 'Suppliers',
                            value: tenant.suppliers_count ?? 0,
                        },
                        {
                            label: 'Invoices',
                            value: tenant.sales_invoices_count ?? 0,
                        },
                    ].map((metric) => (
                        <Card key={metric.label} className="py-4">
                            <CardContent className="px-4">
                                <div className="text-xs text-muted-foreground">
                                    {metric.label}
                                </div>
                                <div className="mt-1 text-xl font-bold">
                                    {metric.value}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Tenant Users & Role Access</CardTitle>
                            <CardDescription>
                                Manage roles assigned to users inside{' '}
                                {tenant.name}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div className="divide-y">
                                {users.map((user) => (
                                    <div
                                        key={user.id}
                                        className="py-4 first:pt-0 last:pb-0"
                                    >
                                        <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                            <div>
                                                <div className="font-medium">
                                                    {user.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {user.email}
                                                </div>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                {user.roles.length > 0 ? (
                                                    user.roles.map((r) => (
                                                        <Badge
                                                            key={r.id}
                                                            variant="secondary"
                                                        >
                                                            {r.name} (
                                                            {r.guard_name})
                                                        </Badge>
                                                    ))
                                                ) : (
                                                    <span className="text-xs text-muted-foreground italic">
                                                        No roles
                                                    </span>
                                                )}
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        editingUserId ===
                                                        user.id
                                                            ? setEditingUserId(
                                                                  null,
                                                              )
                                                            : startEditingRoles(
                                                                  user,
                                                              )
                                                    }
                                                >
                                                    {editingUserId === user.id
                                                        ? 'Close'
                                                        : 'Assign Roles'}
                                                </Button>
                                            </div>
                                        </div>

                                        {editingUserId === user.id && (
                                            <div className="mt-3 rounded-lg border bg-muted/30 p-3">
                                                <div className="mb-2 text-xs font-medium">
                                                    Select roles for {user.name}
                                                </div>
                                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                    {roles.map((role) => (
                                                        <label
                                                            key={role.id}
                                                            className="flex cursor-pointer items-center gap-2 rounded border bg-background px-2.5 py-1.5 text-xs"
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                checked={selectedRoleIds.includes(
                                                                    role.id,
                                                                )}
                                                                onChange={() =>
                                                                    toggleEditRole(
                                                                        role.id,
                                                                    )
                                                                }
                                                            />
                                                            <span>
                                                                {role.name}{' '}
                                                                <span className="text-muted-foreground">
                                                                    (
                                                                    {
                                                                        role.guard_name
                                                                    }
                                                                    )
                                                                </span>
                                                            </span>
                                                        </label>
                                                    ))}
                                                </div>
                                                <div className="mt-3 flex gap-2">
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            saveUserRoles(
                                                                user.id,
                                                            )
                                                        }
                                                    >
                                                        Save Roles
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setEditingUserId(
                                                                null,
                                                            )
                                                        }
                                                    >
                                                        Cancel
                                                    </Button>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                ))}

                                {users.length === 0 && (
                                    <p className="py-6 text-center text-sm text-muted-foreground">
                                        No users belong to this tenant yet.
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="h-fit">
                        <CardHeader>
                            <div className="flex items-center gap-2">
                                <UserPlus className="size-4 text-muted-foreground" />
                                <CardTitle>Add Tenant User</CardTitle>
                            </div>
                            <CardDescription>
                                Create a new user scoped to {tenant.name}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={submitNewUser}
                                className="space-y-4"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="new_user_name">Name</Label>
                                    <Input
                                        id="new_user_name"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="new_user_email">
                                        Email
                                    </Label>
                                    <Input
                                        id="new_user_email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="new_user_password">
                                        Password
                                    </Label>
                                    <Input
                                        id="new_user_password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) =>
                                            setData('password', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Roles</Label>
                                    <div className="max-h-40 space-y-1.5 overflow-y-auto rounded-md border p-2">
                                        {roles.map((role) => (
                                            <label
                                                key={role.id}
                                                className="flex cursor-pointer items-center gap-2 text-xs"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={data.roles.includes(
                                                        role.id,
                                                    )}
                                                    onChange={() =>
                                                        toggleNewUserRole(
                                                            role.id,
                                                        )
                                                    }
                                                />
                                                <span>
                                                    {role.name} (
                                                    {role.guard_name})
                                                </span>
                                            </label>
                                        ))}
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                >
                                    {processing ? 'Adding...' : 'Add User'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

AdminTenantsShow.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Tenants', href: '/admin/tenants' },
        { title: 'Details', href: '#' },
    ],
};
