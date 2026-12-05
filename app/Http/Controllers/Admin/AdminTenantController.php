<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role as AppRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminTenantController extends Controller
{
    /**
     * Display a paginated listing of tenants with search and filters.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $plan = (string) $request->input('plan', 'all');

        $query = Tenant::query()
            ->withCount(['users', 'medicines', 'products'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('domain', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('drug_license_no', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($plan !== '' && $plan !== 'all') {
            $query->where('plan', $plan);
        }

        $tenants = $query->paginate(12)->withQueryString();

        $plans = Tenant::query()
            ->whereNotNull('plan')
            ->distinct()
            ->pluck('plan')
            ->values();

        return Inertia::render('admin/tenants/index', [
            'tenants' => $tenants,
            'plans' => $plans,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'plan' => $plan,
            ],
        ]);
    }

    /**
     * Show the form for creating a new tenant.
     */
    public function create(): Response
    {
        $roles = AppRole::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'guard_name']);

        return Inertia::render('admin/tenants/create', [
            'roles' => $roles,
        ]);
    }

    /**
     * Store a newly created tenant and optional initial admin user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:tenants,slug'],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'drug_license_no' => ['nullable', 'string', 'max:100'],
            'plan' => ['required', 'string', 'in:free_trial,starter,pro,enterprise'],
            'trial_ends_at' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
            'user_name' => ['nullable', 'string', 'max:255', 'required_with:user_email'],
            'user_email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'user_password' => ['nullable', 'string', 'min:8', 'required_with:user_email'],
            'user_role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ]);

        $tenant = DB::transaction(function () use ($validated) {
            $baseSlug = Str::slug((string) ($validated['slug'] ?? $validated['name']));
            if ($baseSlug === '') {
                $baseSlug = 'tenant';
            }

            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'domain' => ($validated['domain'] ?? '') !== '' ? $validated['domain'] : null,
                'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
                'phone' => ($validated['phone'] ?? '') !== '' ? $validated['phone'] : null,
                'drug_license_no' => ($validated['drug_license_no'] ?? '') !== '' ? $validated['drug_license_no'] : null,
                'plan' => $validated['plan'],
                'trial_ends_at' => ($validated['trial_ends_at'] ?? '') !== '' ? $validated['trial_ends_at'] : null,
                'status' => $validated['status'],
            ]);

            if (! empty($validated['user_email'])) {
                $user = User::create([
                    'tenant_id' => $tenant->id,
                    'name' => $validated['user_name'] ?? "{$tenant->name} Admin",
                    'email' => $validated['user_email'],
                    'password' => Hash::make((string) $validated['user_password']),
                ]);

                if (! empty($validated['user_role_id'])) {
                    $user->roles()->syncWithoutDetaching([$validated['user_role_id']]);
                } else {
                    $defaultRole = AppRole::where('name', 'Admin')
                        ->orWhere('slug', 'admin')
                        ->first();
                    if ($defaultRole) {
                        $user->roles()->syncWithoutDetaching([$defaultRole->id]);
                    }
                }
            }

            return $tenant;
        });

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('success', "Tenant [{$tenant->name}] created successfully.");
    }

    /**
     * Display the specified tenant, its stats, and its users & role assignments.
     */
    public function show(Tenant $tenant): Response
    {
        $tenant->loadCount([
            'users',
            'medicines',
            'products',
            'customers',
            'suppliers',
            'salesInvoices',
        ]);

        $users = $tenant->users()
            ->with('roles:id,name,slug,guard_name')
            ->latest()
            ->get(['id', 'tenant_id', 'name', 'email', 'email_verified_at', 'created_at']);

        $roles = AppRole::query()
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'guard_name']);

        return Inertia::render('admin/tenants/show', [
            'tenant' => $tenant,
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    /**
     * Show the form for editing the specified tenant.
     */
    public function edit(Tenant $tenant): Response
    {
        return Inertia::render('admin/tenants/edit', [
            'tenant' => $tenant,
        ]);
    }

    /**
     * Update the specified tenant in storage.
     */
    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tenants', 'slug')->ignore($tenant->id),
            ],
            'domain' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('tenants', 'domain')->ignore($tenant->id),
            ],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'drug_license_no' => ['nullable', 'string', 'max:100'],
            'plan' => ['required', 'string', 'in:free_trial,starter,pro,enterprise'],
            'trial_ends_at' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
        ]);

        $tenant->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'domain' => ($validated['domain'] ?? '') !== '' ? $validated['domain'] : null,
            'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
            'phone' => ($validated['phone'] ?? '') !== '' ? $validated['phone'] : null,
            'drug_license_no' => ($validated['drug_license_no'] ?? '') !== '' ? $validated['drug_license_no'] : null,
            'plan' => $validated['plan'],
            'trial_ends_at' => ($validated['trial_ends_at'] ?? '') !== '' ? $validated['trial_ends_at'] : null,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('success', "Tenant [{$tenant->name}] updated successfully.");
    }

    /**
     * Quickly update a tenant's operational status.
     */
    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,suspended,inactive'],
        ]);

        $tenant->update(['status' => $validated['status']]);

        return back()->with('success', "Tenant [{$tenant->name}] status changed to {$validated['status']}.");
    }

    /**
     * Create a user scoped to the given tenant with optional roles.
     */
    public function storeUser(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        if (! empty($validated['roles'])) {
            $user->roles()->sync($validated['roles']);
        }

        return back()->with('success', "User [{$user->name}] added to [{$tenant->name}].");
    }

    /**
     * Sync roles assigned to a specific user belonging to this tenant.
     */
    public function syncUserRoles(Request $request, Tenant $tenant, User $user): RedirectResponse
    {
        if ($user->tenant_id !== $tenant->id) {
            abort(404);
        }

        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user->roles()->sync($validated['roles'] ?? []);

        return back()->with('success', "Roles updated for [{$user->name}].");
    }

    /**
     * Remove the specified tenant from storage.
     */
    public function destroy(Tenant $tenant): RedirectResponse
    {
        $name = $tenant->name;
        $tenant->delete();

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenant [{$name}] deleted successfully.");
    }
}
