<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SupplierController extends Controller
{
    /**
     * Display a listing of suppliers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::withCount(['purchaseOrders', 'invoices']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%")
                    ->orWhere('drug_license_no', 'like', "%{$search}%");
            });
        }

        $suppliers = $request->boolean('all') ? $query->get() : $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'suppliers' => $suppliers,
            ],
        ], 200);
    }

    /**
     * Store a newly created supplier.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:25'],
            'drug_license_no' => ['nullable', 'string', 'max:100'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::create([
            'name' => $request->name,
            'code' => $request->code,
            'contact_person' => $request->contact_person,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'gstin' => $request->gstin,
            'drug_license_no' => $request->drug_license_no,
            'payment_terms_days' => $request->payment_terms_days ?? 30,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier created successfully.',
            'data' => [
                'supplier' => $supplier,
            ],
        ], 201);
    }

    /**
     * Display the specified supplier.
     */
    public function show(Supplier $supplier): JsonResponse
    {
        $supplier->load([
            'purchaseOrders' => fn($q) => $q->latest()->limit(5),
            'invoices' => fn($q) => $q->latest()->limit(5),
            'payments' => fn($q) => $q->latest()->limit(5),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'supplier' => $supplier,
            ],
        ], 200);
    }

    /**
     * Update the specified supplier.
     */
    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'gstin' => ['nullable', 'string', 'max:25'],
            'drug_license_no' => ['nullable', 'string', 'max:100'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier->update($request->only([
            'name', 'code', 'contact_person', 'email', 'phone',
            'address', 'city', 'gstin', 'drug_license_no',
            'payment_terms_days', 'status',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated successfully.',
            'data' => [
                'supplier' => $supplier,
            ],
        ], 200);
    }

    /**
     * Remove the specified supplier.
     */
    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->purchaseOrders()->exists() || $supplier->invoices()->exists()) {
            $supplier->update(['status' => 'inactive']);

            return response()->json([
                'success' => true,
                'message' => 'Supplier has existing transaction history and has been marked inactive instead of deletion.',
            ], 200);
        }

        $supplier->delete();

        return response()->json([
            'success' => true,
            'message' => 'Supplier deleted successfully.',
        ], 200);
    }
}
