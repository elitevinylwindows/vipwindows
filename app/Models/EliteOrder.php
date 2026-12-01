<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only model for accessing Elite's sales orders (shared database).
 * Used by the manufacturing order sync process.
 */
class EliteOrder extends Model
{
    protected $table = 'elitevw_sales_orders';

    // This model is read-only from VIP's perspective
    protected $guarded = ['*'];

    protected $casts = [
        'status_history' => 'array',
    ];

    public function items()
    {
        return $this->hasMany(EliteOrderItem::class, 'order_id');
    }
}
