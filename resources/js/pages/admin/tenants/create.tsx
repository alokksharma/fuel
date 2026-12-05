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

interface RoleOption {
    id: number;
    name: string;
    slug?: string | null;
    guard_name: string;
}

interface Props {
    roles: RoleOption[];
}

export default function AdminTenantsCreate({ roles }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        slug: '',
        domain: '',
        email: '',
        phone: '',
        drug_license_no: '',
        plan: 'free_trial',
        trial_ends_at: '',
        status: 'active',
        user_name: '',
        user_email: '',
        user_password: '',
        user_role_id: '',
    });

    const submit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post('/admin/tenants');
    };

    return (
        <>
            <Head title="Create Tenant" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Create Tenant
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Provision a new organization and optionally create its
                        initial user.
                    </p>
                </div>

                <form
                    onSubmit={submit}
                    className="grid max-w-4xl gap-6 lg:grid-cols-2"
                >
                    <Card>
                        <CardHeader>
                            <CardTitle>Organization Details</CardTitle>
                            <CardDescription>
                                Core tenant identity, plan, and status settings.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Tenant Name *</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                    required
                                    placeholder="Apex Healthcare & Pharmacy"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="slug">Slug (optional)</Label>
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
                                <Label htmlFor="domain">
                                    Custom Domain (optional)
                                </Label>
                                <Input
                                    id="domain"
                                    value={data.domain}
                                    onChange={(e) =>
                                        setData('domain', e.target.value)
                                    }
                                    placeholder="apex.example.com"
                                />
                                <InputError message={errors.domain} />
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="email">Contact Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                        placeholder="contact@tenant.com"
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
                                        placeholder="+1 555 0100"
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
                                    placeholder="DL-20B/21B-12345"
                                />
                                <InputError message={errors.drug_license_no} />
                            </div>

                            <div className="grid grid-cols-2 gap-4">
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
                                            setData('status', e.target.value)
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
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="trial_ends_at">
                                    Trial Ends At (optional)
                                </Label>
                                <Input
                                    id="trial_ends_at"
                                    type="date"
                                    value={data.trial_ends_at}
                                    onChange={(e) =>
                                        setData('trial_ends_at', e.target.value)
                                    }
                                />
                                <InputError message={errors.trial_ends_at} />
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle>
                                Initial Tenant User (Optional)
                            </CardTitle>
                            <CardDescription>
                                Create an initial user account scoped to this
                                tenant and assign a role.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-2">
                                <Label htmlFor="user_name">User Name</Label>
                                <Input
                                    id="user_name"
                                    value={data.user_name}
                                    onChange={(e) =>
                                        setData('user_name', e.target.value)
                                    }
                                    placeholder="Tenant Admin"
                                />
                                <InputError message={errors.user_name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="user_email">User Email</Label>
                                <Input
                                    id="user_email"
                                    type="email"
                                    value={data.user_email}
                                    onChange={(e) =>
                                        setData('user_email', e.target.value)
                                    }
                                    placeholder="owner@tenant.com"
                                />
                                <InputError message={errors.user_email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="user_password">Password</Label>
                                <Input
                                    id="user_password"
                                    type="password"
                                    value={data.user_password}
                                    onChange={(e) =>
                                        setData('user_password', e.target.value)
                                    }
                                    placeholder="Minimum 8 characters"
                                />
                                <InputError message={errors.user_password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="user_role_id">
                                    Assign Initial Role
                                </Label>
                                <select
                                    id="user_role_id"
                                    value={data.user_role_id}
                                    onChange={(e) =>
                                        setData('user_role_id', e.target.value)
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">
                                        Default (Admin role if available)
                                    </option>
                                    {roles.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.name} ({r.guard_name})
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.user_role_id} />
                            </div>
                        </CardContent>
                    </Card>

                    <div className="flex items-center gap-3 lg:col-span-2">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Creating...' : 'Create Tenant'}
                        </Button>
                        <Button asChild variant="outline">
                            <Link href="/admin/tenants">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminTenantsCreate.layout = {
    breadcrumbs: [
        { title: 'Admin', href: '/admin/dashboard' },
        { title: 'Tenants', href: '/admin/tenants' },
        { title: 'Create', href: '/admin/tenants/create' },
    ],
};
