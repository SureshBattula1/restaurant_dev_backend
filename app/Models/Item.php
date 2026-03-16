<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Item extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'category_id',
        'unit',
        'cost_price',
        'description',
        'track_quantity',
        'low_stock_threshold',
        'expiry_tracking',
        'status',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'track_quantity' => 'boolean',
        'expiry_tracking' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(ItemCategory::class);
    }

    public function taxes()
    {
        return $this->hasMany(ItemTax::class);
    }

    public function images()
    {
        return $this->hasMany(ItemImage::class);
    }

    public function quantities()
    {
        return $this->hasMany(ItemQuantity::class);
    }

    public function recipeIngredients()
    {
        return $this->hasMany(RecipeIngredient::class, 'ingredient_item_id');
    }
}

