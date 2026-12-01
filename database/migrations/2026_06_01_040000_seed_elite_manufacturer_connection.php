<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Seed the default Elite Vinyl Windows manufacturer connection.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('vip_manufacturer_connections')->where('code', 'elite')->exists()) {
            DB::table('vip_manufacturer_connections')->insert([
                'name'             => 'Elite Vinyl Windows',
                'code'             => 'elite',
                'integration_type' => 'shared_db',
                'is_active'        => false,
                'contact_name'     => null,
                'contact_email'    => null,
                'contact_phone'    => null,
                'notes'            => 'Shared-database integration via DFOE Enterprise Software.',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('vip_manufacturer_connections')->where('code', 'elite')->delete();
    }
};
