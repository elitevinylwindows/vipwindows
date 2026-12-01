<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order status sync log.
 *
 * Every time the sync process detects a status change on the Elite side,
 * it logs a row here for audit and display in VIP's order tracking UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vip_order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('manufacturing_order_id');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('source', 20)->default('sync');  // sync, manual, webhook
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('manufacturing_order_id')
                  ->references('id')
                  ->on('vip_manufacturing_orders')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vip_order_status_logs');
    }
};
