<?php

namespace App\Http\Controllers;

use App\Events\OrderStatusUpdated;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitchenController extends Controller
{
    public function index()
    {
        $orders = Order::whereIn('status', ['active', 'cooking', 'ready'])
            ->with(['table', 'orderItems.product'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('kitchen.index', compact('orders'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,cooking,ready,completed',
        ]);

        $updated = DB::transaction(function () use ($order, $validated) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedOrder->status, ['completed', 'cancelled'], true)) {
                return false;
            }

            $lockedOrder->update(['status' => $validated['status']]);

            DB::afterCommit(function () use ($lockedOrder) {
                broadcast(new OrderStatusUpdated(
                    $lockedOrder->fresh(['table', 'orderItems.product']),
                    'status_updated'
                ));
            });

            return true;
        });

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng đã hoàn tất hoặc đã hủy.',
            ], 422);
        }

        $order->refresh();

        return response()->json([
            'success' => true,
            'status' => $order->status,
        ]);
    }
}
