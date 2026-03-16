<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'location_id',
        'payment_date',
        'amount',
        'reason',
        'status',
        'repaid_amount',
        'repayment_date',
        'notes',
        'approved_by',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'repayment_date' => 'date',
        'amount' => 'decimal:2',
        'repaid_amount' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getRemainingAmountAttribute()
    {
        return max(0, $this->amount - $this->repaid_amount);
    }

    public function isFullyRepaid()
    {
        return $this->repaid_amount >= $this->amount;
    }
}
