<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only model for Elite's order items (shared database).
 */
class EliteOrderItem extends Model
{
    protected $table = 'elitevw_sales_order_items';
    protected $guarded = ['*'];

    public function order()
    {
        return $this->belongsTo(EliteOrder::class, 'order_id');
    }
}
