<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VipQuote;
use App\Models\VipQuoteItem;
use App\Models\ManufacturingOrder;
use App\Models\ManufacturerConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesManagementController extends Controller
{
    /**
     * Sales Hub - three-panel management view.
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'quotes');

        // KPI stats
        $stats = [
            'total_quotes'   => VipQuote::count(),
            'active_quotes'  => VipQuote::whereIn('status', ['draft', 'sent', 'pending'])->count(),
            'total_orders'   => ManufacturingOrder::count(),
            'in_production'  => ManufacturingOrder::where('status', 'in_production')->count(),
            'quote_value'    => VipQuote::sum('grand_total'),
            'month_quotes'   => VipQuote::whereMonth('created_at', now()->month)
                                        ->whereYear('created_at', now()->year)
                                        ->count(),
        ];

        // Quotes list
        $quotesQuery = VipQuote::with(['items', 'installer', 'manufacturingOrder'])
            ->latest();

        if ($search = $request->get('search')) {
            $quotesQuery->where(function ($q) use ($search) {
                $q->where('quote_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $quotesQuery->where('status', $status);
        }

        $quotes = $quotesQuery->paginate(25);

        // Manufacturing orders list
        $ordersQuery = ManufacturingOrder::with(['quote', 'manufacturer'])
            ->latest();

        if ($orderSearch = $request->get('order_search')) {
            $ordersQuery->where(function ($q) use ($orderSearch) {
                $q->where('mo_number', 'like', "%{$orderSearch}%")
                  ->orWhereHas('quote', function ($qq) use ($orderSearch) {
                      $qq->where('customer_name', 'like', "%{$orderSearch}%");
                  });
            });
        }

        if ($orderStatus = $request->get('order_status')) {
            $ordersQuery->where('status', $orderStatus);
        }

        $orders = $ordersQuery->paginate(25);

        // Pipeline counts for sidebar
        $pipeline = [
            'all_quotes'   => VipQuote::count(),
            'draft'        => VipQuote::where('status', 'draft')->count(),
            'sent'         => VipQuote::where('status', 'sent')->count(),
            'accepted'     => VipQuote::where('status', 'accepted')->count(),
            'declined'     => VipQuote::where('status', 'declined')->count(),
            'all_orders'   => ManufacturingOrder::count(),
            'pending'      => ManufacturingOrder::where('status', 'pending')->count(),
            'transmitted'  => ManufacturingOrder::where('status', 'transmitted')->count(),
            'in_production'=> ManufacturingOrder::where('status', 'in_production')->count(),
            'completed'    => ManufacturingOrder::where('status', 'completed')->count(),
            'shipped'      => ManufacturingOrder::where('status', 'shipped')->count(),
            'delivered'    => ManufacturingOrder::where('status', 'delivered')->count(),
        ];

        // Manufacturer connection status
        $eliteConnection = ManufacturerConnection::elite();

        return view('admin.sales.management', compact(
            'tab', 'stats', 'quotes', 'orders', 'pipeline', 'eliteConnection'
        ));
    }

    /**
     * AJAX: Get quote detail for right panel.
     */
    public function quoteDetail($id)
    {
        $quote = VipQuote::with(['items', 'installer', 'manufacturingOrder.manufacturer'])
            ->findOrFail($id);

        return response()->json([
            'id'              => $quote->id,
            'quote_number'    => $quote->quote_number,
            'customer_name'   => $quote->customer_name,
            'customer_number' => $quote->customer_number,
            'reference'       => $quote->reference,
            'status'          => $quote->status,
            'entry_date'      => optional($quote->entry_date)->format('m/d/Y'),
            'expected_delivery' => optional($quote->expected_delivery)->format('m/d/Y'),
            'valid_until'     => optional($quote->valid_until)->format('m/d/Y'),
            'entered_by'      => $quote->entered_by,
            'installer'       => $quote->installer ? $quote->installer->name : null,
            'order_type'      => $quote->order_type,
            'subtotal'        => number_format($quote->subtotal ?? 0, 2),
            'discount_total'  => number_format($quote->discount_total ?? 0, 2),
            'tax_total'       => number_format($quote->tax_total ?? 0, 2),
            'grand_total'     => number_format($quote->grand_total ?? 0, 2),
            'notes'           => $quote->notes,
            'items'           => $quote->items->map(function ($item) {
                return [
                    'id'          => $item->id,
                    'description' => $item->description,
                    'series_type' => $item->series_type,
                    'width'       => $item->width,
                    'height'      => $item->height,
                    'qty'         => $item->qty,
                    'price'       => number_format($item->price ?? 0, 2),
                    'total'       => number_format($item->total ?? 0, 2),
                    'glass'       => $item->glass,
                    'grid'        => $item->grid,
                    'color_ext'   => $item->color_ext ?? $item->exterior_color,
                    'color_int'   => $item->color_int ?? $item->interior_color,
                ];
            }),
            'manufacturing_order' => $quote->manufacturingOrder ? [
                'id'        => $quote->manufacturingOrder->id,
                'mo_number' => $quote->manufacturingOrder->mo_number,
                'status'    => $quote->manufacturingOrder->status,
                'badge'     => $quote->manufacturingOrder->status_badge,
            ] : null,
            'edit_url'    => route('admin.quotes.edit', $quote->id),
            'show_url'    => route('admin.quotes.show', $quote->id),
            'transmit_url'=> route('admin.quotes.transmit', $quote->id),
        ]);
    }

    /**
     * AJAX: Get manufacturing order detail for right panel.
     */
    public function orderDetail($id)
    {
        $order = ManufacturingOrder::with(['quote.items', 'manufacturer', 'statusLogs'])
            ->findOrFail($id);

        return response()->json([
            'id'                => $order->id,
            'mo_number'         => $order->mo_number,
            'status'            => $order->status,
            'badge'             => $order->status_badge,
            'elite_order_id'    => $order->elite_order_id,
            'elite_status'      => $order->elite_status,
            'manufacturer'      => $order->manufacturer ? $order->manufacturer->name : 'N/A',
            'transmitted_at'    => optional($order->transmitted_at)->format('m/d/Y g:i A'),
            'production_started_at' => optional($order->production_started_at)->format('m/d/Y'),
            'production_completed_at' => optional($order->production_completed_at)->format('m/d/Y'),
            'shipped_at'        => optional($order->shipped_at)->format('m/d/Y'),
            'delivered_at'      => optional($order->delivered_at)->format('m/d/Y'),
            'quote' => $order->quote ? [
                'id'            => $order->quote->id,
                'quote_number'  => $order->quote->quote_number,
                'customer_name' => $order->quote->customer_name,
                'grand_total'   => number_format($order->quote->grand_total ?? 0, 2),
                'items_count'   => $order->quote->items->count(),
            ] : null,
            'status_logs' => $order->statusLogs->map(function ($log) {
                return [
                    'from'    => $log->from_status,
                    'to'      => $log->to_status,
                    'source'  => $log->source,
                    'notes'   => $log->notes,
                    'date'    => $log->created_at->format('m/d/Y g:i A'),
                ];
            }),
            'sync_url' => route('admin.manufacturers.orders.sync', $order->id),
            'show_url' => route('admin.manufacturers.orders.show', $order->id),
        ]);
    }
}
