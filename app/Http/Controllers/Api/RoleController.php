<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /**
     * List all roles with their assigned permissions.
     */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'roles' => $roles,
            ],
        ], 200);
    }

    /**
     * Create a new role and assign permissions.
     */
    public function store(Request $request): JsonResponse
    {
        $guard = $request->input('guard_name', 'api');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', $guard)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', $guard)],
            'guard_name' => ['nullable', 'string', 'in:api,web,admin-api'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $guard = $request->input('guard_name', 'api');

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => $guard,
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return response()->json([
            'success' => true,
            'message' => 'Role created successfully',
            'data' => [
                'role' => $role->load('permissions'),
            ],
        ], 201);
    }

    /**
     * Display a specific role.
     */
    public function show(Role $role): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'role' => $role->load('permissions'),
            ],
        ], 200);
    }

    /**
     * Update an existing role and its permissions.
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'name')->where('guard_name', $role->guard_name)->ignore($role->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', $role->guard_name)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Prevent renaming the Super Admin role
        if ($role->name === 'Super Admin' && $request->name !== 'Super Admin') {
            return response()->json([
                'success' => false,
                'message' => 'The Super Admin role name cannot be modified.',
            ], 403);
        }

        $role->update([
            'name' => $request->name,
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return response()->json([
            'success' => true,
            'message' => 'Role updated successfully',
            'data' => [
                'role' => $role->load('permissions'),
            ],
        ], 200);
    }

    /**
     * Delete a role.
     */
    public function destroy(Role $role): JsonResponse
    {
        // Protect Super Admin from deletion
        if ($role->name === 'Super Admin') {
            return response()->json([
                'success' => false,
                'message' => 'The Super Admin role cannot be deleted.',
            ], 403);
        }

        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Role deleted successfully',
        ], 200);
    }

    /**
     * List all available permissions.
     */
    public function permissions(Request $request): JsonResponse
    {
        $query = Permission::query()->with('roles:id,name,guard_name');

        if ($request->filled('guard_name')) {
            $query->where('guard_name', $request->string('guard_name'));
        }

        if ($request->filled('module')) {
            $query->where('module', $request->string('module'));
        }

        return response()->json([
            'success' => true,
            'data' => [
                'permissions' => $query->orderBy('name')->get(),
            ],
        ], 200);
    }

    /**
     * Create a new permission.
     */
    public function storePermission(Request $request): JsonResponse
    {
        $guard = $request->input('guard_name', 'api');

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')->where('guard_name', $guard)],
            'slug' => ['nullable', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:100'],
            'guard_name' => ['nullable', 'string', 'in:api,web,admin-api'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $permission = Permission::create([
            'name' => $request->name,
            'slug' => $request->slug ? Str::slug($request->slug) : Str::slug($request->name),
            'module' => $request->module ? Str::slug($request->module) : null,
            'guard_name' => $guard,
            'description' => $request->description,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'success' => true,
            'message' => 'Permission created successfully',
            'data' => [
                'permission' => $permission,
            ],
        ], 201);
    }

    /**
     * Update an existing permission.
     */
    public function updatePermission(Request $request, Permission $permission): JsonResponse
    {
        $guard = $request->input('guard_name', $permission->guard_name);

        $validator = Validator::make($request->all(), [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->where('guard_name', $guard)->ignore($permission->id),
            ],
            'slug' => ['nullable', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:100'],
            'guard_name' => ['sometimes', 'required', 'string', 'in:api,web,admin-api'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $permission->update([
            'name' => $request->input('name', $permission->name),
            'slug' => $request->filled('slug') ? Str::slug($request->slug) : $permission->slug,
            'module' => $request->has('module') ? ($request->module ? Str::slug($request->module) : null) : $permission->module,
            'guard_name' => $guard,
            'description' => $request->input('description', $permission->description),
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'success' => true,
            'message' => 'Permission updated successfully',
            'data' => [
                'permission' => $permission,
            ],
        ], 200);
    }

    /**
     * Delete a permission.
     */
    public function destroyPermission(Permission $permission): JsonResponse
    {
        $permission->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'success' => true,
            'message' => 'Permission deleted successfully',
        ], 200);
    }

    /**
     * Assign role(s) to a user.
     */
    public function assignRoleToUser(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user->assignRole($request->role);

        return response()->json([
            'success' => true,
            'message' => "Role [{$request->role}] assigned to user [{$user->name}] successfully",
            'data' => [
                'user' => $user->load('roles'),
            ],
        ], 200);
    }

    /**
     * Remove a role from a user.
     */
    public function removeRoleFromUser(User $user, Role $role): JsonResponse
    {
        $user->removeRole($role->name);

        return response()->json([
            'success' => true,
            'message' => "Role [{$role->name}] removed from user [{$user->name}] successfully",
            'data' => [
                'user' => $user->load('roles'),
            ],
        ], 200);
    }
}
