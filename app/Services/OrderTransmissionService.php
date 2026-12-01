<?php

namespace App\Services;

use App\Models\ManufacturerConnection;
use App\Models\ManufacturingOrder;
use App\Models\VipQuote;
use Illuminate\Support\Facades\DB;

/**
 * Handles transmitting a VIP quote to a manufacturer as a sales order.
 *
 * For the shared-database integration with Elite, this means:
 * 1. Creating an elitevw_sales_orders row from the VIP quote data
 * 2. Creating elitevw_sales_order_items from the VIP quote items
 * 3. Creating a vip_manufacturing_orders tracking record
 */
class OrderTransmissionService
{
    /**
     * Transmit a confirmed VIP quote to the specified manufacturer.
     *
     * @param  VipQuote  $quote
     * @param  ManufacturerConnection  $manufacturer
     * @param  int|null  $userId  The VIP user who initiated transmission
     * @param  string|null  $notes  Optional transmission notes
     * @return ManufacturingOrder
     * @throws \Exception
     */
    public function transmit(VipQuote $quote, ManufacturerConnection $manufacturer, ?int $userId = null, ?string $notes = null): ManufacturingOrder
    {
        if (!$manufacturer->is_active) {
            throw new \Exception("Manufacturer '{$manufacturer->name}' is not active.");
        }

        // Check for existing manufacturing order for this quote
        $existing = ManufacturingOrder::where('quote_id', $quote->id)
            ->whereNotIn('status', ['cancelled'])
            ->first();

        if ($existing) {
            throw new \Exception("Quote {$quote->quote_number} already has an active manufacturing order: {$existing->mo_number}");
        }

        return DB::transaction(function () use ($quote, $manufacturer, $userId, $notes) {
            if ($manufacturer->isSharedDb()) {
                return $this->transmitViaSharedDb($quote, $manufacturer, $userId, $notes);
            }

            throw new \Exception("Integration type '{$manufacturer->integration_type}' not yet supported.");
        });
    }

    /**
     * Shared-database transmission: write directly into Elite's tables.
     */
    protected function transmitViaSharedDb(VipQuote $quote, ManufacturerConnection $manufacturer, ?int $userId, ?string $notes): ManufacturingOrder
    {
        $quote->load('items');

        // Generate Elite order number
        $lastOrder = DB::table('elitevw_sales_orders')
            ->orderByRaw('CAST(SUBSTRING(order_number, 5) AS UNSIGNED) DESC')
            ->value('order_number');
        $nextNum = $lastOrder ? (int) substr($lastOrder, 4) + 1 : 10001;
        $eliteOrderNumber = 'ORD-' . $nextNum;

        // Create the Elite order
        $eliteOrderId = DB::table('elitevw_sales_orders')->insertGetId([
            'order_number'           => $eliteOrderNumber,
            'quote_id'               => null,  // Not linked to an Elite quote
            'customer_id'            => null,   // VIP is the customer from Elite's perspective
            'status'                 => 'entered',
            'notes'                  => "VIP Order from quote {$quote->quote_number}." . ($notes ? "\n{$notes}" : ''),
            'sub_total'              => $quote->subtotal,
            'tax'                    => $quote->tax_total,
            'discount'               => $quote->discount_total,
            'total'                  => $quote->grand_total,
            'net_price'              => $quote->grand_total,
            'due_date'               => $quote->expected_delivery,
            'expected_delivery_date' => $quote->expected_delivery,
            'work_order_number'      => null,
            'parent_id'              => 2,  // Elite's company ID
            'status_history'         => json_encode([
                [
                    'from'      => null,
                    'to'        => 'entered',
                    'user_id'   => null,
                    'notes'     => "Transmitted from VIP Windows - Quote {$quote->quote_number}",
                    'timestamp' => now()->toIso8601String(),
                ],
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create Elite order items from quote items
        foreach ($quote->items as $item) {
            DB::table('elitevw_sales_order_items')->insert([
                'order_id'              => $eliteOrderId,
                'description'           => $item->description,
                'width'                 => $item->width,
                'height'                => $item->height,
                'glass'                 => $item->glass,
                'grid'                  => $item->grid,
                'qty'                   => $item->qty,
                'price'                 => $item->price,
                'total'                 => $item->total,
                'color_config'          => $item->color_config,
                'color_exterior'        => $item->color_exterior,
                'color_interior'        => $item->color_interior,
                'frame_type'            => $item->frame_type,
                'fin_type'              => $item->fin_type,
                'glass_type'            => $item->glass_type,
                'spacer'                => $item->spacer,
                'tempered'              => $item->tempered,
                'specialty_glass'       => $item->specialty_glass,
                'grid_pattern'          => $item->grid_pattern,
                'grid_profile'          => $item->grid_profile,
                'knocked_down'          => $item->knocked_down ? 1 : 0,
                'retrofit_bottom_only'  => $item->retrofit_bottom_only ? 1 : 0,
                'no_logo_lock'          => $item->no_logo_lock ? 1 : 0,
                'double_lock'           => $item->double_lock ? 1 : 0,
                'custom_lock_position'  => $item->custom_lock_position ? 1 : 0,
                'custom_vent_latch'     => $item->custom_vent_latch ? 1 : 0,
                'series_id'             => $item->series_id,
                'series_type'           => $item->series_type,
                'item_comment'          => $item->item_comment,
                'internal_note'         => $item->internal_note,
                'created_at'            => now(),
                'updated_at'            => now(),
            ]);
        }

        // Create the VIP manufacturing order tracking record
        $mo = ManufacturingOrder::create([
            'mo_number'                   => ManufacturingOrder::nextMoNumber(),
            'quote_id'                    => $quote->id,
            'manufacturer_connection_id'  => $manufacturer->id,
            'elite_order_id'              => $eliteOrderId,
            'elite_order_number'          => $eliteOrderNumber,
            'status'                      => ManufacturingOrder::STATUS_TRANSMITTED,
            'elite_status'                => 'entered',
            'transmitted_at'              => now(),
            'transmitted_by'              => $userId,
            'transmission_notes'          => $notes,
            'subtotal'                    => $quote->subtotal,
            'total'                       => $quote->grand_total,
            'item_count'                  => $quote->items->count(),
            'status_history'              => [
                [
                    'from'      => 'pending',
                    'to'        => 'transmitted',
                    'source'    => 'manual',
                    'timestamp' => now()->toIso8601String(),
                ],
            ],
        ]);

        // Log the status change
        $mo->statusLogs()->create([
            'from_status' => 'pending',
            'to_status'   => 'transmitted',
            'source'      => 'manual',
            'notes'       => "Transmitted to {$manufacturer->name} as order {$eliteOrderNumber}",
        ]);

        // Update quote status
        $quote->update(['status' => 'transmitted']);

        return $mo;
    }
}
