<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FulfillmentItem extends Model
{
    protected $fillable = ['fulfillment_id', 'product_id', 'quantity'];
}
