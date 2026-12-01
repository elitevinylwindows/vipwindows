<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManufacturerConnection;
use App\Models\VipQuote;
use App\Services\OrderTransmissionService;
use Illuminate\Http\Request;

class QuoteTransmissionController extends Controller
{
    /**
     * Show the transmission form for a confirmed quote.
     */
    public function create($quoteId)
    {
        $quote = VipQuote::with('items')->findOrFail($quoteId);
        $manufacturers = ManufacturerConnection::where('is_active', true)->get();

        return view('admin.manufacturers.transmit', compact('quote', 'manufacturers'));
    }

    /**
     * Transmit a quote to a manufacturer.
     */
    public function store(Request $request, $quoteId)
    {
        $quote = VipQuote::with('items')->findOrFail($quoteId);

        $validated = $request->validate([
            'manufacturer_id' => 'required|exists:vip_manufacturer_connections,id',
            'notes'           => 'nullable|string|max:1000',
        ]);

        $manufacturer = ManufacturerConnection::findOrFail($validated['manufacturer_id']);
        $service = new OrderTransmissionService();

        try {
            $mo = $service->transmit(
                $quote,
                $manufacturer,
                auth('vip')->id(),
                $validated['notes'] ?? null
            );

            return response()->json([
                'success'  => true,
                'message'  => "Order transmitted to {$manufacturer->name} as {$mo->elite_order_number}",
                'mo_number' => $mo->mo_number,
                'redirect' => route('admin.manufacturers.orders.show', $mo->id),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
