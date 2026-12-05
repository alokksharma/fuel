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
import type { AdminTenant } from '@/types/admin';

interface Props {
    tenant: AdminTenant;
}

export default function AdminTenantsEdit({ tenant }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        name: tenant.name ?? '',
        slug: tenant.slug ?? '',
        domain: tenant.domain ?? '',
        email: tenant.email ?? '',
        phone: tenant.phone ?? '',
        drug_license_no: tenant.drug_license_no ?? '',
        plan: tenant.plan ?? 'free_trial',
        trial_ends_at: tenant.trial_ends_at
            ? tenant.trial_ends_at.slice(0, 10)
            : '',
        status: tenant.status ?? 'active',
    });

    const submit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        put(`/admin/tenants/${tenant.id}`);
    };

    return (
        <>
            <Head title={`Edit Tenant - ${tenant.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Edit Tenant: {tenant.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Update tenant metadata, plan, and operational status.
                    </p>
                </div>

                <Card className="max-w-2xl">
                    <CardHeader>
                        <CardTitle>Tenant Configuration</CardTitle>
                        <CardDescription>
                            Changes apply immediately to tenant routing and
                            access.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Tenant Name *</Label>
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

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="slug">Slug *</Label>
                                    <Input
                                        id="slug"
                                        value={data.slug}
                                        onChange={(e) =>
                                            setData('slug', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.slug} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="domain">Domain</Label>
                                    <Input
                                        id="domain"
                                        value={data.domain}
                                        onChange={(e) =>
                                            setData('domain', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.domain} />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">Phone</Label>
                                    <Input
                                        id="phone"
                                        value={data.phone}
                                        onChange={(e) =>
                                            setData('phone', e.target.value)
                                        }
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="drug_license_no">
                                    Drug License No.
                                </Label>
                                <Input
                                    id="drug_license_no"
                                    value={data.drug_license_no}
                                    onChange={(e) =>
                                        setData(
                                            'drug_license_no',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError message={errors.drug_license_no} />
                            </div>

                            <div className="grid grid-cols-3 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="plan">Plan</Label>
                                    <select
                                        id="plan"
                                        value={data.plan}
                                        onChange={(e) =>
                                            setData('plan', e.target.value)
                                        }
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="free_trial">
                                            Free Trial
                                        </option>
                                        <option value="starter">Starter</option>
                                        <option value="pro">Pro</option>
                                        <option value="enterprise">
                                            Enterprise
                                        </option>
                                    </select>
                                    <InputError message={errors.plan} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="status">Status</Label>
                                    <select
                                        id="status"
                                        value={data.status}
                                        onChange={(e) =>
                                            setData(
                                                'status',
                                                e.target
                                                    .value as AdminTenant['status'],
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="active">Active</option>
                                        <option value="suspended">
                                            Suspended
                                        </option>
                                        <option value="inactive">
                                            Inactive
                                        </option>
                                    </select>
                                    <InputError message={errors.status} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="trial_ends_at">
                                        Trial Ends At
                                    </Label>
                                    <Input
                                        id="trial_ends_at"
                                        type="date"
                                        value={data.trial_ends_at}
                                        onChange={(e) =>
                                            setData(
                                                'trial_ends_at',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={errors.trial_ends_at}
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-3 pt-4">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Saving...' : 'Save Changes'}
                                </Button>
                                <Button asChild variant="outline">
                                    <Link href={`/admin/tenants/${tenant.id}`}>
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

AdminTenantsEdit.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Tenants', href: '/admin/tenants' },
        { title: 'Edit', href: '#' },
    ],
};
