<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'quantity', 'price', 'fulfillment_record_id'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function fulfillmentRecord()
    {
        return $this->belongsTo(FulfillmentRecord::class);
    }
}
