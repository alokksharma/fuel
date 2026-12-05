import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useMemo } from 'react';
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
import type { AdminPermission, AdminRole } from '@/types/admin';

interface Props {
    role: AdminRole;
    permissions: AdminPermission[];
}

export default function AdminRolesEdit({ role, permissions }: Props) {
    const isSuperAdmin = role.name === 'Super Admin';

    const { data, setData, put, processing, errors } = useForm({
        name: role.name,
        slug: role.slug ?? '',
        description: role.description ?? '',
        permissions: role.permissions ? role.permissions.map((p) => p.id) : [],
    });

    const groupedPermissions = useMemo(() => {
        const groups: Record<string, AdminPermission[]> = {};
        for (const perm of permissions) {
            const key = perm.module || 'general';
            if (!groups[key]) groups[key] = [];
            groups[key].push(perm);
        }
        return groups;
    }, [permissions]);

    const togglePermission = (permissionId: number) => {
        const next = data.permissions.includes(permissionId)
            ? data.permissions.filter((id) => id !== permissionId)
            : [...data.permissions, permissionId];
        setData('permissions', next);
    };

    const toggleGroup = (items: AdminPermission[]) => {
        const itemIds = items.map((i) => i.id);
        const allSelected = itemIds.every((id) =>
            data.permissions.includes(id),
        );
        if (allSelected) {
            setData(
                'permissions',
                data.permissions.filter((id) => !itemIds.includes(id)),
            );
        } else {
            const merged = Array.from(
                new Set([...data.permissions, ...itemIds]),
            );
            setData('permissions', merged);
        }
    };

    const submit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        put(`/admin/roles/${role.id}`);
    };

    return (
        <>
            <Head title={`Edit Role - ${role.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center gap-3">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-bold tracking-tight">
                                Edit Role: {role.name}
                            </h1>
                            <Badge variant="secondary">{role.guard_name}</Badge>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Update role metadata and assigned permissions.
                        </p>
                    </div>
                </div>

                <form onSubmit={submit} className="max-w-4xl space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Role Details</CardTitle>
                            <CardDescription>
                                Guard: {role.guard_name}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Role Name *</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        disabled={isSuperAdmin}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                    />
                                    {isSuperAdmin && (
                                        <p className="text-xs text-muted-foreground">
                                            The Super Admin role name is
                                            protected.
                                        </p>
                                    )}
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="slug">Slug</Label>
                                    <Input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) =>
                                            setData('slug', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.slug} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Description</Label>
                                <Input
                                    id="description"
                                    value={data.description}
                                    onChange={(e) =>
                                        setData('description', e.target.value)
                                    }
                                />
                                <InputError message={errors.description} />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <div className="flex items-center justify-between">
                                <div>
                                    <CardTitle>
                                        Permissions ({role.guard_name})
                                    </CardTitle>
                                    <CardDescription>
                                        Manage permissions granted to this role.
                                    </CardDescription>
                                </div>
                                <Badge variant="outline">
                                    {data.permissions.length} selected
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-5">
                            {Object.entries(groupedPermissions).map(
                                ([moduleName, items]) => (
                                    <div
                                        key={moduleName}
                                        className="rounded-lg border p-4"
                                    >
                                        <div className="mb-3 flex items-center justify-between">
                                            <h3 className="text-sm font-semibold capitalize">
                                                {moduleName}
                                            </h3>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    toggleGroup(items)
                                                }
                                            >
                                                Toggle all
                                            </Button>
                                        </div>
                                        <div className="grid gap-2 sm:grid-cols-2 md:grid-cols-3">
                                            {items.map((perm) => (
                                                <label
                                                    key={perm.id}
                                                    className="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm hover:bg-muted/40"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={data.permissions.includes(
                                                            perm.id,
                                                        )}
                                                        onChange={() =>
                                                            togglePermission(
                                                                perm.id,
                                                            )
                                                        }
                                                    />
                                                    <span className="truncate">
                                                        {perm.name}
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                ),
                            )}

                            {permissions.length === 0 && (
                                <p className="py-4 text-center text-sm text-muted-foreground">
                                    No permissions found for guard [
                                    {role.guard_name}].
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Updating...' : 'Update Role'}
                        </Button>
                        <Button asChild variant="outline">
                            <Link href="/admin/roles">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminRolesEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Roles', href: '/admin/roles' },
        { title: 'Edit', href: '#' },
    ],
};
