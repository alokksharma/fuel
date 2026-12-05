<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role as AppRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminRoleController extends Controller
{
    /**
     * Supported authentication guards for roles and permissions.
     *
     * @var list<string>
     */
    private const GUARDS = ['web', 'api', 'admin-api'];

    /**
     * Display a listing of roles with their permissions and usage counts.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $guard = (string) $request->input('guard', 'all');

        $query = Role::query()
            ->with('permissions:id,name,slug,module,guard_name')
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($guard !== '' && $guard !== 'all') {
            $query->where('guard_name', $guard);
        }

        $roles = $query->paginate(12)->withQueryString();

        // Enrich with combined user/model counts from both role_user and model_has_roles,
        // and fallback permissions from permission_role when needed.
        $roleIds = $roles->getCollection()->pluck('id');
        $roleUserCounts = DB::table('role_user')
            ->whereIn('role_id', $roleIds)
            ->select('role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $modelRoleCounts = DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->whereIn('role_id', $roleIds)
            ->select('role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $legacyRolePermissions = AppRole::query()
            ->whereIn('id', $roleIds)
            ->with('permissions:id,name,slug,module,guard_name')
            ->get()
            ->keyBy('id');

        $roles->getCollection()->transform(function (Role $role) use ($roleUserCounts, $modelRoleCounts, $legacyRolePermissions) {
            $mergedPermissions = $this->mergeRolePermissions($role, $legacyRolePermissions->get($role->id));
            $role->setRelation('permissions', $mergedPermissions);
            $role->setAttribute(
                'users_count',
                (int) ($roleUserCounts->get($role->id, 0) + $modelRoleCounts->get($role->id, 0))
            );

            return $role;
        });

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'guards' => self::GUARDS,
            'filters' => [
                'search' => $search,
                'guard' => $guard,
            ],
        ]);
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): Response
    {
        $permissions = Permission::query()
            ->orderBy('guard_name')
            ->orderBy('module')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'module', 'guard_name', 'description']);

        return Inertia::render('admin/roles/create', [
            'permissions' => $permissions,
            'guards' => self::GUARDS,
        ]);
    }

    /**
     * Store a newly created role and sync its permissions.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guard_name' => ['required', 'string', Rule::in(self::GUARDS)],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', $request->input('guard_name')),
            ],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $guard = $validated['guard_name'];
        $slug = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $guard);

        /** @var Role $role */
        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'guard_name' => $guard,
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncPermissionsAcrossPivots($role, $validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role [{$role->name}] ({$role->guard_name}) created successfully.");
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): Response
    {
        $role->load('permissions:id,name,slug,module,guard_name');
        $legacyRole = AppRole::with('permissions:id,name,slug,module,guard_name')->find($role->id);
        $role->setRelation('permissions', $this->mergeRolePermissions($role, $legacyRole));

        $permissions = Permission::query()
            ->where('guard_name', $role->guard_name)
            ->orderBy('module')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'module', 'guard_name', 'description']);

        return Inertia::render('admin/roles/edit', [
            'role' => $role,
            'permissions' => $permissions,
            'guards' => self::GUARDS,
        ]);
    }

    /**
     * Update the specified role and its assigned permissions.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')
                    ->where('guard_name', $role->guard_name)
                    ->ignore($role->id),
            ],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        if ($role->name === 'Super Admin' && $validated['name'] !== 'Super Admin') {
            return back()->withErrors([
                'name' => 'The Super Admin role name cannot be modified.',
            ]);
        }

        $slug = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $role->guard_name, $role->id);

        $role->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
        ]);

        $this->syncPermissionsAcrossPivots($role, $validated['permissions'] ?? []);

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role [{$role->name}] updated successfully.");
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'The Super Admin role cannot be deleted.');
        }

        $name = $role->name;
        AppRole::find($role->id)?->permissions()->detach();
        DB::table('role_user')->where('role_id', $role->id)->delete();
        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('success', "Role [{$name}] deleted successfully.");
    }

    /**
     * Sync permissions on both Spatie's role_has_permissions and legacy permission_role tables.
     *
     * @param  array<int, int|string>  $permissionIds
     */
    private function syncPermissionsAcrossPivots(Role $role, array $permissionIds): void
    {
        $permissions = Permission::query()
            ->where('guard_name', $role->guard_name)
            ->whereIn('id', $permissionIds)
            ->get();

        $role->syncPermissions($permissions);

        $legacyRole = AppRole::find($role->id);
        if ($legacyRole) {
            $legacyRole->permissions()->sync($permissions->pluck('id')->all());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Merge permissions from Spatie role_has_permissions and legacy permission_role.
     *
     * @return Collection<int, mixed>
     */
    private function mergeRolePermissions(Role $role, ?AppRole $legacyRole): Collection
    {
        $spatiePerms = $role->permissions;
        if (! $legacyRole) {
            return $spatiePerms;
        }

        return $spatiePerms
            ->concat($legacyRole->permissions)
            ->unique('id')
            ->values();
    }

    /**
     * Resolve a collision-free slug for a role.
     */
    private function resolveUniqueSlug(?string $requestedSlug, string $name, string $guard, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($requestedSlug ?: $name);
        if ($base === '') {
            $base = 'role';
        }

        $slug = $base;
        $exists = AppRole::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            $slug = "{$base}-{$guard}";
        }

        $counter = 1;
        $candidate = $slug;
        while (
            AppRole::query()
                ->where('slug', $candidate)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = "{$slug}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
