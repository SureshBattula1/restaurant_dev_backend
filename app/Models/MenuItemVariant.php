<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MenuItemVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'menu_item_id',
        'name',
        'slug',
        'price',
        'display_order',
        'is_default',
        'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'display_order' => 'integer',
        'is_default' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($variant) {
            if (empty($variant->slug)) {
                $variant->slug = Str::slug($variant->name);
            }
        });

        static::updating(function ($variant) {
            if ($variant->isDirty('name') && empty($variant->slug)) {
                $variant->slug = Str::slug($variant->name);
            }
        });

        // Ensure only one default variant per menu item
        static::saving(function ($variant) {
            if ($variant->is_default) {
                static::where('menu_item_id', $variant->menu_item_id)
                    ->where('id', '!=', $variant->id)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class, 'menu_item_variant_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('name');
    }

    public function scopeForMenuItem($query, $menuItemId)
    {
        return $query->where('menu_item_id', $menuItemId);
    }
}
