import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { AdminPermission, Paginated } from '@/types/admin';

interface Props {
    permissions: Paginated<AdminPermission>;
    guards: string[];
    modules: string[];
    filters: {
        search: string;
        guard: string;
        module: string;
    };
}

export default function AdminPermissionsIndex({
    permissions,
    guards,
    modules,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [guard, setGuard] = useState(filters.guard ?? 'all');
    const [moduleFilter, setModuleFilter] = useState(filters.module ?? 'all');

    const applyFilters = (next?: {
        search?: string;
        guard?: string;
        module?: string;
    }) => {
        router.get(
            '/admin/permissions',
            {
                search: next?.search ?? search,
                guard: next?.guard ?? guard,
                module: next?.module ?? moduleFilter,
            },
            { preserveState: true, replace: true },
        );
    };

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        applyFilters();
    };

    const handleDelete = (permission: AdminPermission) => {
        if (
            confirm(
                `Delete permission "${permission.name}" (${permission.guard_name})?`,
            )
        ) {
            router.delete(`/admin/permissions/${permission.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Manage Permissions" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Permissions
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Define granular system permissions across modules
                            and guards.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/permissions/create">
                            <Plus className="mr-1.5 size-4" />
                            Create Permission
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
                                    placeholder="Search by name, slug, module, or description..."
                                    className="pl-9"
                                />
                            </div>

                            <select
                                value={guard}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    setGuard(val);
                                    applyFilters({ guard: val });
                                }}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="all">All Guards</option>
                                {guards.map((g) => (
                                    <option key={g} value={g}>
                                        {g}
                                    </option>
                                ))}
                            </select>

                            <select
                                value={moduleFilter}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    setModuleFilter(val);
                                    applyFilters({ module: val });
                                }}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="all">All Modules</option>
                                {modules.map((m) => (
                                    <option key={m} value={m}>
                                        {m}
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
                                            Permission
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Module
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Guard
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Assigned Roles
                                        </th>
                                        <th className="p-3 text-right font-semibold">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {permissions.data.map((perm) => (
                                        <tr
                                            key={perm.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="p-3">
                                                <div className="font-semibold">
                                                    {perm.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {perm.slug
                                                        ? `slug: ${perm.slug}`
                                                        : ''}
                                                    {perm.description
                                                        ? ` · ${perm.description}`
                                                        : ''}
                                                </div>
                                            </td>
                                            <td className="p-3">
                                                {perm.module ? (
                                                    <Badge variant="outline">
                                                        {perm.module}
                                                    </Badge>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="p-3">
                                                <Badge variant="secondary">
                                                    {perm.guard_name}
                                                </Badge>
                                            </td>
                                            <td className="p-3">
                                                <div className="flex flex-wrap gap-1">
                                                    {perm.roles &&
                                                    perm.roles.length > 0 ? (
                                                        perm.roles.map((r) => (
                                                            <Badge
                                                                key={r.id}
                                                                variant="outline"
                                                                className="text-xs"
                                                            >
                                                                {r.name}
                                                            </Badge>
                                                        ))
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground italic">
                                                            Unassigned
                                                        </span>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="p-3 text-right">
                                                <div className="inline-flex items-center gap-1">
                                                    <Button
                                                        asChild
                                                        size="icon"
                                                        variant="ghost"
                                                        title="Edit Permission"
                                                    >
                                                        <Link
                                                            href={`/admin/permissions/${perm.id}/edit`}
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        size="icon"
                                                        variant="ghost"
                                                        className="text-red-600 hover:text-red-700"
                                                        title="Delete Permission"
                                                        onClick={() =>
                                                            handleDelete(perm)
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                    {permissions.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="p-8 text-center text-muted-foreground"
                                            >
                                                No permissions found.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {permissions.links.length > 3 && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                <p className="text-xs text-muted-foreground">
                                    Showing {permissions.from ?? 0} to{' '}
                                    {permissions.to ?? 0} of {permissions.total}{' '}
                                    permissions
                                </p>
                                <div className="flex flex-wrap gap-1">
                                    {permissions.links.map((link, idx) => (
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

AdminPermissionsIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Permissions', href: '/admin/permissions' },
    ],
};
