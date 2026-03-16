<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleTax extends Model
{
    use HasFactory;

    protected $table = 'sales_taxes';

    protected $fillable = [
        'sale_id',
        'tax_name',
        'tax_rate',
        'tax_amount',
    ];

    protected $casts = [
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}


