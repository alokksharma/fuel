import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Search, Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { AdminRole, Paginated } from '@/types/admin';

interface Props {
    roles: Paginated<AdminRole>;
    guards: string[];
    filters: {
        search: string;
        guard: string;
    };
}

export default function AdminRolesIndex({ roles, guards, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [guard, setGuard] = useState(filters.guard ?? 'all');

    const applyFilters = (next?: { search?: string; guard?: string }) => {
        router.get(
            '/admin/roles',
            {
                search: next?.search ?? search,
                guard: next?.guard ?? guard,
            },
            { preserveState: true, replace: true },
        );
    };

    const handleSearchSubmit = (e: FormEvent) => {
        e.preventDefault();
        applyFilters();
    };

    const handleDelete = (role: AdminRole) => {
        if (role.name === 'Super Admin') {
            return;
        }
        if (
            confirm(
                `Delete role "${role.name}" (${role.guard_name})? This cannot be undone.`,
            )
        ) {
            router.delete(`/admin/roles/${role.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Manage Roles" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Roles
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Configure roles and map permissions across web, API,
                            and admin guards.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href="/admin/roles/create">
                            <Plus className="mr-1.5 size-4" />
                            Create Role
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={handleSearchSubmit}
                            className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center"
                        >
                            <div className="relative flex-1">
                                <Search className="absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                <Input
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Search roles by name, slug, or description..."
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

                            <Button type="submit" variant="secondary">
                                Filter
                            </Button>
                        </form>

                        <div className="overflow-x-auto rounded-lg border">
                            <table className="w-full border-collapse text-sm">
                                <thead className="border-b bg-muted/50">
                                    <tr>
                                        <th className="p-3 text-left font-semibold">
                                            Role
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Guard
                                        </th>
                                        <th className="p-3 text-center font-semibold">
                                            Assigned Users
                                        </th>
                                        <th className="p-3 text-left font-semibold">
                                            Permissions
                                        </th>
                                        <th className="p-3 text-right font-semibold">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {roles.data.map((role) => (
                                        <tr
                                            key={role.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="p-3">
                                                <div className="flex items-center gap-2 font-semibold">
                                                    <span>{role.name}</span>
                                                    {role.name ===
                                                        'Super Admin' && (
                                                        <Badge variant="default">
                                                            Protected
                                                        </Badge>
                                                    )}
                                                </div>
                                                {role.description && (
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {role.description}
                                                    </p>
                                                )}
                                            </td>
                                            <td className="p-3">
                                                <Badge variant="secondary">
                                                    {role.guard_name}
                                                </Badge>
                                            </td>
                                            <td className="p-3 text-center font-medium">
                                                {role.users_count ?? 0}
                                            </td>
                                            <td className="p-3">
                                                <div className="flex max-w-xl flex-wrap gap-1">
                                                    {role.permissions &&
                                                    role.permissions.length >
                                                        0 ? (
                                                        role.permissions.map(
                                                            (perm) => (
                                                                <Badge
                                                                    key={
                                                                        perm.id
                                                                    }
                                                                    variant="outline"
                                                                    className="text-xs"
                                                                >
                                                                    {perm.name}
                                                                </Badge>
                                                            ),
                                                        )
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground italic">
                                                            No permissions
                                                            assigned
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
                                                        title="Edit Role"
                                                    >
                                                        <Link
                                                            href={`/admin/roles/${role.id}/edit`}
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Link>
                                                    </Button>
                                                    {role.name !==
                                                        'Super Admin' && (
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            className="text-red-600 hover:text-red-700"
                                                            title="Delete Role"
                                                            onClick={() =>
                                                                handleDelete(
                                                                    role,
                                                                )
                                                            }
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                    {roles.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="p-8 text-center text-muted-foreground"
                                            >
                                                No roles found.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {roles.links.length > 3 && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                <p className="text-xs text-muted-foreground">
                                    Showing {roles.from ?? 0} to {roles.to ?? 0}{' '}
                                    of {roles.total} roles
                                </p>
                                <div className="flex flex-wrap gap-1">
                                    {roles.links.map((link, idx) => (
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

AdminRolesIndex.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Roles', href: '/admin/roles' },
    ],
};
