<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FulfillmentRecord extends Model
{
    protected $fillable = ['order_id', 'order_item_id', 'warehouse_id', 'quantity', 'status'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
