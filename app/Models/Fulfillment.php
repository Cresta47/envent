<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fulfillment extends Model
{
    protected $fillable = ['order_id', 'warehouse_id', 'status', 'tracking_number'];

    public function items()
    {
        return $this->hasMany(FulfillmentItem::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
}
