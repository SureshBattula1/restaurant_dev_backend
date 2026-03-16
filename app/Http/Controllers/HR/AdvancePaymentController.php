<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Models\AdvancePayment;
use Illuminate\Http\Request;

class AdvancePaymentController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function index(Request $request)
    {
        $params = $this->parseDataTableParams($request);
        list($page, $perPage) = $this->getPaginationParams($request);

        $query = AdvancePayment::with(['employee.person', 'location', 'approver']);

        // SECURITY: Apply location filter using trait
        $this->applyLocationFilter($query, $request);

        // Apply search
        if ($params['search']) {
            $this->applySearch($query, $params['search'], [
                'employee.person.first_name',
                'employee.person.last_name',
                'notes',
                'reason'
            ]);
        }

        // Apply filters
        $this->applyFilters($query, $request, [
            'employee_id' => 'employee_id',
            'status' => 'status'
        ]);

        // Apply date range
        $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'payment_date');

        // Apply sorting
        $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

        // Default sort
        if (!$params['sort_by']) {
            $query->orderBy('payment_date', 'desc')->orderBy('created_at', 'desc');
        }

        $advances = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json($this->formatDataTableResponse($advances));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'required|exists:locations,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        $locationId = $this->getLocationId($request);
        if (!$locationId) {
            return response()->json([
                'message' => 'Location is required. Please ensure your account is assigned to a location.',
            ], 400);
        }
        $validated['location_id'] = $locationId;

        $advance = AdvancePayment::create($validated);

        return response()->json([
            'message' => 'Advance payment request created successfully',
            'advance' => $advance->load(['employee.person', 'location']),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $advance = AdvancePayment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'sometimes|in:pending,approved,rejected,repaid',
            'repaid_amount' => 'nullable|numeric|min:0|max:' . $advance->amount,
            'repayment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        // If approving, set approved_by
        if (isset($validated['status']) && $validated['status'] === 'approved' && !$advance->approved_by) {
            $validated['approved_by'] = auth()->id();
        }

        // If fully repaid, update status
        if (isset($validated['repaid_amount'])) {
            $newRepaidAmount = $validated['repaid_amount'];
            if ($newRepaidAmount >= $advance->amount) {
                $validated['status'] = 'repaid';
            }
        }

        $advance->update($validated);

        return response()->json([
            'message' => 'Advance payment updated successfully',
            'advance' => $advance->fresh()->load(['employee.person', 'location', 'approver']),
        ]);
    }

    public function show($id)
    {
        $advance = AdvancePayment::with(['employee.person', 'location', 'approver'])
            ->findOrFail($id);

        return response()->json($advance);
    }

    public function destroy($id)
    {
        $advance = AdvancePayment::findOrFail($id);

        // Only allow deletion if pending
        if ($advance->status !== 'pending') {
            return response()->json([
                'message' => 'Cannot delete advance payment that is not pending',
            ], 400);
        }

        $advance->delete();

        return response()->json([
            'message' => 'Advance payment deleted successfully',
        ]);
    }

    public function getEmployeeAdvances($employeeId, Request $request)
    {
        $query = AdvancePayment::with(['location', 'approver'])
            ->where('employee_id', $employeeId);

        $status = $request->get('status');
        if ($status) {
            $query->where('status', $status);
        }

        $advances = $query->orderBy('payment_date', 'desc')->get();

        return response()->json($advances);
    }
}
