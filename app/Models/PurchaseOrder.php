<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class PurchaseOrder extends Model
{
    use HasFactory, LogsActivity;

    public const STATUS_CREATED = 'CREATED';
    public const STATUS_SENT_TO_SUPPLIER = 'SENT_TO_SUPPLIER';
    public const STATUS_SUPPLIER_SUBMITTED = 'SUPPLIER_SUBMITTED';
    public const STATUS_CONFIRMED = 'CONFIRMED';
    public const STATUS_RECEIVED = 'RECEIVED';
    public const STATUS_COMPLETED = 'COMPLETED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'supplier_id',
        'location_id',
        'po_number',
        'order_date',
        'expected_date',
        'status',
        'subtotal',
        'tax',
        'total',
        'notes',
        'secure_token',
        'token_expires_at',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'expected_date' => 'date',
        'token_expires_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function receivings()
    {
        return $this->hasMany(Receiving::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}




