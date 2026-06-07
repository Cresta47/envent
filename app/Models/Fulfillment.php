<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fulfillment extends Model
{
    protected $fillable = ['order_id', 'warehouse_id', 'status'];

    public function items()
    {
        return $this->hasMany(FulfillmentItem::class);
    }
}
