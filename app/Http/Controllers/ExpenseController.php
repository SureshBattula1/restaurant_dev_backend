<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Events\ExpenseCreated;
use App\Events\ExpenseUpdated;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function index(Request $request)
    {
        try {
            $params = $this->parseDataTableParams($request);
            list($page, $perPage) = $this->getPaginationParams($request);

            $query = Expense::with(['category', 'location']);

            // Apply location filter using trait
            $this->applyLocationFilter($query, $request);

            // Apply search
            if ($params['search']) {
                $this->applySearch($query, $params['search'], ['description', 'reference_number']);
            }

            // Apply filters
            $this->applyFilters($query, $request, [
                'category_id' => 'category_id',
                'payment_method' => 'payment_method'
            ]);

            // Apply date range
            $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'expense_date');

            // Apply sorting
            $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

            // Default sort
            if (!$params['sort_by']) {
                $query->orderBy('expense_date', 'desc');
            }

            $expenses = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json($this->formatDataTableResponse($expenses));
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve expenses',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $rules = [
                'category_id' => 'required|exists:expense_categories,id',
                'amount' => 'required|numeric|min:0.01',
                'description' => 'required|string',
                'expense_date' => 'required|date',
                'payment_method' => 'required|in:cash,card,bank_transfer,online',
                'reference_number' => 'nullable|string',
            ];
            if (auth()->user()->isSuperAdmin()) {
                $rules['location_id'] = 'required|exists:locations,id';
            }
            $validated = $request->validate($rules);

            // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
            $locationId = $this->getLocationId($request);
            if (!$locationId) {
                $msg = auth()->user()->isSuperAdmin()
                    ? 'Please select a branch for this expense.'
                    : 'Location is required. Please ensure your account is assigned to a location.';
                return response()->json(['message' => $msg], 400);
            }

            $expense = Expense::create([
                'location_id' => $locationId,
                'category_id' => $validated['category_id'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'expense_date' => $validated['expense_date'],
                'payment_method' => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? null,
                'created_by' => auth()->id(),
            ]);

            event(new ExpenseCreated($expense));

            return response()->json([
                'message' => 'Expense recorded successfully',
                'expense' => $expense->load(['category', 'location']),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to record expense',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $expense = Expense::findOrFail($id);

            $rules = [
                'category_id' => 'sometimes|exists:expense_categories,id',
                'amount' => 'sometimes|numeric|min:0.01',
                'description' => 'sometimes|string',
                'expense_date' => 'sometimes|date',
                'payment_method' => 'sometimes|in:cash,card,bank_transfer,online',
                'reference_number' => 'nullable|string',
            ];
            if (auth()->user()->isSuperAdmin()) {
                $rules['location_id'] = 'sometimes|exists:locations,id';
            }
            $validated = $request->validate($rules);

            $expense->update($validated);

            event(new ExpenseUpdated($expense->fresh()));

            return response()->json([
                'message' => 'Expense updated successfully',
                'expense' => $expense->fresh()->load(['category', 'location']),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Expense not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update expense',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $expense = Expense::findOrFail($id);
            $expense->delete();

            return response()->json(['message' => 'Expense deleted successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Expense not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete expense',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
