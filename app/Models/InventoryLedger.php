<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryLedger extends Model
{
    protected $fillable = ['product_id', 'warehouse_id', 'sku', 'available_count', 'reserved_count'];
}
