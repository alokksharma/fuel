<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    /**
     * Display a listing of system users with their roles.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['roles', 'tenant'])->latest();

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role)->orWhere('slug', $request->role);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $users,
            ],
        ], 200);
    }

    /**
     * Store a newly created system user.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'tenant_id' => ['nullable', 'exists:tenants,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tenant_id' => $request->tenant_id,
        ]);

        if ($request->filled('roles')) {
            $user->syncRoles($request->roles);
        }

        // Record user activity
        ActivityLog::record(
            action: 'user_created',
            description: "User [{$user->name}] was registered with roles: " . implode(', ', $request->roles ?? ['None']),
            subject: $user,
            properties: ['email' => $user->email, 'roles' => $request->roles]
        );

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => [
                'user' => $user->load(['roles', 'tenant']),
            ],
        ], 201);
    }

    /**
     * Display a specific user with their roles and recent activity history.
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->load(['roles.permissions', 'tenant']),
                'recent_activity' => $user->activityLogs()->latest()->limit(10)->get(),
            ],
        ], 200);
    }

    /**
     * Update the specified user and their assigned roles.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string'],
            'tenant_id' => ['nullable', 'exists:tenants,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $userData = $request->only(['name', 'email', 'tenant_id']);
        if ($request->filled('password')) {
            $userData['password'] = Hash::make($request->password);
        }

        $user->update($userData);

        if ($request->has('roles')) {
            $user->syncRoles($request->roles);
        }

        // Record activity log
        ActivityLog::record(
            action: 'user_updated',
            description: "User [{$user->name}] profile details or roles were updated",
            subject: $user,
            properties: $request->except(['password'])
        );

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => [
                'user' => $user->load(['roles', 'tenant']),
            ],
        ], 200);
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user): JsonResponse
    {
        $userName = $user->name;
        $userEmail = $user->email;

        // Record activity log before deletion
        ActivityLog::record(
            action: 'user_deleted',
            description: "User [{$userName}] ({$userEmail}) was deleted",
            properties: ['user_id' => $user->id, 'email' => $userEmail]
        );

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => "User [{$userName}] deleted successfully",
        ], 200);
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user->assignRole($request->role);

        ActivityLog::record(
            action: 'role_assigned',
            description: "Role [{$request->role}] assigned to [{$user->name}]",
            subject: $user,
            properties: ['role' => $request->role]
        );

        return response()->json([
            'success' => true,
            'message' => "Role [{$request->role}] assigned to user [{$user->name}] successfully",
            'data' => [
                'user' => $user->load('roles'),
            ],
        ], 200);
    }
}
