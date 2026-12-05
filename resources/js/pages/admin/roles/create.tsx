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
import type { AdminPermission } from '@/types/admin';

interface Props {
    permissions: AdminPermission[];
    guards: string[];
}

export default function AdminRolesCreate({ permissions, guards }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        slug: '',
        guard_name: guards[0] ?? 'web',
        description: '',
        permissions: [] as number[],
    });

    const guardPermissions = useMemo(
        () => permissions.filter((p) => p.guard_name === data.guard_name),
        [permissions, data.guard_name],
    );

    const groupedPermissions = useMemo(() => {
        const groups: Record<string, AdminPermission[]> = {};
        for (const perm of guardPermissions) {
            const key = perm.module || 'general';
            if (!groups[key]) groups[key] = [];
            groups[key].push(perm);
        }
        return groups;
    }, [guardPermissions]);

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
        post('/admin/roles');
    };

    return (
        <>
            <Head title="Create Role" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Create Role
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Define a new role for a guard and attach its
                        permissions.
                    </p>
                </div>

                <form onSubmit={submit} className="max-w-4xl space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle>Role Details</CardTitle>
                            <CardDescription>
                                Roles are scoped to an authentication guard.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="name">Role Name *</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                        placeholder="e.g. Inventory Auditor"
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="guard_name">Guard *</Label>
                                    <select
                                        id="guard_name"
                                        value={data.guard_name}
                                        onChange={(e) => {
                                            setData((prev) => ({
                                                ...prev,
                                                guard_name: e.target.value,
                                                permissions: [],
                                            }));
                                        }}
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        {guards.map((g) => (
                                            <option key={g} value={g}>
                                                {g}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.guard_name} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="slug">
                                        Slug (optional)
                                    </Label>
                                    <Input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) =>
                                            setData('slug', e.target.value)
                                        }
                                        placeholder="auto-generated-from-name"
                                    />
                                    <InputError message={errors.slug} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="description">
                                        Description
                                    </Label>
                                    <Input
                                        id="description"
                                        value={data.description}
                                        onChange={(e) =>
                                            setData(
                                                'description',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Brief summary of role responsibilities"
                                    />
                                    <InputError message={errors.description} />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <div className="flex items-center justify-between">
                                <div>
                                    <CardTitle>
                                        Permissions ({data.guard_name})
                                    </CardTitle>
                                    <CardDescription>
                                        Select permissions matching the{' '}
                                        {data.guard_name} guard.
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

                            {guardPermissions.length === 0 && (
                                <p className="py-4 text-center text-sm text-muted-foreground">
                                    No permissions exist for guard [
                                    {data.guard_name}] yet.{' '}
                                    <Link
                                        href="/admin/permissions/create"
                                        className="text-primary underline"
                                    >
                                        Create one
                                    </Link>
                                    .
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <div className="flex items-center gap-3">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving...' : 'Save Role'}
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

AdminRolesCreate.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Roles', href: '/admin/roles' },
        { title: 'Create', href: '/admin/roles/create' },
    ],
};
