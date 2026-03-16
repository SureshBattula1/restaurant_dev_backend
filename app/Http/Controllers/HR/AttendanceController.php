<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Events\AttendanceUpdated;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    protected $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    public function checkIn(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'required|exists:locations,id',
            'check_in_time' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        try {
            $attendance = $this->attendanceService->checkIn(
                $validated['employee_id'],
                $validated['location_id'],
                $validated['notes'] ?? null,
                $validated['check_in_time'] ?? null
            );

            return response()->json([
                'message' => 'Check-in successful',
                'attendance' => $attendance->load(['employee.person', 'location']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function checkOut(Request $request, $id)
    {
        $validated = $request->validate([
            'check_out_time' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        try {
            $attendance = $this->attendanceService->checkOut(
                $id, 
                $validated['notes'] ?? null,
                $validated['check_out_time'] ?? null
            );

            return response()->json([
                'message' => 'Check-out successful',
                'attendance' => $attendance->load(['employee.person', 'location']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function index(Request $request)
    {
        $params = $this->parseDataTableParams($request);
        list($page, $perPage) = $this->getPaginationParams($request);

        $query = \App\Models\Attendance::with(['employee.person', 'location']);

        // Apply location filter using trait
        $this->applyLocationFilter($query, $request);

        // Apply search
        if ($params['search']) {
            $this->applySearch($query, $params['search'], [
                'employee.person.first_name',
                'employee.person.last_name',
                'employee.person.email'
            ]);
        }

        // Apply filters
        $this->applyFilters($query, $request, [
            'employee_id' => 'employee_id',
            'status' => 'status'
        ]);

        // Apply date range
        $dateFrom = $params['date_from'] ?: $request->get('date_from', now()->startOfMonth());
        $dateTo = $params['date_to'] ?: $request->get('date_to', now()->endOfMonth());
        $this->applyDateRange($query, $dateFrom, $dateTo, 'date');

        // Apply sorting
        $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

        // Default sort
        if (!$params['sort_by']) {
            $query->orderBy('date', 'desc')->orderBy('check_in_time', 'desc');
        }

        $attendances = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json($this->formatDataTableResponse($attendances));
    }

    public function show($id)
    {
        $attendance = \App\Models\Attendance::with(['employee.person', 'location'])
            ->findOrFail($id);

        return response()->json($attendance);
    }

    public function getEmployeeAttendance($employeeId, Request $request)
    {
        $startDate = $request->get('date_from', now()->startOfMonth());
        $endDate = $request->get('date_to', now()->endOfMonth());

        $attendances = $this->attendanceService->getEmployeeAttendance(
            $employeeId,
            $startDate,
            $endDate
        );

        return response()->json($attendances);
    }

    public function getDailyAttendance(Request $request)
    {
        $date = $request->get('date', now()->toDateString());
        $locationId = $this->getLocationId($request);

        // Ensure date is properly formatted (Y-m-d format)
        $formattedDate = \Carbon\Carbon::parse($date)->format('Y-m-d');
        
        // Get attendances for the SPECIFIC date and location only
        $attendances = $this->attendanceService->getDailyAttendance($formattedDate, $locationId);

        return response()->json([
            'date' => $formattedDate, // Return the formatted date for frontend validation
            'location_id' => $locationId,
            'attendances' => $attendances, // Only records matching the exact date
        ]);
    }

    public function update(Request $request, $id)
    {
        $attendance = \App\Models\Attendance::findOrFail($id);

        $validated = $request->validate([
            'check_in_time' => 'nullable|date',
            'check_out_time' => 'nullable|date',
            'status' => 'sometimes|in:present,absent,late,half_day',
            'notes' => 'nullable|string',
        ]);

        $attendance->update($validated);

        if ($attendance->check_in_time && $attendance->check_out_time) {
            $attendance->updateTotalHours();
        }

        event(new AttendanceUpdated($attendance->fresh()));

        return response()->json([
            'message' => 'Attendance updated successfully',
            'attendance' => $attendance->fresh()->load(['employee.person', 'location']),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'required|exists:locations,id',
            'date' => 'required|date',
            'check_in_time' => 'nullable|date',
            'check_out_time' => 'nullable|date',
            'status' => 'required|in:present,absent,late,half_day',
            'notes' => 'nullable|string',
        ]);

        // Check if attendance already exists for this employee, date, and location
        $existing = \App\Models\Attendance::where('employee_id', $validated['employee_id'])
            ->where('location_id', $validated['location_id'])
            ->whereDate('date', $validated['date'])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Attendance already exists for this employee on this date',
                'attendance' => $existing->load(['employee.person', 'location']),
            ], 400);
        }

        $attendance = \App\Models\Attendance::create($validated);

        // Calculate total hours if both check-in and check-out are provided
        if ($attendance->check_in_time && $attendance->check_out_time) {
            $attendance->updateTotalHours();
        }

        event(new AttendanceUpdated($attendance->fresh()));

        return response()->json([
            'message' => 'Attendance created successfully',
            'attendance' => $attendance->fresh()->load(['employee.person', 'location']),
        ], 201);
    }

    public function markAbsent(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'location_id' => 'required|exists:locations,id',
            'date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $attendance = $this->attendanceService->markAbsent(
            $validated['employee_id'],
            $validated['location_id'],
            $validated['date'],
            $validated['notes'] ?? null
        );

        return response()->json([
            'message' => 'Absence marked successfully',
            'attendance' => $attendance->load(['employee.person', 'location']),
        ]);
    }

    public function bulkSave(Request $request)
    {
        $validated = $request->validate([
            'attendances' => 'required|array|min:1',
            'attendances.*.employee_id' => 'required|exists:employees,id',
            'attendances.*.location_id' => 'required|exists:locations,id',
            'attendances.*.date' => 'required|date',
            'attendances.*.status' => 'required|in:present,absent,late,half_day',
            'attendances.*.check_in_time' => 'nullable|date',
            'attendances.*.check_out_time' => 'nullable|date',
            'attendances.*.notes' => 'nullable|string',
        ]);

        $saved = [];
        $errors = [];

        foreach ($validated['attendances'] as $index => $attendanceData) {
            try {
                // Ensure date is properly formatted (Y-m-d format)
                $targetDate = \Carbon\Carbon::parse($attendanceData['date'])->format('Y-m-d');
                
                // Validate: Only process if date is valid
                if (!$targetDate) {
                    $errors[] = [
                        'index' => $index,
                        'employee_id' => $attendanceData['employee_id'],
                        'error' => 'Invalid date format'
                    ];
                    continue;
                }
                
                // Check if attendance already exists FOR THIS SPECIFIC DATE ONLY
                // Using whereDate ensures we match only the date part, ignoring time
                // Must match: employee_id + location_id + exact date
                $existing = \App\Models\Attendance::where('employee_id', $attendanceData['employee_id'])
                    ->where('location_id', $attendanceData['location_id'])
                    ->whereDate('date', $targetDate)
                    ->first();
                
                // Additional validation: If existing record found, verify date matches exactly
                if ($existing) {
                    $existingDate = \Carbon\Carbon::parse($existing->date)->format('Y-m-d');
                    if ($existingDate !== $targetDate) {
                        // Date mismatch - skip this record
                        $errors[] = [
                            'index' => $index,
                            'employee_id' => $attendanceData['employee_id'],
                            'error' => 'Date mismatch: existing record date does not match requested date'
                        ];
                        continue;
                    }
                }

                if ($existing) {
                    // Update existing attendance for THIS SPECIFIC DATE ONLY
                    // The query above already filters by employee_id, location_id, AND date
                    // Only update times if explicitly provided in the request
                    $updateData = [
                        'status' => $attendanceData['status'],
                        'notes' => $attendanceData['notes'] ?? $existing->notes,
                    ];
                    
                    // Only update check_in_time if explicitly provided in request
                    // If not provided, keep the existing value (don't send null)
                    if (isset($attendanceData['check_in_time']) && $attendanceData['check_in_time'] !== null && $attendanceData['check_in_time'] !== '') {
                        $updateData['check_in_time'] = $attendanceData['check_in_time'];
                    }
                    // If check_in_time is not in the request, don't update it - preserve existing
                    
                    // Only update check_out_time if explicitly provided in request
                    // If not provided, keep the existing value (don't send null)
                    if (isset($attendanceData['check_out_time']) && $attendanceData['check_out_time'] !== null && $attendanceData['check_out_time'] !== '') {
                        $updateData['check_out_time'] = $attendanceData['check_out_time'];
                    }
                    // If check_out_time is not in the request, don't update it - preserve existing
                    
                    // Update only the record for this specific date
                    $existing->update($updateData);

                    if ($existing->check_in_time && $existing->check_out_time) {
                        $existing->updateTotalHours();
                    }

                    $saved[] = $existing->fresh()->load(['employee.person', 'location']);
                } else {
                    // Create new attendance for THIS SPECIFIC DATE ONLY
                    // Ensure date is set correctly
                    $attendanceData['date'] = $targetDate;
                    $attendance = \App\Models\Attendance::create($attendanceData);

                    if ($attendance->check_in_time && $attendance->check_out_time) {
                        $attendance->updateTotalHours();
                    }

                    $saved[] = $attendance->fresh()->load(['employee.person', 'location']);
                }

                event(new AttendanceUpdated($saved[count($saved) - 1]));
            } catch (\Exception $e) {
                $errors[] = [
                    'index' => $index,
                    'employee_id' => $attendanceData['employee_id'],
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'message' => count($saved) . ' attendance record(s) saved successfully',
            'saved' => $saved,
            'errors' => $errors,
        ], count($saved) > 0 ? 200 : 400);
    }
}