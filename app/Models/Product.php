<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function options()
    {
        return $this->belongsToMany(ProductOption::class, 'product_product_option');
    }

    public function ingredients()
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredients')
            ->withPivot('quantity_required')
            ->withTimestamps();
    }

    public function productIngredients()
    {
        return $this->hasMany(ProductIngredient::class);
    }

    /**
     * Check whether all configured recipe ingredients have sufficient stock for $qty units.
     */
    public function hasSufficientStock(int $qty = 1): bool
    {
        $ingredients = $this->ingredients;
        if ($ingredients->isEmpty()) {
            return true;
        }

        foreach ($ingredients as $ingredient) {
            $required = (float) $ingredient->pivot->quantity_required * $qty;
            if ((float) $ingredient->current_stock < $required) {
                return false;
            }
        }

        return true;
    }
}
