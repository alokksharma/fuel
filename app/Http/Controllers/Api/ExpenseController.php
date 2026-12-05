<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ExpenseController extends Controller
{
    /**
     * List expense categories.
     */
    public function categories(): JsonResponse
    {
        $categories = ExpenseCategory::withCount('expenses')->get();

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
            ],
        ], 200);
    }

    /**
     * Create an expense category.
     */
    public function storeCategory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $category = ExpenseCategory::create([
            'name' => $request->name,
            'status' => $request->status ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Expense category created successfully.',
            'data' => [
                'category' => $category,
            ],
        ], 201);
    }

    /**
     * Display a listing of expenses.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Expense::with(['category', 'warehouse'])->latest('expense_date');

        if ($categoryId = $request->query('expense_category_id')) {
            $query->where('expense_category_id', $categoryId);
        }

        if ($warehouseId = $request->query('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('expense_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $expenses = $request->boolean('all') ? $query->get() : $query->paginate(15);

        return response()->json([
            'success' => true,
            'data' => [
                'expenses' => $expenses,
            ],
        ], 200);
    }

    /**
     * Store a newly created expense.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'warehouse_id' => ['nullable', 'integer', 'exists:stock_locations,id'],
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'expense_number' => ['nullable', 'string', 'max:50'],
            'expense_date' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $expenseNumber = $request->expense_number ?? ('EXP-' . date('Ymd') . '-' . strtoupper(Str::random(5)));

        $expense = Expense::create([
            'warehouse_id' => $request->warehouse_id,
            'expense_category_id' => $request->expense_category_id,
            'expense_number' => $expenseNumber,
            'expense_date' => $request->expense_date ?? now(),
            'amount' => $request->amount,
            'tax_amount' => $request->tax_amount ?? 0.00,
            'payment_method' => $request->payment_method,
            'description' => $request->description,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Expense logged successfully.',
            'data' => [
                'expense' => $expense->load(['category', 'warehouse']),
            ],
        ], 201);
    }

    /**
     * Display the specified expense.
     */
    public function show(Expense $expense): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'expense' => $expense->load(['category', 'warehouse']),
            ],
        ], 200);
    }
}
