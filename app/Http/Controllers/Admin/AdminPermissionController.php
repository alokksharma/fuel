<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission as AppPermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class AdminPermissionController extends Controller
{
    /**
     * Supported authentication guards for permissions.
     *
     * @var list<string>
     */
    private const GUARDS = ['web', 'api', 'admin-api'];

    /**
     * Display a listing of permissions with search and filters.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $guard = (string) $request->input('guard', 'all');
        $module = (string) $request->input('module', 'all');

        $query = Permission::query()
            ->with('roles:id,name,guard_name')
            ->orderBy('module')
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($guard !== '' && $guard !== 'all') {
            $query->where('guard_name', $guard);
        }

        if ($module !== '' && $module !== 'all') {
            $query->where('module', $module);
        }

        $permissions = $query->paginate(20)->withQueryString();

        $modules = AppPermission::query()
            ->whereNotNull('module')
            ->where('module', '!=', '')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->values();

        return Inertia::render('admin/permissions/index', [
            'permissions' => $permissions,
            'guards' => self::GUARDS,
            'modules' => $modules,
            'filters' => [
                'search' => $search,
                'guard' => $guard,
                'module' => $module,
            ],
        ]);
    }

    /**
     * Show the form for creating a new permission.
     */
    public function create(): Response
    {
        $modules = AppPermission::query()
            ->whereNotNull('module')
            ->where('module', '!=', '')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->values();

        return Inertia::render('admin/permissions/create', [
            'guards' => self::GUARDS,
            'modules' => $modules,
        ]);
    }

    /**
     * Store a newly created permission in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guard_name' => ['required', 'string', Rule::in(self::GUARDS)],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->where('guard_name', $request->input('guard_name')),
            ],
            'slug' => ['nullable', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $guard = $validated['guard_name'];
        $slug = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $guard);

        $permission = Permission::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'module' => ! empty($validated['module']) ? Str::slug($validated['module']) : null,
            'guard_name' => $guard,
            'description' => $validated['description'] ?? null,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Permission [{$permission->name}] ({$permission->guard_name}) created successfully.");
    }

    /**
     * Show the form for editing the specified permission.
     */
    public function edit(Permission $permission): Response
    {
        $modules = AppPermission::query()
            ->whereNotNull('module')
            ->where('module', '!=', '')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->values();

        return Inertia::render('admin/permissions/edit', [
            'permission' => $permission,
            'guards' => self::GUARDS,
            'modules' => $modules,
        ]);
    }

    /**
     * Update the specified permission in storage.
     */
    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validate([
            'guard_name' => ['required', 'string', Rule::in(self::GUARDS)],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')
                    ->where('guard_name', $request->input('guard_name'))
                    ->ignore($permission->id),
            ],
            'slug' => ['nullable', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $guard = $validated['guard_name'];
        $slug = $this->resolveUniqueSlug($validated['slug'] ?? null, $validated['name'], $guard, $permission->id);

        $permission->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'module' => ! empty($validated['module']) ? Str::slug($validated['module']) : null,
            'guard_name' => $guard,
            'description' => $validated['description'] ?? null,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Permission [{$permission->name}] updated successfully.");
    }

    /**
     * Remove the specified permission from storage.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        $name = $permission->name;
        DB::table('permission_role')->where('permission_id', $permission->id)->delete();
        $permission->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.permissions.index')
            ->with('success', "Permission [{$name}] deleted successfully.");
    }

    /**
     * Resolve a collision-free slug for a permission.
     */
    private function resolveUniqueSlug(?string $requestedSlug, string $name, string $guard, int|string|null $ignoreId = null): string
    {
        $base = Str::slug($requestedSlug ?: $name);
        if ($base === '') {
            $base = 'permission';
        }

        $slug = $base;
        $exists = AppPermission::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            $slug = "{$base}-{$guard}";
        }

        $counter = 1;
        $candidate = $slug;
        while (
            AppPermission::query()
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
