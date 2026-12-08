<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = [
        'ingredient_id',
        'user_id',
        'change_amount',
        'type',
        'reference_order_id',
        'note',
    ];

    protected $casts = [
        'change_amount' => 'decimal:2',
    ];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'reference_order_id');
    }
}
