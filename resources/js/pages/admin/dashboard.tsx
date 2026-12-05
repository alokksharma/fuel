import { Head, Link } from '@inertiajs/react';
import {
    Activity,
    ArrowRight,
    Building2,
    KeyRound,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type {
    AdminActivityLog,
    AdminRole,
    AdminStats,
    AdminTenant,
} from '@/types/admin';

interface Props {
    stats: AdminStats;
    recentTenants: AdminTenant[];
    recentRoles: AdminRole[];
    recentActivity: AdminActivityLog[];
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

export default function AdminDashboard({
    stats,
    recentTenants,
    recentRoles,
    recentActivity,
}: Props) {
    return (
        <>
            <Head title="Admin Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Admin Control Center
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Manage tenants, access roles, and system permissions
                            from one place.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button asChild size="sm">
                            <Link href="/admin/tenants/create">New Tenant</Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/admin/roles/create">New Role</Link>
                        </Button>
                        <Button asChild size="sm" variant="outline">
                            <Link href="/admin/permissions/create">
                                New Permission
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Total Tenants
                            </CardTitle>
                            <Building2 className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.tenants_total}
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {stats.tenants_active} active ·{' '}
                                {stats.tenants_suspended} suspended ·{' '}
                                {stats.tenants_inactive} inactive
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Tenant Users
                            </CardTitle>
                            <Users className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.users_total}
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Across all organizations · {stats.admins_total}{' '}
                                system admins
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Roles
                            </CardTitle>
                            <ShieldCheck className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.roles_total}
                            </div>
                            <Link
                                href="/admin/roles"
                                className="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                            >
                                Manage roles <ArrowRight className="size-3" />
                            </Link>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">
                                Permissions
                            </CardTitle>
                            <KeyRound className="size-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">
                                {stats.permissions_total}
                            </div>
                            <Link
                                href="/admin/permissions"
                                className="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                            >
                                Manage permissions{' '}
                                <ArrowRight className="size-3" />
                            </Link>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Recent Tenants</CardTitle>
                                <CardDescription>
                                    Latest registered tenant organizations
                                </CardDescription>
                            </div>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/admin/tenants">View all</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <div className="divide-y">
                                {recentTenants.map((tenant) => (
                                    <div
                                        key={tenant.id}
                                        className="flex items-center justify-between py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="min-w-0">
                                            <Link
                                                href={`/admin/tenants/${tenant.id}`}
                                                className="truncate font-medium hover:underline"
                                            >
                                                {tenant.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {tenant.slug} ·{' '}
                                                {tenant.users_count ?? 0} users
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">
                                                {tenant.plan}
                                            </Badge>
                                            <Badge
                                                variant={statusVariant(
                                                    tenant.status,
                                                )}
                                            >
                                                {tenant.status}
                                            </Badge>
                                        </div>
                                    </div>
                                ))}
                                {recentTenants.length === 0 && (
                                    <p className="py-4 text-center text-sm text-muted-foreground">
                                        No tenants created yet.
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Recent Roles</CardTitle>
                                <CardDescription>
                                    Configured roles across guards
                                </CardDescription>
                            </div>
                            <Button asChild variant="ghost" size="sm">
                                <Link href="/admin/roles">View all</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            <div className="divide-y">
                                {recentRoles.map((role) => (
                                    <div
                                        key={role.id}
                                        className="flex items-center justify-between py-3 first:pt-0 last:pb-0"
                                    >
                                        <div>
                                            <Link
                                                href={`/admin/roles/${role.id}/edit`}
                                                className="font-medium hover:underline"
                                            >
                                                {role.name}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {role.permissions_count ?? 0}{' '}
                                                permissions
                                            </div>
                                        </div>
                                        <Badge variant="secondary">
                                            {role.guard_name}
                                        </Badge>
                                    </div>
                                ))}
                                {recentRoles.length === 0 && (
                                    <p className="py-4 text-center text-sm text-muted-foreground">
                                        No roles defined yet.
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Activity className="size-4 text-muted-foreground" />
                            <CardTitle>Recent System Activity</CardTitle>
                        </div>
                        <CardDescription>
                            Latest recorded user and tenant actions
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="divide-y">
                            {recentActivity.map((log) => (
                                <div
                                    key={log.id}
                                    className="flex flex-col justify-between gap-1 py-2.5 sm:flex-row sm:items-center"
                                >
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">
                                                {log.action}
                                            </Badge>
                                            <span className="text-sm">
                                                {log.description ?? '—'}
                                            </span>
                                        </div>
                                        {log.user && (
                                            <p className="mt-0.5 text-xs text-muted-foreground">
                                                By {log.user.name} (
                                                {log.user.email})
                                            </p>
                                        )}
                                    </div>
                                    <span className="text-xs text-muted-foreground">
                                        {new Date(
                                            log.created_at,
                                        ).toLocaleString()}
                                    </span>
                                </div>
                            ))}
                            {recentActivity.length === 0 && (
                                <p className="py-4 text-center text-sm text-muted-foreground">
                                    No activity logs recorded yet.
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Admin Dashboard',
            href: '/admin/dashboard',
        },
    ],
};
