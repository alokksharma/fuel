<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers with filter and search.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Customer::with(['addresses', 'contacts'])
            ->withCount(['orders', 'invoices']);

        if ($request->has('status')) {
            $status = $request->query('status');
            if ($status === 'active' || $status === '1' || $status === 'true') {
                $query->where('status', true);
            } elseif ($status === 'inactive' || $status === '0' || $status === 'false') {
                $query->where('status', false);
            }
        }

        if ($customerType = $request->query('customer_type')) {
            $query->where('customer_type', $customerType);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('customer_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%")
                    ->orWhere('drug_license_number', 'like', "%{$search}%");
            });
        }

        $customers = $request->boolean('all') ? $query->get() : $query->latest()->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'customers' => $customers,
            ],
        ], 200);
    }

    /**
     * Store a newly created customer.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'customer_code' => ['nullable', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:50'],
            'customer_type' => [
                'required',
                'string',
                'in:Retailer,Distributor,Hospital,Clinic,Pharmacy,Institutional buyer',
            ],
            'company_name' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:25'],
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_days' => ['nullable', 'integer', 'min:0'],
            'opening_balance' => ['nullable', 'numeric'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable'],
            // Address details
            'address' => ['nullable', 'string'],
            'address_type' => ['nullable', 'string', 'max:50'],
            'pincode' => ['nullable', 'string', 'max:20'],
            // Key contact person
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_designation' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $code = $request->customer_code ?? $request->code;
        if (! $code) {
            $count = Customer::count() + 1;
            $code = 'CUST-'.str_pad($count, 4, '0', STR_PAD_LEFT);
        }

        $status = true;
        if ($request->has('status')) {
            $rawStatus = $request->status;
            $status = ($rawStatus === false || $rawStatus === 0 || $rawStatus === '0' || $rawStatus === 'inactive') ? false : true;
        }

        $customer = Customer::create([
            'customer_code' => $code,
            'customer_type' => $request->customer_type,
            'name' => $request->name,
            'company_name' => $request->company_name,
            'gstin' => $request->gstin,
            'drug_license_number' => $request->drug_license_number,
            'phone' => $request->phone,
            'email' => $request->email,
            'credit_limit' => $request->credit_limit ?? 0.00,
            'credit_days' => $request->credit_days ?? 30,
            'opening_balance' => $request->opening_balance ?? 0.00,
            'current_balance' => $request->opening_balance ?? 0.00,
            'state_code' => $request->state_code,
            'status' => $status,
        ]);

        // Create Address if provided
        if ($request->filled('address')) {
            $customer->addresses()->create([
                'address_type' => $request->address_type ?? 'billing',
                'type' => $request->address_type ?? 'billing',
                'address' => $request->address,
                'address_line1' => $request->address,
                'state_code' => $request->state_code,
                'pincode' => $request->pincode,
                'postal_code' => $request->pincode,
            ]);
        }

        // Create Contact Person if provided
        if ($request->filled('contact_name')) {
            $customer->contacts()->create([
                'name' => $request->contact_name,
                'phone' => $request->contact_phone ?? $request->phone,
                'email' => $request->contact_email ?? $request->email,
                'designation' => $request->contact_designation ?? 'Representative',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer registered successfully.',
            'data' => [
                'customer' => $customer->load(['addresses', 'contacts']),
            ],
        ], 201);
    }

    /**
     * Display the specified customer with addresses, contacts, and history.
     */
    public function show(Customer $customer): JsonResponse
    {
        $customer->load([
            'addresses',
            'contacts',
            'orders' => fn ($q) => $q->latest()->limit(5),
            'invoices' => fn ($q) => $q->latest()->limit(5),
            'payments' => fn ($q) => $q->latest()->limit(5),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => $customer,
            ],
        ], 200);
    }

    /**
     * Update the specified customer.
     */
    public function update(Request $request, Customer $customer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_code' => ['nullable', 'string', 'max:50'],
            'code' => ['nullable', 'string', 'max:50'],
            'customer_type' => [
                'sometimes',
                'string',
                'in:Retailer,Distributor,Hospital,Clinic,Pharmacy,Institutional buyer',
            ],
            'company_name' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:25'],
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'phone' => ['sometimes', 'required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'credit_days' => ['nullable', 'integer', 'min:0'],
            'opening_balance' => ['nullable', 'numeric'],
            'state_code' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $request->only([
            'name',
            'company_name',
            'customer_type',
            'gstin',
            'drug_license_number',
            'phone',
            'email',
            'credit_limit',
            'credit_days',
            'opening_balance',
            'state_code',
        ]);

        if ($request->filled('customer_code')) {
            $data['customer_code'] = $request->customer_code;
        } elseif ($request->filled('code')) {
            $data['customer_code'] = $request->code;
        }

        if ($request->has('status')) {
            $rawStatus = $request->status;
            $data['status'] = ($rawStatus === false || $rawStatus === 0 || $rawStatus === '0' || $rawStatus === 'inactive') ? false : true;
        }

        $customer->update($data);

        // Address update or creation if supplied
        if ($request->filled('address')) {
            $customer->addresses()->updateOrCreate(
                ['customer_id' => $customer->id, 'address_type' => $request->address_type ?? 'billing'],
                [
                    'type' => $request->address_type ?? 'billing',
                    'address' => $request->address,
                    'address_line1' => $request->address,
                    'state_code' => $request->state_code ?? $customer->state_code,
                    'pincode' => $request->pincode,
                    'postal_code' => $request->pincode,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully.',
            'data' => [
                'customer' => $customer->fresh(['addresses', 'contacts']),
            ],
        ], 200);
    }

    /**
     * Remove the specified customer.
     */
    public function destroy(Customer $customer): JsonResponse
    {
        if ($customer->invoices()->exists() || $customer->orders()->exists()) {
            $customer->update(['status' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Customer has transaction history and has been deactivated.',
            ], 200);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully.',
        ], 200);
    }
}
