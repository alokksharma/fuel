<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    /**
     * List all tenants with statistics.
     */
    public function index(): JsonResponse
    {
        $tenants = Tenant::withCount(['users', 'products'])
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'tenants' => $tenants,
            ],
        ], 200);
    }

    /**
     * Create a new tenant and optionally its primary user.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:tenants,slug'],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain'],
            // Optional initial tenant admin credentials
            'user_name' => ['nullable', 'string', 'max:255'],
            'user_email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'user_password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $slug = $request->slug ? Str::slug($request->slug) : Str::slug($request->name);

        // Ensure unique slug
        $baseSlug = $slug;
        $counter = 1;
        while (Tenant::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $tenant = Tenant::create([
            'name' => $request->name,
            'slug' => $slug,
            'domain' => $request->domain,
            'status' => 'active',
        ]);

        $user = null;
        if ($request->filled('user_email')) {
            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $request->user_name ?? "{$tenant->name} Admin",
                'email' => $request->user_email,
                'password' => Hash::make($request->user_password ?? 'password123'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "Tenant [{$tenant->name}] created successfully",
            'data' => [
                'tenant' => $tenant,
                'initial_user' => $user,
            ],
        ], 201);
    }

    /**
     * View details of a specific tenant.
     */
    public function show(Tenant $tenant): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'tenant' => $tenant->loadCount(['users', 'products']),
            ],
        ], 200);
    }

    /**
     * Update tenant details.
     */
    public function update(Request $request, Tenant $tenant): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', 'unique:tenants,slug,' . $tenant->id],
            'domain' => ['nullable', 'string', 'max:255', 'unique:tenants,domain,' . $tenant->id],
            'status' => ['sometimes', 'required', 'string', 'in:active,suspended,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $tenant->update($request->only(['name', 'slug', 'domain', 'status']));

        return response()->json([
            'success' => true,
            'message' => 'Tenant updated successfully',
            'data' => [
                'tenant' => $tenant,
            ],
        ], 200);
    }

    /**
     * Delete a tenant and its scoped data.
     */
    public function destroy(Tenant $tenant): JsonResponse
    {
        $tenant->delete();

        return response()->json([
            'success' => true,
            'message' => "Tenant [{$tenant->name}] and all associated data deleted successfully",
        ], 200);
    }
}
