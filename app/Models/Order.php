<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'customer_email', 'customer_name', 'total_amount', 'status',
        'payment_method', 'carrier', 'shipping_address', 'shipping_city', 'shipping_zip_code',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}