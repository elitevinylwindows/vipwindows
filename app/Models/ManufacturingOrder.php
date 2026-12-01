<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ManufacturingOrder extends Model
{
    use SoftDeletes;

    protected $table = 'vip_manufacturing_orders';
    protected $guarded = ['id'];

    protected $casts = [
        'status_history'          => 'array',
        'transmitted_at'          => 'datetime',
        'accepted_at'             => 'datetime',
        'production_started_at'   => 'datetime',
        'production_completed_at' => 'datetime',
        'ready_at'                => 'datetime',
        'shipped_at'              => 'datetime',
        'delivered_at'            => 'datetime',
    ];

    // VIP-side statuses
    const STATUS_PENDING       = 'pending';
    const STATUS_TRANSMITTED   = 'transmitted';
    const STATUS_IN_PRODUCTION = 'in_production';
    const STATUS_COMPLETED     = 'completed';
    const STATUS_READY         = 'ready';
    const STATUS_SHIPPED       = 'shipped';
    const STATUS_DELIVERED     = 'delivered';
    const STATUS_INSTALLED     = 'installed';
    const STATUS_CANCELLED     = 'cancelled';

    const STATUSES = [
        self::STATUS_PENDING       => 'Pending',
        self::STATUS_TRANSMITTED   => 'Transmitted',
        self::STATUS_IN_PRODUCTION => 'In Production',
        self::STATUS_COMPLETED     => 'Completed',
        self::STATUS_READY         => 'Ready for Pickup',
        self::STATUS_SHIPPED       => 'Shipped',
        self::STATUS_DELIVERED     => 'Delivered',
        self::STATUS_INSTALLED     => 'Installed',
        self::STATUS_CANCELLED     => 'Cancelled',
    ];

    // Map Elite statuses to VIP statuses
    const ELITE_STATUS_MAP = [
        'entered'       => self::STATUS_TRANSMITTED,
        'released'      => self::STATUS_TRANSMITTED,
        'invoiced'      => self::STATUS_TRANSMITTED,
        'in_production' => self::STATUS_IN_PRODUCTION,
        'completed'     => self::STATUS_COMPLETED,
        'ready'         => self::STATUS_READY,
        'shipped'       => self::STATUS_SHIPPED,
        'delivered'     => self::STATUS_DELIVERED,
        'cancelled'     => self::STATUS_CANCELLED,
    ];

    // Relationships

    public function quote()
    {
        return $this->belongsTo(VipQuote::class, 'quote_id');
    }

    public function manufacturer()
    {
        return $this->belongsTo(ManufacturerConnection::class, 'manufacturer_connection_id');
    }

    public function transmittedBy()
    {
        return $this->belongsTo(VipUser::class, 'transmitted_by');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class, 'manufacturing_order_id');
    }

    /**
     * Get the linked Elite order (shared DB).
     */
    public function eliteOrder()
    {
        return $this->belongsTo(\App\Models\EliteOrder::class, 'elite_order_id');
    }

    // Helpers

    /**
     * Generate the next MO number.
     */
    public static function nextMoNumber(): string
    {
        $last = static::withTrashed()
            ->where('mo_number', 'like', 'MO-%')
            ->orderByRaw('CAST(SUBSTRING(mo_number, 4) AS UNSIGNED) DESC')
            ->value('mo_number');

        $next = $last ? (int) substr($last, 3) + 1 : 1001;
        return 'MO-' . $next;
    }

    /**
     * Log a status change.
     */
    public function logStatusChange(string $from, string $to, string $source = 'sync', ?string $notes = null): void
    {
        $this->statusLogs()->create([
            'from_status' => $from,
            'to_status'   => $to,
            'source'      => $source,
            'notes'       => $notes,
        ]);

        // Append to JSON history
        $history = $this->status_history ?? [];
        $history[] = [
            'from'      => $from,
            'to'        => $to,
            'source'    => $source,
            'timestamp' => now()->toIso8601String(),
        ];
        $this->status_history = $history;
        $this->save();
    }

    /**
     * Sync status from the linked Elite order.
     */
    public function syncFromElite(): bool
    {
        if (!$this->elite_order_id) {
            return false;
        }

        $eliteOrder = \DB::table('elitevw_sales_orders')
            ->where('id', $this->elite_order_id)
            ->first();

        if (!$eliteOrder) {
            return false;
        }

        $eliteStatus = $eliteOrder->status;
        if ($eliteStatus === $this->elite_status) {
            return false; // no change
        }

        $oldStatus = $this->status;
        $this->elite_status = $eliteStatus;

        // Map to VIP status
        $newVipStatus = self::ELITE_STATUS_MAP[$eliteStatus] ?? $this->status;
        if ($newVipStatus !== $oldStatus) {
            $this->status = $newVipStatus;

            // Set timestamp fields
            $timestampMap = [
                self::STATUS_IN_PRODUCTION => 'production_started_at',
                self::STATUS_COMPLETED     => 'production_completed_at',
                self::STATUS_READY         => 'ready_at',
                self::STATUS_SHIPPED       => 'shipped_at',
                self::STATUS_DELIVERED     => 'delivered_at',
            ];
            if (isset($timestampMap[$newVipStatus]) && !$this->{$timestampMap[$newVipStatus]}) {
                $this->{$timestampMap[$newVipStatus]} = now();
            }

            $this->logStatusChange($oldStatus, $newVipStatus, 'sync', "Elite status: {$eliteStatus}");
        }

        $this->save();
        return true;
    }

    /**
     * Status badge for display.
     */
    public function getStatusBadgeAttribute(): string
    {
        $colors = [
            'pending'       => 'secondary',
            'transmitted'   => 'info',
            'in_production' => 'warning',
            'completed'     => 'primary',
            'ready'         => 'success',
            'shipped'       => 'info',
            'delivered'     => 'success',
            'installed'     => 'dark',
            'cancelled'     => 'danger',
        ];
        $color = $colors[$this->status] ?? 'light';
        $label = self::STATUSES[$this->status] ?? ucfirst($this->status);
        return '<span class="badge bg-' . $color . '">' . $label . '</span>';
    }
}
