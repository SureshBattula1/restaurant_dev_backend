<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KitchenOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'kitchen_order_id',
        'sale_item_id',
        'menu_item_id',
        'quantity',
        'special_instructions',
        'status',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
    ];

    public function kitchenOrder()
    {
        return $this->belongsTo(KitchenOrder::class);
    }

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }
}

