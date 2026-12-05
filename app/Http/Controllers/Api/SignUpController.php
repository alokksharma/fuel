<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\StockLocation;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SignUpController extends Controller
{
    /**
     * Handle Sign up for free for a new Pharmacy tenant with license document verification.
     *
     * Validates file upload:
     * - JPEG, JPG, PNG: Maximum 2MB
     * - PDF: Maximum 6MB
     */
    public function signUpFree(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'], // Pharmacy / Store Name
            'admin_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:50'],
            'drug_license_no' => ['nullable', 'string', 'max:100'],
            // Conditional file validation: PDF max 6MB (6144 KB), Images max 2MB (2048 KB)
            'file' => [
                'nullable',
                'file',
                'mimes:jpeg,png,jpg,pdf',
                'max:6144',
                function ($attribute, $value, $fail) {
                    if (
                        $value &&
                        in_array(strtolower($value->getClientOriginalExtension()), ['jpeg', 'jpg', 'png']) &&
                        $value->getSize() > 2048 * 1024
                    ) {
                        $fail('Image size must not exceed 2MB.');
                    }
                },
            ],
        ], [
            'file.mimes' => 'The document must be a file of type: jpeg, png, jpg, pdf.',
            'file.max' => 'The document size must not exceed 6MB for PDF.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        return DB::transaction(function () use ($request) {
            // Generate unique slug
            $baseSlug = Str::slug($request->name);
            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            // Handle optional uploaded document
            $documentPath = null;
            if ($request->hasFile('file') && $request->file('file')->isValid()) {
                $documentPath = $request->file('file')->store('tenant_documents', 'public');
            }

            // 1. Create Tenant
            $tenant = Tenant::create([
                'name' => $request->name,
                'slug' => $slug,
                'phone' => $request->phone,
                'email' => $request->email,
                'drug_license_no' => $request->drug_license_no,
                'document_path' => $documentPath,
                'plan' => 'free_trial',
                'trial_ends_at' => Carbon::now()->addDays(30),
                'status' => 'active',
            ]);

            // 2. Setup standard default stock locations for immediate pharma operations
            StockLocation::create([
                'tenant_id' => $tenant->id,
                'name' => 'Central Pharmacy Warehouse',
                'code' => 'LOC-WH-01',
                'address' => 'Main Warehouse Storage Area',
                'is_cold_chain' => false,
                'status' => 'active',
            ]);

            StockLocation::create([
                'tenant_id' => $tenant->id,
                'name' => 'Dispensary Counter Shelf A',
                'code' => 'LOC-RET-A1',
                'address' => 'Retail Counter Front Section',
                'is_cold_chain' => false,
                'status' => 'active',
            ]);

            StockLocation::create([
                'tenant_id' => $tenant->id,
                'name' => 'Vaccine & Insulin Cold Storage (2-8°C)',
                'code' => 'LOC-COLD-01',
                'address' => 'Chilled Storage Chamber Unit 1',
                'is_cold_chain' => true,
                'status' => 'active',
            ]);

            // 3. Create Admin User for this tenant
            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $request->admin_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Assign Admin role
            $adminRole = Role::where('name', 'Admin')
                ->orWhere('slug', 'admin')
                ->first();

            if ($adminRole) {
                $user->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            // 4. Generate Passport Auth Token
            $token = $user->createToken('auth_token')->accessToken;

            // 5. Audit Logging
            ActivityLog::record(
                action: 'tenant_signup_free',
                description: "Pharmacy [{$tenant->name}] signed up for free trial with drug license verification document",
                subject: $tenant,
                properties: [
                    'admin_name' => $user->name,
                    'email' => $user->email,
                    'has_document' => ! empty($documentPath),
                    'document_path' => $documentPath,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => "Welcome to Pharma CRM! [{$tenant->name}] has been created with a 30-day Free Trial.",
                'data' => [
                    'tenant' => $tenant,
                    'user' => $user,
                    'token' => $token,
                    'token_type' => 'Bearer',
                ],
            ], 201);
        });
    }
}
