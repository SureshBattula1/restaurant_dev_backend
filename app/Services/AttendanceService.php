<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function checkIn($employeeId, $locationId, $notes = null, $checkInTime = null)
    {
        $today = now()->toDateString();
        
        // Use provided time or current time
        $checkInDateTime = $checkInTime ? Carbon::parse($checkInTime) : now();
        
        // Check if attendance already exists for today
        $attendance = Attendance::where('employee_id', $employeeId)
            ->where('location_id', $locationId)
            ->whereDate('date', $today)
            ->first();

        if ($attendance && $attendance->check_in_time) {
            throw new \Exception('Employee has already checked in today');
        }

        if (!$attendance) {
            $attendance = Attendance::create([
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'date' => $today,
                'check_in_time' => $checkInDateTime,
                'status' => 'present',
                'notes' => $notes,
            ]);
        } else {
            $attendance->update([
                'check_in_time' => $checkInDateTime,
                'status' => 'present',
                'notes' => $notes,
            ]);
        }

        return $attendance;
    }

    public function checkOut($attendanceId, $notes = null, $checkOutTime = null)
    {
        $attendance = Attendance::findOrFail($attendanceId);

        if (!$attendance->check_in_time) {
            throw new \Exception('Employee has not checked in yet');
        }

        if ($attendance->check_out_time) {
            throw new \Exception('Employee has already checked out');
        }

        // Use provided time or current time
        $checkOutDateTime = $checkOutTime ? Carbon::parse($checkOutTime) : now();

        $attendance->update([
            'check_out_time' => $checkOutDateTime,
            'notes' => $notes,
        ]);

        // Calculate and update total hours
        $attendance->updateTotalHours();

        return $attendance->fresh();
    }

    public function getDailyAttendance($date, $locationId = null)
    {
        // Ensure date is properly formatted (Y-m-d format)
        $formattedDate = \Carbon\Carbon::parse($date)->format('Y-m-d');
        
        // Query attendance for EXACT date match only
        $query = Attendance::with(['employee.person', 'location'])
            ->whereDate('date', $formattedDate);

        // Must match location if provided
        if ($locationId) {
            $query->where('location_id', $locationId);
        }

        // Return only records matching the exact date and location
        return $query->orderBy('check_in_time', 'asc')->get();
    }

    public function getEmployeeAttendance($employeeId, $startDate, $endDate)
    {
        return Attendance::with('location')
            ->where('employee_id', $employeeId)
            ->whereBetween('date', [$startDate, $endDate])
            ->orderBy('date', 'desc')
            ->get();
    }

    public function calculateHours($checkIn, $checkOut)
    {
        if (!$checkIn || !$checkOut) {
            return 0;
        }

        $checkInTime = Carbon::parse($checkIn);
        $checkOutTime = Carbon::parse($checkOut);
        
        $hours = $checkOutTime->diffInHours($checkInTime);
        $minutes = $checkOutTime->diffInMinutes($checkInTime) % 60;
        
        return $hours + ($minutes / 60);
    }

    public function markAbsent($employeeId, $locationId, $date, $notes = null)
    {
        $attendance = Attendance::firstOrCreate(
            [
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'date' => $date,
            ],
            [
                'status' => 'absent',
                'notes' => $notes,
            ]
        );

        if ($attendance->status !== 'absent') {
            $attendance->update([
                'status' => 'absent',
                'notes' => $notes,
            ]);
        }

        return $attendance;
    }
}
