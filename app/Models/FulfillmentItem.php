<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FulfillmentItem extends Model
{
    protected $fillable = ['fulfillment_id', 'order_item_id', 'quantity'];

    public function fulfillment()
    {
        return $this->belongsTo(Fulfillment::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }
}
