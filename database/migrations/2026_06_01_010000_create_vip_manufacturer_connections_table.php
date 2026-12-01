<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manufacturer connection settings.
 *
 * Stores which manufacturing partners VIP is connected to.
 * Currently supports Elite Vinyl Windows via shared-database integration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vip_manufacturer_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');                          // e.g. "Elite Vinyl Windows"
            $table->string('code', 50)->unique();            // e.g. "elite"
            $table->string('integration_type', 30)           // shared_db, api, manual
                  ->default('shared_db');
            $table->boolean('is_active')->default(false);    // admin toggle
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vip_manufacturer_connections');
    }
};
