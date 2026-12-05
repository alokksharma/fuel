<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicinePrice;
use App\Models\MedicineUnit;
use App\Services\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MedicineController extends Controller
{
    /**
     * Display a listing of medicines with comprehensive pharma filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Medicine::with([
            'category:id,name,parent_id',
            'brand:id,name',
            'manufacturer:id,name,address,license_number',
            'units',
            'latestPrice',
            'taxRates:id,name,percentage',
        ]);

        // Search across name, generic name, composition, and barcode
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('composition', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('hsn_code', 'like', "%{$search}%");
            });
        }

        // Filter by Category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->query('category_id'));
        }

        // Filter by Brand
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->query('brand_id'));
        }

        // Filter by Manufacturer
        if ($request->filled('manufacturer_id')) {
            $query->where('manufacturer_id', $request->query('manufacturer_id'));
        }

        // Filter by Medicine Type (tablet, capsule, syrup, injection, etc.)
        if ($request->filled('medicine_type')) {
            $query->where('medicine_type', $request->query('medicine_type'));
        }

        // Filter by Prescription Requirement (true/false)
        if ($request->has('prescription_required')) {
            $query->where('prescription_required', filter_var($request->query('prescription_required'), FILTER_VALIDATE_BOOLEAN));
        }

        // Filter by Schedule Classification (Schedule H, Schedule X, OTC, etc.)
        if ($request->filled('schedule_classification')) {
            $query->where('schedule_classification', $request->query('schedule_classification'));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = (int) $request->query('per_page', 15);
        $medicines = $query->latest()->paginate($perPage);

        $tenant = app(TenantManager::class)->getTenant();

        return response()->json([
            'success' => true,
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ] : null,
            'data' => [
                'medicines' => $medicines,
            ],
        ], 200);
    }

    /**
     * Store a newly created medicine with nested units, pricing, and tax rates.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'composition' => ['required', 'string'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'medicine_type' => ['required', 'string', 'max:50'],
            'strength' => ['nullable', 'string', 'max:100'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'prescription_required' => ['nullable', 'boolean'],
            'schedule_classification' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'min_stock_level' => ['nullable', 'integer', 'min:0'],
            'storage_temperature' => ['nullable', 'string', 'max:255'],
            'side_effects' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive,discontinued'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id'],

            // Nested Units (e.g. Strip, Box, Tablet)
            'units' => ['nullable', 'array'],
            'units.*.unit_name' => ['required_with:units', 'string', 'max:50'],
            'units.*.conversion_factor' => ['required_with:units', 'numeric', 'min:0.01'],
            'units.*.is_base_unit' => ['nullable', 'boolean'],

            // Nested Pricing (MRP, purchase price, selling price)
            'price' => ['nullable', 'array'],
            'price.mrp' => ['required_with:price', 'numeric', 'min:0'],
            'price.purchase_price' => ['required_with:price', 'numeric', 'min:0'],
            'price.selling_price' => ['required_with:price', 'numeric', 'min:0'],
            'price.batch_number' => ['nullable', 'string', 'max:100'],

            // Linked Tax Rates
            'tax_rate_ids' => ['nullable', 'array'],
            'tax_rate_ids.*' => ['exists:tax_rates,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $medicine = DB::transaction(function () use ($request) {
            // BelongsToTenant automatically populates tenant_id
            $medicine = Medicine::create($request->only([
                'name',
                'composition',
                'generic_name',
                'medicine_type',
                'strength',
                'hsn_code',
                'prescription_required',
                'schedule_classification',
                'barcode',
                'min_stock_level',
                'storage_temperature',
                'side_effects',
                'status',
                'category_id',
                'brand_id',
                'manufacturer_id',
            ]));

            // Store Units
            if ($request->has('units') && is_array($request->input('units'))) {
                foreach ($request->input('units') as $unitData) {
                    $medicine->units()->create([
                        'unit_name' => $unitData['unit_name'],
                        'conversion_factor' => $unitData['conversion_factor'] ?? 1.00,
                        'is_base_unit' => ! empty($unitData['is_base_unit']),
                    ]);
                }
            }

            // Store Initial Price
            if ($request->has('price') && is_array($request->input('price'))) {
                $priceData = $request->input('price');
                $medicine->prices()->create([
                    'mrp' => $priceData['mrp'],
                    'purchase_price' => $priceData['purchase_price'],
                    'selling_price' => $priceData['selling_price'],
                    'batch_number' => $priceData['batch_number'] ?? null,
                ]);
            }

            // Sync Tax Rates
            if ($request->has('tax_rate_ids') && is_array($request->input('tax_rate_ids'))) {
                $medicine->taxRates()->sync($request->input('tax_rate_ids'));
            }

            return $medicine;
        });

        $medicine->load([
            'category',
            'brand',
            'manufacturer',
            'units',
            'latestPrice',
            'taxRates',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Medicine created successfully',
            'data' => [
                'medicine' => $medicine,
            ],
        ], 201);
    }

    /**
     * Display the specified medicine with complete details.
     */
    public function show(Medicine $medicine): JsonResponse
    {
        $medicine->load([
            'category.parent',
            'brand',
            'manufacturer',
            'units',
            'prices',
            'latestPrice',
            'taxRates',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'medicine' => $medicine,
            ],
        ], 200);
    }

    /**
     * Update the specified medicine.
     */
    public function update(Request $request, Medicine $medicine): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'composition' => ['sometimes', 'required', 'string'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'medicine_type' => ['sometimes', 'required', 'string', 'max:50'],
            'strength' => ['nullable', 'string', 'max:100'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'prescription_required' => ['nullable', 'boolean'],
            'schedule_classification' => ['nullable', 'string', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'min_stock_level' => ['nullable', 'integer', 'min:0'],
            'storage_temperature' => ['nullable', 'string', 'max:255'],
            'side_effects' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,inactive,discontinued'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'manufacturer_id' => ['nullable', 'exists:manufacturers,id'],

            // Optional Units update
            'units' => ['nullable', 'array'],
            'units.*.unit_name' => ['required_with:units', 'string', 'max:50'],
            'units.*.conversion_factor' => ['required_with:units', 'numeric', 'min:0.01'],
            'units.*.is_base_unit' => ['nullable', 'boolean'],

            // Optional Price update (adds new record to maintain pricing history)
            'price' => ['nullable', 'array'],
            'price.mrp' => ['required_with:price', 'numeric', 'min:0'],
            'price.purchase_price' => ['required_with:price', 'numeric', 'min:0'],
            'price.selling_price' => ['required_with:price', 'numeric', 'min:0'],
            'price.batch_number' => ['nullable', 'string', 'max:100'],

            // Optional Tax Rates sync
            'tax_rate_ids' => ['nullable', 'array'],
            'tax_rate_ids.*' => ['exists:tax_rates,id'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::transaction(function () use ($request, $medicine) {
            $medicine->update($request->only([
                'name',
                'composition',
                'generic_name',
                'medicine_type',
                'strength',
                'hsn_code',
                'prescription_required',
                'schedule_classification',
                'barcode',
                'min_stock_level',
                'storage_temperature',
                'side_effects',
                'status',
                'category_id',
                'brand_id',
                'manufacturer_id',
            ]));

            // Update Units if provided
            if ($request->has('units') && is_array($request->input('units'))) {
                $medicine->units()->delete();
                foreach ($request->input('units') as $unitData) {
                    $medicine->units()->create([
                        'unit_name' => $unitData['unit_name'],
                        'conversion_factor' => $unitData['conversion_factor'] ?? 1.00,
                        'is_base_unit' => ! empty($unitData['is_base_unit']),
                    ]);
                }
            }

            // Add new price if price payload is provided
            if ($request->has('price') && is_array($request->input('price'))) {
                $priceData = $request->input('price');
                $medicine->prices()->create([
                    'mrp' => $priceData['mrp'],
                    'purchase_price' => $priceData['purchase_price'],
                    'selling_price' => $priceData['selling_price'],
                    'batch_number' => $priceData['batch_number'] ?? null,
                ]);
            }

            // Sync Tax Rates if provided
            if ($request->has('tax_rate_ids') && is_array($request->input('tax_rate_ids'))) {
                $medicine->taxRates()->sync($request->input('tax_rate_ids'));
            }
        });

        $medicine->load([
            'category',
            'brand',
            'manufacturer',
            'units',
            'latestPrice',
            'taxRates',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Medicine updated successfully',
            'data' => [
                'medicine' => $medicine,
            ],
        ], 200);
    }

    /**
     * Remove the specified medicine from storage.
     */
    public function destroy(Medicine $medicine): JsonResponse
    {
        $medicine->delete();

        return response()->json([
            'success' => true,
            'message' => 'Medicine deleted successfully',
        ], 200);
    }

    /**
     * Get alert for medicines with stock requirements.
     */
    public function lowStock(Request $request): JsonResponse
    {
        $medicines = Medicine::with(['category', 'brand', 'latestPrice'])
            ->where('min_stock_level', '>', 0)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'medicines' => $medicines,
                'count' => $medicines->count(),
            ],
        ], 200);
    }
}
