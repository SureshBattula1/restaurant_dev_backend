<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleSuspendedPayment extends Model
{
    use HasFactory;

    protected $table = 'sales_suspended_payments';

    protected $fillable = [
        'sale_suspended_id',
        'payment_method',
        'amount',
        'reference_number',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function saleSuspended()
    {
        return $this->belongsTo(SaleSuspended::class, 'sale_suspended_id');
    }
}



