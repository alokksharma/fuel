<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Tenant;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminDashboardController extends Controller
{
    /**
     * Display the admin panel dashboard overview.
     */
    public function index(): Response
    {
        $stats = [
            'tenants_total' => Tenant::count(),
            'tenants_active' => Tenant::where('status', 'active')->count(),
            'tenants_suspended' => Tenant::where('status', 'suspended')->count(),
            'tenants_inactive' => Tenant::where('status', 'inactive')->count(),
            'users_total' => User::count(),
            'roles_total' => Role::count(),
            'permissions_total' => Permission::count(),
            'admins_total' => Admin::count(),
        ];

        $recentTenants = Tenant::withCount(['users', 'medicines', 'products'])
            ->latest()
            ->limit(5)
            ->get();

        $recentRoles = Role::withCount('permissions')
            ->latest()
            ->limit(5)
            ->get();

        $recentActivity = ActivityLog::with('user:id,name,email')
            ->latest()
            ->limit(6)
            ->get();

        return Inertia::render('admin/dashboard', [
            'stats' => $stats,
            'recentTenants' => $recentTenants,
            'recentRoles' => $recentRoles,
            'recentActivity' => $recentActivity,
        ]);
    }
}
