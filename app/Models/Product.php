<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'barcode',
        'type',
        'quantity',
        'price_without_vat',
        'price_with_vat',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_without_vat' => 'decimal:2',
        'price_with_vat' => 'decimal:2',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
