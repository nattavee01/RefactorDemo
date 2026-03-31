<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $primaryKey = 'product_number';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'product_number',
        'name',
        'price',
        'stock_quantity',
    ];

    protected function casts(): array
    {
        return [
            'price'          => 'decimal:2',
            'stock_quantity' => 'integer',
        ];
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class, 'product_number', 'product_number');
    }
}
