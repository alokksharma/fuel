<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaxRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TaxRateController extends Controller
{
    /**
     * Display a listing of tax rates.
     */
    public function index(Request $request): JsonResponse
    {
        $taxRates = TaxRate::withCount('medicines')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'tax_rates' => $taxRates,
            ],
        ], 200);
    }

    /**
     * Store a newly created tax rate.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $taxRate = TaxRate::create([
            'name' => $request->input('name'),
            'percentage' => $request->input('percentage'),
            'status' => $request->input('status', 'active'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tax rate created successfully',
            'data' => [
                'tax_rate' => $taxRate,
            ],
        ], 201);
    }

    /**
     * Display the specified tax rate.
     */
    public function show(TaxRate $taxRate): JsonResponse
    {
        $taxRate->loadCount('medicines');

        return response()->json([
            'success' => true,
            'data' => [
                'tax_rate' => $taxRate,
            ],
        ], 200);
    }

    /**
     * Update the specified tax rate.
     */
    public function update(Request $request, TaxRate $taxRate): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'percentage' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $taxRate->update($request->only([
            'name',
            'percentage',
            'status',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Tax rate updated successfully',
            'data' => [
                'tax_rate' => $taxRate,
            ],
        ], 200);
    }

    /**
     * Remove the specified tax rate.
     */
    public function destroy(TaxRate $taxRate): JsonResponse
    {
        $taxRate->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tax rate deleted successfully',
        ], 200);
    }
}
