<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'category_id',
        'selling_price',
        'tax_rate',
        'description',
        'image',
        'status',
    ];

    protected $casts = [
        'selling_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
    ];

    protected $appends = ['image_url'];

    public function category()
    {
        return $this->belongsTo(ItemCategory::class);
    }

    public function recipe()
    {
        return $this->hasOne(Recipe::class, 'menu_item_id');
    }

    public function salesItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function kitchenOrderItems()
    {
        return $this->hasMany(KitchenOrderItem::class);
    }

    public function variants()
    {
        return $this->hasMany(MenuItemVariant::class)->ordered();
    }

    public function defaultVariant()
    {
        return $this->hasOne(MenuItemVariant::class)->where('is_default', true);
    }

    public function locations()
    {
        return $this->belongsToMany(Location::class, 'menu_item_locations')
            ->withPivot('is_active')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeForLocation($query, $locationId)
    {
        return $query->whereHas('locations', function ($q) use ($locationId) {
            $q->where('locations.id', $locationId)
              ->where('menu_item_locations.is_active', true);
        });
    }

    public function isActiveInLocation($locationId): bool
    {
        return $this->locations()
            ->where('locations.id', $locationId)
            ->wherePivot('is_active', true)
            ->exists();
    }

    public function isAssignedToLocation($locationId): bool
    {
        return $this->locations()
            ->where('locations.id', $locationId)
            ->exists();
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }
        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image);
    }

    public function getCurrentPrice()
    {
        // If item has variants, return the default variant price or first variant price
        if ($this->relationLoaded('variants') && $this->variants->isNotEmpty()) {
            $defaultVariant = $this->variants->where('is_default', true)->first();
            if ($defaultVariant) {
                return $defaultVariant->price;
            }
            return $this->variants->first()->price;
        }
        return $this->selling_price;
    }

    public function isAvailable()
    {
        if (!$this->recipe) {
            return $this->status === 'active';
        }

        // Check if all ingredients in recipe have sufficient stock
        $recipe = $this->recipe()->with('ingredients.ingredient.quantities')->first();
        
        if (!$recipe) {
            return $this->status === 'active';
        }

        // For now, just check status. Full availability check can be added later
        return $this->status === 'active';
    }
}
