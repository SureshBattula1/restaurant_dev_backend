<?php

namespace App\Services;

use App\Models\SalaryPayment;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\AdvancePayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SalaryService
{
    /**
     * Calculate salary for an employee including advance payment deductions
     * 
     * @param int $employeeId
     * @param int $month
     * @param int $year
     * @param int|null $locationId
     * @return array
     */
    public function calculateSalary($employeeId, $month, $year, $locationId = null)
    {
        // Security: Validate employee exists and user has access
        $employee = Employee::with('person', 'location')->findOrFail($employeeId);
        
        // Security: Check location access
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $employee->location_id != $user->location_id) {
            throw new \Exception('Unauthorized access to employee salary');
        }
        
        if ($locationId && $employee->location_id != $locationId) {
            throw new \Exception('Employee location mismatch');
        }

        // Get base salary from employee, or try to get from user if employee salary is 0
        $baseSalary = $employee->salary ?? 0;
        
        // If employee salary is 0 or null, try to get from user
        if ($baseSalary <= 0) {
            // Try to find user by person email
            $person = $employee->person;
            if ($person && $person->email) {
                $user = \App\Models\User::where('email', $person->email)->first();
                if ($user && $user->salary && $user->salary > 0) {
                    // Update employee salary from user
                    $employee->salary = $user->salary;
                    $employee->save();
                    $baseSalary = $user->salary;
                }
            }
        }
        
        if ($baseSalary <= 0) {
            throw new \Exception('Employee base salary is not set. Please set salary in user profile or employee record.');
        }

        // Get attendance for the month
        $attendances = Attendance::where('employee_id', $employeeId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get();

        $totalHours = $attendances->sum('total_hours');
        $presentDays = $attendances->where('status', 'present')->count();
        $absentDays = $attendances->where('status', 'absent')->count();
        $lateDays = $attendances->where('status', 'late')->count();
        $halfDays = $attendances->where('status', 'half_day')->count();
        $workingDays = Carbon::create($year, $month, 1)->daysInMonth;

        // Calculate overtime (assuming 8 hours per day standard)
        $standardHours = $workingDays * 8;
        $overtimeHours = max(0, $totalHours - $standardHours);
        
        // Calculate hourly rate (avoid division by zero)
        $totalStandardHours = $workingDays * 8;
        $hourlyRate = $totalStandardHours > 0 ? $baseSalary / $totalStandardHours : 0;
        $overtimeAmount = round($hourlyRate * 1.5 * $overtimeHours, 2);

        // Calculate deductions for absent days (avoid division by zero)
        $deductionPerDay = $workingDays > 0 ? $baseSalary / $workingDays : 0;
        $absentDeductions = round($deductionPerDay * $absentDays, 2);
        
        // Half day deductions (50% of daily salary)
        $halfDayDeductions = round($deductionPerDay * 0.5 * $halfDays, 2);
        
        // Late day deductions (10% of daily salary per late day)
        $lateDeductions = round($deductionPerDay * 0.1 * $lateDays, 2);
        
        $attendanceDeductions = $absentDeductions + $halfDayDeductions + $lateDeductions;

        // Calculate pending advance payments to deduct
        $advanceDeductions = $this->calculateAdvanceDeductions($employeeId, $locationId ?? $employee->location_id);

        // Total deductions
        $totalDeductions = round($attendanceDeductions + $advanceDeductions['total_advance'], 2);

        // Calculate net salary
        $netSalary = round($baseSalary + $overtimeAmount - $totalDeductions, 2);

        return [
            'employee_id' => $employeeId,
            'location_id' => $locationId ?? $employee->location_id,
            'base_salary' => round($baseSalary, 2),
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'late_days' => $lateDays,
            'half_days' => $halfDays,
            'total_hours' => round($totalHours, 2),
            'overtime_hours' => round($overtimeHours, 2),
            'overtime_amount' => $overtimeAmount,
            'attendance_deductions' => $attendanceDeductions,
            'advance_deductions' => $advanceDeductions,
            'deductions' => $totalDeductions,
            'bonus' => 0,
            'net_salary' => max(0, $netSalary),
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->person->name ?? ($employee->person->first_name . ' ' . $employee->person->last_name),
                'employee_number' => $employee->employee_number,
            ],
        ];
    }

    /**
     * Calculate advance payment deductions for an employee
     * 
     * @param int $employeeId
     * @param int $locationId
     * @return array
     */
    protected function calculateAdvanceDeductions($employeeId, $locationId)
    {
        // Get all pending and approved advance payments that haven't been fully repaid
        $advances = AdvancePayment::where('employee_id', $employeeId)
            ->where('location_id', $locationId)
            ->whereIn('status', ['pending', 'approved'])
            ->get();

        $totalAdvance = 0;
        $advanceDetails = [];

        foreach ($advances as $advance) {
            $remaining = $advance->amount - ($advance->repaid_amount ?? 0);
            if ($remaining > 0) {
                $totalAdvance += $remaining;
                $advanceDetails[] = [
                    'id' => $advance->id,
                    'amount' => $advance->amount,
                    'repaid' => $advance->repaid_amount ?? 0,
                    'remaining' => $remaining,
                    'payment_date' => $advance->payment_date,
                    'reason' => $advance->reason,
                ];
            }
        }

        return [
            'total_advance' => round($totalAdvance, 2),
            'advance_count' => count($advanceDetails),
            'advances' => $advanceDetails,
        ];
    }

    /**
     * Process salary payment with advance deduction and security checks
     * 
     * @param int $employeeId
     * @param array $salaryData
     * @return SalaryPayment
     * @throws \Exception
     */
    public function processPayment($employeeId, $salaryData)
    {
        // Security: Validate employee exists
        $employee = Employee::with('location')->findOrFail($employeeId);
        
        // Security: Check location access
        $user = auth()->user();
        if (!$user->isSuperAdmin() && $employee->location_id != $user->location_id) {
            throw new \Exception('Unauthorized access to process salary');
        }
        
        if ($salaryData['location_id'] != $employee->location_id) {
            throw new \Exception('Employee location mismatch');
        }

        // Security: Validate salary data
        if ($salaryData['net_salary'] < 0) {
            throw new \Exception('Net salary cannot be negative');
        }

        // Check if salary already paid for this month/year
        $existingPayment = SalaryPayment::where('employee_id', $employeeId)
            ->where('salary_month', $salaryData['salary_month'])
            ->where('salary_year', $salaryData['salary_year'])
            ->where('location_id', $salaryData['location_id'])
            ->first();

        if ($existingPayment && $existingPayment->status === 'paid') {
            throw new \Exception('Salary already paid for this month/year');
        }

        // Use database transaction for data integrity
        return DB::transaction(function () use ($employeeId, $salaryData, $existingPayment) {
            // If existing payment exists but not paid, update it
            if ($existingPayment && $existingPayment->status !== 'paid') {
                $existingPayment->update([
                    'payment_date' => $salaryData['payment_date'] ?? now(),
                    'base_salary' => $salaryData['base_salary'],
                    'overtime_hours' => $salaryData['overtime_hours'] ?? 0,
                    'overtime_amount' => $salaryData['overtime_amount'] ?? 0,
                    'deductions' => $salaryData['deductions'] ?? 0,
                    'bonus' => $salaryData['bonus'] ?? 0,
                    'net_salary' => $salaryData['net_salary'],
                    'payment_method' => $salaryData['payment_method'] ?? 'bank_transfer',
                    'status' => 'paid',
                    'notes' => $salaryData['notes'] ?? null,
                ]);
                
                $salaryPayment = $existingPayment;
            } else {
                // Create new salary payment
                $salaryPayment = SalaryPayment::create([
                    'employee_id' => $employeeId,
                    'location_id' => $salaryData['location_id'],
                    'payment_date' => $salaryData['payment_date'] ?? now(),
                    'salary_month' => $salaryData['salary_month'],
                    'salary_year' => $salaryData['salary_year'],
                    'base_salary' => round($salaryData['base_salary'], 2),
                    'overtime_hours' => round($salaryData['overtime_hours'] ?? 0, 2),
                    'overtime_amount' => round($salaryData['overtime_amount'] ?? 0, 2),
                    'deductions' => round($salaryData['deductions'] ?? 0, 2),
                    'bonus' => round($salaryData['bonus'] ?? 0, 2),
                    'net_salary' => round($salaryData['net_salary'], 2),
                    'payment_method' => $salaryData['payment_method'] ?? 'bank_transfer',
                    'status' => 'paid',
                    'notes' => $salaryData['notes'] ?? null,
                ]);
            }

            // Deduct advance payments from salary
            $this->deductAdvancePayments($employeeId, $salaryData['location_id'], $salaryPayment->net_salary);

            return $salaryPayment->fresh();
        });
    }

    /**
     * Deduct advance payments from salary payment
     * 
     * @param int $employeeId
     * @param int $locationId
     * @param float $netSalary
     * @return void
     */
    protected function deductAdvancePayments($employeeId, $locationId, $netSalary)
    {
        // Get all pending and approved advance payments
        $advances = AdvancePayment::where('employee_id', $employeeId)
            ->where('location_id', $locationId)
            ->whereIn('status', ['pending', 'approved'])
            ->orderBy('payment_date', 'asc')
            ->get();

        $remainingSalary = $netSalary;

        foreach ($advances as $advance) {
            if ($remainingSalary <= 0) {
                break;
            }

            $remainingAdvance = $advance->amount - ($advance->repaid_amount ?? 0);
            
            if ($remainingAdvance > 0) {
                // Deduct from salary (up to remaining salary amount)
                $deductionAmount = min($remainingAdvance, $remainingSalary);
                
                $newRepaidAmount = ($advance->repaid_amount ?? 0) + $deductionAmount;
                $remainingSalary -= $deductionAmount;

                // Update advance payment
                $updateData = [
                    'repaid_amount' => round($newRepaidAmount, 2),
                ];

                // If fully repaid, update status
                if ($newRepaidAmount >= $advance->amount) {
                    $updateData['status'] = 'repaid';
                    $updateData['repayment_date'] = now();
                }

                $advance->update($updateData);
            }
        }
    }

    /**
     * Get salary report with security checks
     * 
     * @param int|null $locationId
     * @param int $month
     * @param int $year
     * @return array
     */
    public function getSalaryReport($locationId, $month, $year)
    {
        // Security: Check location access
        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$locationId) {
            $locationId = $user->location_id;
        }

        $query = SalaryPayment::with(['employee.person', 'location'])
            ->where('salary_month', $month)
            ->where('salary_year', $year);

        if ($locationId) {
            $query->where('location_id', $locationId);
        } elseif (!$user->isSuperAdmin()) {
            $query->where('location_id', $user->location_id);
        }

        $payments = $query->orderBy('payment_date', 'desc')->get();

        $totalBaseSalary = round($payments->sum('base_salary'), 2);
        $totalOvertime = round($payments->sum('overtime_amount'), 2);
        $totalDeductions = round($payments->sum('deductions'), 2);
        $totalBonus = round($payments->sum('bonus'), 2);
        $totalNetSalary = round($payments->sum('net_salary'), 2);

        return [
            'month' => $month,
            'year' => $year,
            'location_id' => $locationId,
            'total_employees' => $payments->count(),
            'total_base_salary' => $totalBaseSalary,
            'total_overtime' => $totalOvertime,
            'total_deductions' => $totalDeductions,
            'total_bonus' => $totalBonus,
            'total_net_salary' => $totalNetSalary,
            'salary_payments' => $payments,
        ];
    }

    public function calculateOvertime($employeeId, $month, $year)
    {
        $attendances = Attendance::where('employee_id', $employeeId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get();

        $totalHours = $attendances->sum('total_hours');
        $workingDays = Carbon::create($year, $month, 1)->daysInMonth;
        $standardHours = $workingDays * 8;
        
        return max(0, $totalHours - $standardHours);
    }

    public function applyDeductions($baseSalary, $deductions)
    {
        return max(0, $baseSalary - $deductions);
    }
}

