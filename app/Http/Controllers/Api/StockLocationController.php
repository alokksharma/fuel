<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class StockLocationController extends Controller
{
    /**
     * Display a listing of warehouse and store locations.
     */
    public function index(Request $request): JsonResponse
    {
        $query = StockLocation::withCount('stocks');

        if ($request->has('is_cold_chain')) {
            $query->where('is_cold_chain', $request->boolean('is_cold_chain'));
        }

        if ($search = $request->query('search')) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%");
        }

        $locations = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data' => [
                'locations' => $locations,
            ],
        ], 200);
    }

    /**
     * Store a newly created stock location.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'is_cold_chain' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $location = StockLocation::create([
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'address' => $request->input('address'),
            'is_cold_chain' => $request->boolean('is_cold_chain', false),
            'status' => $request->input('status', 'active'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Stock location created successfully',
            'data' => [
                'location' => $location,
            ],
        ], 201);
    }

    /**
     * Display the specified stock location with its current inventory.
     */
    public function show(StockLocation $stockLocation): JsonResponse
    {
        $stockLocation->load([
            'stocks' => function ($q) {
                $q->where('quantity', '>', 0);
            },
            'stocks.batch.medicine',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'location' => $stockLocation,
            ],
        ], 200);
    }

    /**
     * Update the specified stock location.
     */
    public function update(Request $request, StockLocation $stockLocation): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'is_cold_chain' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $stockLocation->update($request->only([
            'name',
            'code',
            'address',
            'is_cold_chain',
            'status',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Stock location updated successfully',
            'data' => [
                'location' => $stockLocation,
            ],
        ], 200);
    }

    /**
     * Remove the specified stock location.
     */
    public function destroy(StockLocation $stockLocation): JsonResponse
    {
        if ($stockLocation->stocks()->where('quantity', '>', 0)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete stock location with existing inventory. Please transfer all stock first.',
            ], 400);
        }

        $stockLocation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Stock location deleted successfully',
        ], 200);
    }
}
