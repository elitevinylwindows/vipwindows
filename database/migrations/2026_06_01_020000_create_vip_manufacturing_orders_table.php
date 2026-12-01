<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manufacturing orders - the bridge between VIP quotes and Elite orders.
 *
 * When a VIP quote is confirmed and transmitted, a row is created here
 * linking the vip_quote to the newly-created elitevw_sales_order.
 * Status sync reads from the Elite order and logs changes here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vip_manufacturing_orders', function (Blueprint $table) {
            $table->id();
            $table->string('mo_number', 50)->unique();                   // VIP manufacturing order number
            $table->unsignedBigInteger('quote_id');                       // FK -> vip_quotes.id
            $table->unsignedBigInteger('manufacturer_connection_id');     // FK -> vip_manufacturer_connections.id
            $table->unsignedBigInteger('elite_order_id')->nullable();     // FK -> elitevw_sales_orders.id (set after transmission)
            $table->string('elite_order_number', 50)->nullable();        // cached for display

            // Status tracking
            $table->string('status', 30)->default('pending');
            // pending -> transmitted -> in_production -> completed -> ready -> shipped -> delivered -> installed
            $table->string('elite_status', 30)->nullable();              // mirrors elitevw_sales_orders.status
            $table->json('status_history')->nullable();                  // log of all status changes
            $table->timestamp('transmitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('production_started_at')->nullable();
            $table->timestamp('production_completed_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            // Totals (cached from quote for quick display)
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->integer('item_count')->default(0);

            // Transmission metadata
            $table->unsignedBigInteger('transmitted_by')->nullable();     // vip_users.id who sent it
            $table->text('transmission_notes')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('quote_id')->references('id')->on('vip_quotes')->onDelete('cascade');
            $table->foreign('manufacturer_connection_id')->references('id')->on('vip_manufacturer_connections');
            $table->index('elite_order_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vip_manufacturing_orders');
    }
};
