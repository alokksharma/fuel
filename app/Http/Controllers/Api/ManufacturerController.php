<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Manufacturer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ManufacturerController extends Controller
{
    /**
     * Display a listing of manufacturers.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Manufacturer::withCount('medicines');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('license_number', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $manufacturers = $query->latest()->paginate((int) $request->query('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => [
                'manufacturers' => $manufacturers,
            ],
        ], 200);
    }

    /**
     * Store a newly created manufacturer.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $manufacturer = Manufacturer::create($request->only([
            'name',
            'address',
            'contact_email',
            'contact_phone',
            'license_number',
            'status',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Manufacturer created successfully',
            'data' => [
                'manufacturer' => $manufacturer,
            ],
        ], 201);
    }

    /**
     * Display the specified manufacturer.
     */
    public function show(Manufacturer $manufacturer): JsonResponse
    {
        $manufacturer->load('medicines.latestPrice');
        $manufacturer->loadCount('medicines');

        return response()->json([
            'success' => true,
            'data' => [
                'manufacturer' => $manufacturer,
            ],
        ], 200);
    }

    /**
     * Update the specified manufacturer.
     */
    public function update(Request $request, Manufacturer $manufacturer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'license_number' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $manufacturer->update($request->only([
            'name',
            'address',
            'contact_email',
            'contact_phone',
            'license_number',
            'status',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Manufacturer updated successfully',
            'data' => [
                'manufacturer' => $manufacturer,
            ],
        ], 200);
    }

    /**
     * Remove the specified manufacturer.
     */
    public function destroy(Manufacturer $manufacturer): JsonResponse
    {
        $manufacturer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Manufacturer deleted successfully',
        ], 200);
    }
}
