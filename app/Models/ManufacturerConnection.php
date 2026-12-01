<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManufacturerConnection extends Model
{
    protected $table = 'vip_manufacturer_connections';

    protected $fillable = [
        'name',
        'code',
        'integration_type',
        'is_active',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function manufacturingOrders()
    {
        return $this->hasMany(ManufacturingOrder::class, 'manufacturer_connection_id');
    }

    /**
     * Check if this manufacturer uses shared-database integration.
     */
    public function isSharedDb(): bool
    {
        return $this->integration_type === 'shared_db';
    }

    /**
     * Get the active Elite connection (convenience static).
     */
    public static function elite()
    {
        return static::where('code', 'elite')->first();
    }
}
