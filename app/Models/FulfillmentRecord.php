<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FulfillmentRecord extends Model
{
    protected $fillable = ['order_id', 'warehouse_id', 'status'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
