import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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
    permission: AdminPermission;
    guards: string[];
    modules: string[];
}

export default function AdminPermissionsEdit({
    permission,
    guards,
    modules,
}: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: permission.name ?? '',
        slug: permission.slug ?? '',
        module: permission.module ?? '',
        guard_name: permission.guard_name ?? 'web',
        description: permission.description ?? '',
    });

    const submit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        put(`/admin/permissions/${permission.id}`);
    };

    return (
        <>
            <Head title={`Edit Permission - ${permission.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Edit Permission: {permission.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Update permission identifier, module, or description.
                    </p>
                </div>

                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle>Permission Details</CardTitle>
                        <CardDescription>
                            Changes refresh the cached permission registry
                            automatically.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        Permission Name *
                                    </Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="guard_name">Guard *</Label>
                                    <select
                                        id="guard_name"
                                        value={data.guard_name}
                                        onChange={(e) =>
                                            setData(
                                                'guard_name',
                                                e.target.value,
                                            )
                                        }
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

                                <div className="grid gap-2">
                                    <Label htmlFor="module">Module</Label>
                                    <Input
                                        id="module"
                                        list="permission-modules"
                                        value={data.module}
                                        onChange={(e) =>
                                            setData('module', e.target.value)
                                        }
                                    />
                                    <datalist id="permission-modules">
                                        {modules.map((m) => (
                                            <option key={m} value={m} />
                                        ))}
                                    </datalist>
                                    <InputError message={errors.module} />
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

                            <div className="flex items-center gap-3 pt-4">
                                <Button type="submit" disabled={processing}>
                                    {processing
                                        ? 'Updating...'
                                        : 'Update Permission'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href="/admin/permissions">
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminPermissionsEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Permissions', href: '/admin/permissions' },
        { title: 'Edit', href: '#' },
    ],
};
