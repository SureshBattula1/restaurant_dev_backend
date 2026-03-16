<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyCashRegister extends Model
{
    use HasFactory;

    protected $table = 'daily_cash_register';

    protected $fillable = [
        'location_id',
        'user_id',
        'opening_balance',
        'closing_balance',
        'expected_balance',
        'balance_difference',
        'opening_time',
        'closing_time',
        'status',
        'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'expected_balance' => 'decimal:2',
        'balance_difference' => 'decimal:2',
        'opening_time' => 'datetime',
        'closing_time' => 'datetime',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(CashTransaction::class, 'cash_register_id');
    }
}




