<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleSuspendedItem extends Model
{
    use HasFactory;

    protected $table = 'sales_suspended_items';

    protected $fillable = [
        'sale_suspended_id',
        'item_id',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_rate',
        'subtotal',
        'total',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function saleSuspended()
    {
        return $this->belongsTo(SaleSuspended::class, 'sale_suspended_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function menuItem()
    {
        // Note: This assumes item_id in sales_suspended_items references menu_items
        // If the table still uses item_id pointing to items table, this needs a migration
        return $this->belongsTo(MenuItem::class, 'item_id');
    }
}



