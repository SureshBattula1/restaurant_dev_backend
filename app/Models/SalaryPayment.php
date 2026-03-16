<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'location_id',
        'payment_date',
        'salary_month',
        'salary_year',
        'base_salary',
        'overtime_hours',
        'overtime_amount',
        'deductions',
        'bonus',
        'net_salary',
        'payment_method',
        'status',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'base_salary' => 'decimal:2',
        'overtime_hours' => 'decimal:2',
        'overtime_amount' => 'decimal:2',
        'deductions' => 'decimal:2',
        'bonus' => 'decimal:2',
        'net_salary' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function calculateNetSalary()
    {
        $net = $this->base_salary 
            + $this->overtime_amount 
            + $this->bonus 
            - $this->deductions;
        
        $this->net_salary = max(0, $net);
        return $this->net_salary;
    }

    public function calculateOvertime($hourlyRate, $overtimeHours)
    {
        // Standard overtime calculation: 1.5x for overtime hours
        $this->overtime_hours = $overtimeHours;
        $this->overtime_amount = $hourlyRate * 1.5 * $overtimeHours;
        return $this->overtime_amount;
    }
}
