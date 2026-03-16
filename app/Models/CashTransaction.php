<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'cash_register_id',
        'transaction_type',
        'amount',
        'reference_type',
        'reference_id',
        'notes',
        'category',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function cashRegister()
    {
        return $this->belongsTo(DailyCashRegister::class, 'cash_register_id');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function scopeByType($query, $type)
    {
        return $query->where('transaction_type', $type);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    public function scopeByLocation($query, $locationId)
    {
        return $query->whereHas('cashRegister', function ($q) use ($locationId) {
            $q->where('location_id', $locationId);
        });
    }
}

