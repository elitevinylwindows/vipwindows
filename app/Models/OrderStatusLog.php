<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderStatusLog extends Model
{
    protected $table = 'vip_order_status_logs';

    protected $fillable = [
        'manufacturing_order_id',
        'from_status',
        'to_status',
        'source',
        'notes',
    ];

    public function manufacturingOrder()
    {
        return $this->belongsTo(ManufacturingOrder::class, 'manufacturing_order_id');
    }
}
