<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManufacturerConnection;
use App\Models\ManufacturingOrder;
use Illuminate\Http\Request;

class ManufacturerController extends Controller
{
    /**
     * Manufacturer connections index - shows all manufacturer partners.
     */
    public function index()
    {
        $connections = ManufacturerConnection::all();
        return view('admin.manufacturers.index', compact('connections'));
    }

    /**
     * Toggle a manufacturer connection on/off.
     */
    public function toggle(Request $request, $id)
    {
        $connection = ManufacturerConnection::findOrFail($id);
        $connection->is_active = !$connection->is_active;
        $connection->save();

        return response()->json([
            'success'   => true,
            'is_active' => $connection->is_active,
            'message'   => $connection->name . ' ' . ($connection->is_active ? 'activated' : 'deactivated'),
        ]);
    }

    /**
     * Update manufacturer connection details.
     */
    public function update(Request $request, $id)
    {
        $connection = ManufacturerConnection::findOrFail($id);

        $validated = $request->validate([
            'contact_name'  => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:30',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $connection->update($validated);

        return response()->json([
            'success' => true,
            'message' => $connection->name . ' updated.',
        ]);
    }

    /**
     * Manufacturing orders list - all orders sent to manufacturers.
     */
    public function orders(Request $request)
    {
        $query = ManufacturingOrder::with(['quote', 'manufacturer'])
            ->orderByDesc('created_at');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('mo_number', 'like', "%{$search}%")
                  ->orWhere('elite_order_number', 'like', "%{$search}%")
                  ->orWhereHas('quote', fn($q2) => $q2->where('quote_number', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(20);

        return view('admin.manufacturers.orders', compact('orders'));
    }

    /**
     * Show a single manufacturing order detail.
     */
    public function orderShow($id)
    {
        $order = ManufacturingOrder::with(['quote.items', 'manufacturer', 'statusLogs', 'transmittedBy'])
            ->findOrFail($id);

        return view('admin.manufacturers.order-show', compact('order'));
    }

    /**
     * Manually sync status from Elite for a specific order.
     */
    public function syncStatus($id)
    {
        $order = ManufacturingOrder::findOrFail($id);

        if (!$order->elite_order_id) {
            return response()->json([
                'success' => false,
                'message' => 'No linked Elite order to sync from.',
            ]);
        }

        $changed = $order->syncFromElite();

        return response()->json([
            'success' => true,
            'changed' => $changed,
            'status'  => $order->status,
            'elite_status' => $order->elite_status,
            'message' => $changed
                ? 'Status updated: ' . ManufacturingOrder::STATUSES[$order->status]
                : 'No status change detected.',
        ]);
    }

    /**
     * Bulk sync all active manufacturing orders.
     */
    public function syncAll()
    {
        $orders = ManufacturingOrder::whereNotNull('elite_order_id')
            ->whereNotIn('status', ['delivered', 'installed', 'cancelled'])
            ->get();

        $synced = 0;
        foreach ($orders as $order) {
            if ($order->syncFromElite()) {
                $synced++;
            }
        }

        return response()->json([
            'success' => true,
            'total'   => $orders->count(),
            'synced'  => $synced,
            'message' => "{$synced} of {$orders->count()} orders updated.",
        ]);
    }
}
