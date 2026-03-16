<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleSuspended extends Model
{
    use HasFactory;

    protected $table = 'sales_suspended';

    protected $fillable = [
        'location_id',
        'customer_id',
        'employee_id',
        'table_number',
        'subtotal',
        'tax_amount',
        'total',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function items()
    {
        return $this->hasMany(SaleSuspendedItem::class, 'sale_suspended_id');
    }

    public function payments()
    {
        return $this->hasMany(SaleSuspendedPayment::class, 'sale_suspended_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}



