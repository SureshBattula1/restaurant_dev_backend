<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'item_id',
        'quantity',
        'required_qty',
        'supplier_qty',
        'price',
        'unit_cost',
        'tax_rate',
        'subtotal',
        'tax',
        'total',
        'received_quantity',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'required_qty' => 'decimal:2',
        'supplier_qty' => 'decimal:2',
        'price' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
        'received_quantity' => 'decimal:2',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function receivingItems()
    {
        return $this->hasMany(ReceivingItem::class);
    }
}




