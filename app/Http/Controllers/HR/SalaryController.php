<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Events\SalaryProcessed;
use App\Services\SalaryService;
use Illuminate\Http\Request;

class SalaryController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    protected $salaryService;

    public function __construct(SalaryService $salaryService)
    {
        $this->salaryService = $salaryService;
    }

    public function index(Request $request)
    {
        try {
            $this->getLocationId($request);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'data' => [],
                'pagination' => ['page' => 1, 'per_page' => 10, 'total' => 0, 'last_page' => 1, 'from' => null, 'to' => null],
            ], 400);
        }

        $params = $this->parseDataTableParams($request);
        list($page, $perPage) = $this->getPaginationParams($request);

        $query = \App\Models\SalaryPayment::with(['employee.person', 'location']);

        // Apply location filter using trait
        $this->applyLocationFilter($query, $request);

        // Apply search
        if ($params['search']) {
            $this->applySearch($query, $params['search'], [
                'employee.person.first_name',
                'employee.person.last_name',
                'notes'
            ]);
        }

        // Apply filters
        $this->applyFilters($query, $request, [
            'employee_id' => 'employee_id',
            'status' => 'status',
            'month' => 'salary_month',
            'year' => 'salary_year'
        ]);

        // Apply date range
        $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'payment_date');

        // Apply sorting: only use direct columns or mapped relation columns to avoid invalid SQL
        $sortBy = $params['sort_by'];
        $sortDir = $params['sort_dir'] ?? 'asc';
        $allowedSortColumns = [
            'id', 'employee_id', 'location_id', 'payment_date', 'salary_month', 'salary_year',
            'base_salary', 'overtime_hours', 'overtime_amount', 'deductions', 'bonus', 'net_salary',
            'payment_method', 'status', 'notes', 'created_at', 'updated_at'
        ];
        if ($sortBy === 'employee.person.name') {
            $query->join('employees', 'salary_payments.employee_id', '=', 'employees.id')
                ->join('people', 'employees.person_id', '=', 'people.id')
                ->orderBy('people.first_name', $sortDir)
                ->orderBy('people.last_name', $sortDir)
                ->select('salary_payments.*');
        } elseif ($sortBy && in_array($sortBy, $allowedSortColumns, true)) {
            $this->applySorting($query, $sortBy, $sortDir);
        }

        // Default sort when no valid sort applied
        if (!$sortBy || ($sortBy !== 'employee.person.name' && !in_array($sortBy, $allowedSortColumns, true))) {
            $query->orderBy('payment_date', 'desc')->orderBy('created_at', 'desc');
        }

        $salaries = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json($this->formatDataTableResponse($salaries));
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'nullable|exists:locations,id',
            'salary_month' => 'required|integer|min:1|max:12',
            'salary_year' => 'required|integer|min:2000|max:2100',
        ]);

        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        $locationId = $this->getLocationId($request);
        if (!$locationId) {
            return response()->json([
                'message' => 'Location is required. Please ensure your account is assigned to a location.',
            ], 400);
        }
        $validated['location_id'] = $locationId;

        try {
            $calculation = $this->salaryService->calculateSalary(
                $validated['employee_id'],
                $validated['salary_month'],
                $validated['salary_year'],
                $validated['location_id']
            );

            return response()->json([
                'message' => 'Salary calculated successfully',
                ...$calculation,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function pay(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'nullable|exists:locations,id',
            'salary_month' => 'required|integer|min:1|max:12',
            'salary_year' => 'required|integer|min:2000|max:2100',
            'base_salary' => 'required|numeric|min:0',
            'overtime_hours' => 'nullable|numeric|min:0',
            'overtime_amount' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'payment_method' => 'nullable|in:cash,bank_transfer,cheque,online',
            'payment_date' => 'nullable|date',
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

        try {
            $salaryPayment = $this->salaryService->processPayment(
                $validated['employee_id'],
                $validated
            );

            event(new SalaryProcessed($salaryPayment));

            return response()->json([
                'message' => 'Salary payment processed successfully. Advance payments deducted automatically.',
                'salary_payment' => $salaryPayment->load(['employee.person', 'location']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function getEmployeeSalary($employeeId, Request $request)
    {
        $month = $request->get('month');
        $year = $request->get('year');

        $query = \App\Models\SalaryPayment::with('location')
            ->where('employee_id', $employeeId);

        if ($month) {
            $query->where('salary_month', $month);
        }

        if ($year) {
            $query->where('salary_year', $year);
        }

        $salaries = $query->orderBy('payment_date', 'desc')
            ->get();

        return response()->json($salaries);
    }

    public function report(Request $request)
    {
        $locationId = $this->getLocationId($request);
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        try {
            $report = $this->salaryService->getSalaryReport($locationId, $month, $year);
            return response()->json($report);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function show($id)
    {
        $salary = \App\Models\SalaryPayment::with(['employee.person', 'location'])
            ->findOrFail($id);

        return response()->json($salary);
    }
}
