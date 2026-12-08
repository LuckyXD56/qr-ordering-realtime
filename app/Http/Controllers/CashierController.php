<?php

namespace App\Http\Controllers;

use App\Events\OrderStatusUpdated;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shift;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CashierController extends Controller
{
    public function index()
    {
        $tables = Table::with(['orders' => function ($query) {
            $query->whereIn('status', ['active', 'cooking', 'ready'])
                ->with('orderItems.product');
        }])->get();

        $activeShift = Shift::whereNull('ended_at')
            ->with(['user', 'invoices' => fn ($q) => $q->where('status', 'paid')])
            ->latest('started_at')
            ->first();

        return view('cashier.index', compact('tables', 'activeShift'));
    }

    public function merge(Request $request)
    {
        $validated = $request->validate([
            'source_table_id' => 'required|integer|exists:tables,id',
            'target_table_id' => 'required|integer|exists:tables,id|different:source_table_id',
        ]);

        $result = DB::transaction(function () use ($validated) {
            [$sourceTable, $targetTable] = $this->lockTablePair(
                (int) $validated['source_table_id'],
                (int) $validated['target_table_id']
            );

            if (!$sourceTable || !$targetTable) {
                return ['error' => 'Không tìm thấy bàn cần gộp.'];
            }

            $sourceOrder = $this->lockActiveOrder($sourceTable);
            $targetOrder = $this->lockActiveOrder($targetTable);

            if (!$sourceOrder || !$targetOrder) {
                return ['error' => 'Cả hai bàn đều phải đang có khách.'];
            }

            $sourceOrder->orderItems()->update(['order_id' => $targetOrder->id]);

            $newTotal = $this->calculateOrderItemsTotal($targetOrder);
            $targetOrder->update(['total_amount' => $newTotal]);

            $sourceOrder->update(['status' => 'completed', 'total_amount' => 0]);
            $sourceTable->update(['status' => 'empty']);
            $sourceTable->generateQrToken();

            DB::afterCommit(function () use ($sourceOrder, $targetOrder) {
                broadcast(new OrderStatusUpdated($sourceOrder->fresh(['table', 'orderItems.product']), 'merged'));
                broadcast(new OrderStatusUpdated($targetOrder->fresh(['table', 'orderItems.product']), 'merged'));
            });

            return [
                'success' => "Đã gộp {$sourceTable->name} vào {$targetTable->name} thành công!",
            ];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', $result['success']);
    }

    public function checkout(Request $request, Table $table)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:cash,transfer,card',
        ]);

        $result = DB::transaction(function () use ($table, $validated) {
            $lockedTable = Table::whereKey($table->id)->lockForUpdate()->firstOrFail();
            $activeOrder = $this->lockActiveOrder($lockedTable);

            if (!$activeOrder) {
                return ['error' => 'Không tìm thấy đơn hàng đang hoạt động.'];
            }

            if (Invoice::where('order_id', $activeOrder->id)->exists()) {
                return ['error' => 'Đơn hàng này đã được xuất hóa đơn trước đó.'];
            }

            $total = $this->calculateOrderItemsTotal($activeOrder);
            $shiftId = Shift::whereNull('ended_at')->latest('started_at')->value('id');

            $invoice = Invoice::create([
                'order_id' => $activeOrder->id,
                'cashier_id' => auth()->id(),
                'shift_id' => $shiftId,
                'subtotal' => $total,
                'tax' => 0,
                'total' => $total,
                'status' => 'paid',
                'payment_method' => $validated['payment_method'],
            ]);

            $activeOrder->update([
                'status' => 'completed',
                'total_amount' => $total,
            ]);

            $lockedTable->update(['status' => 'empty']);
            $lockedTable->generateQrToken();

            DB::afterCommit(function () use ($activeOrder) {
                broadcast(new OrderStatusUpdated($activeOrder->fresh(['table', 'orderItems.product']), 'checked_out'));
            });

            return ['invoice' => $invoice];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $invoice = $result['invoice'];

        return redirect()
            ->route('cashier.invoice', $invoice->id)
            ->with('success', 'Đã thanh toán thành công Hóa đơn #' . $invoice->id);
    }

    public function splitTable(Request $request, Table $table)
    {
        $validated = $request->validate([
            'target_table_id' => [
                'required',
                'integer',
                'exists:tables,id',
                Rule::notIn([$table->id]),
            ],
            'items' => 'required|array|min:1',
            'items.*.order_item_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $result = DB::transaction(function () use ($table, $validated) {
            [$sourceTable, $targetTable] = $this->lockTablePair(
                $table->id,
                (int) $validated['target_table_id']
            );

            if (!$sourceTable || !$targetTable) {
                return ['error' => 'Không tìm thấy bàn nguồn hoặc bàn đích.'];
            }

            $sourceOrder = $this->lockActiveOrder($sourceTable);
            if (!$sourceOrder) {
                return ['error' => 'Bàn nguồn không có đơn hàng đang hoạt động.'];
            }

            $plan = $this->validateAndPlanTransfer($sourceOrder, $validated['items']);
            if (isset($plan['error'])) {
                return ['error' => $plan['error']];
            }

            $targetOrder = $this->lockActiveOrder($targetTable);
            if (!$targetOrder) {
                $targetOrder = Order::create([
                    'table_id' => $targetTable->id,
                    'status' => 'active',
                    'total_amount' => 0,
                ]);
                $targetTable->update(['status' => 'occupied']);
            }

            $this->executeItemTransfer($plan['sourceItems'], $plan['quantities'], $targetOrder);

            $targetOrder->update(['total_amount' => $this->calculateOrderItemsTotal($targetOrder)]);
            $this->recalculateOrCloseSourceOrder($sourceOrder, $sourceTable);

            DB::afterCommit(function () use ($sourceOrder, $targetOrder) {
                broadcast(new OrderStatusUpdated($sourceOrder->fresh(['table', 'orderItems.product']), 'split'));
                broadcast(new OrderStatusUpdated($targetOrder->fresh(['table', 'orderItems.product']), 'split'));
            });

            return [
                'success' => "Đã tách món từ {$sourceTable->name} sang {$targetTable->name} thành công!",
            ];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', $result['success']);
    }

    public function splitBill(Request $request, Table $table)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:cash,transfer,card',
            'items' => 'required|array|min:1',
            'items.*.order_item_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $result = DB::transaction(function () use ($table, $validated) {
            $lockedTable = Table::whereKey($table->id)->lockForUpdate()->firstOrFail();
            $activeOrder = $this->lockActiveOrder($lockedTable);

            if (!$activeOrder) {
                return ['error' => 'Không tìm thấy đơn hàng đang hoạt động.'];
            }

            $plan = $this->validateAndPlanTransfer($activeOrder, $validated['items']);
            if (isset($plan['error'])) {
                return ['error' => $plan['error']];
            }

            $splitOrder = Order::create([
                'table_id' => $lockedTable->id,
                'status' => 'completed',
                'total_amount' => 0,
            ]);

            $this->executeItemTransfer($plan['sourceItems'], $plan['quantities'], $splitOrder);

            $splitTotal = $this->calculateOrderItemsTotal($splitOrder);
            $splitOrder->update(['total_amount' => $splitTotal]);

            $shiftId = Shift::whereNull('ended_at')->latest('started_at')->value('id');
            $invoice = Invoice::create([
                'order_id' => $splitOrder->id,
                'cashier_id' => auth()->id(),
                'shift_id' => $shiftId,
                'subtotal' => $splitTotal,
                'tax' => 0,
                'total' => $splitTotal,
                'status' => 'paid',
                'payment_method' => $validated['payment_method'],
            ]);

            $sourceClosed = $this->recalculateOrCloseSourceOrder($activeOrder, $lockedTable);

            DB::afterCommit(function () use ($activeOrder, $sourceClosed) {
                broadcast(new OrderStatusUpdated(
                    $activeOrder->fresh(['table', 'orderItems.product']),
                    $sourceClosed ? 'checked_out' : 'split'
                ));
            });

            return ['invoice' => $invoice];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $invoice = $result['invoice'];

        return redirect()
            ->route('cashier.invoice', $invoice->id)
            ->with('success', 'Đã tách hóa đơn và thanh toán thành công Hóa đơn #' . $invoice->id);
    }

    public function showInvoice(Invoice $invoice)
    {
        $invoice->load(['order.table', 'order.orderItems.product', 'cashier', 'shift']);

        return view('cashier.invoice', compact('invoice'));
    }

    /**
     * Lock two tables in deterministic sorted ID order to prevent deadlocks.
     */
    private function lockTablePair(int $firstId, int $secondId): array
    {
        $orderedIds = $firstId < $secondId ? [$firstId, $secondId] : [$secondId, $firstId];

        $tables = Table::whereIn('id', $orderedIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        return [$tables->get($firstId), $tables->get($secondId)];
    }

    private function lockActiveOrder(Table $table): ?Order
    {
        return $table->orders()
            ->whereIn('status', ['active', 'cooking', 'ready'])
            ->lockForUpdate()
            ->first();
    }

    private function calculateOrderItemsTotal(Order $order): float
    {
        return (float) $order->orderItems()->get()->sum(function (OrderItem $item) {
            return (float) $item->price * (int) $item->quantity;
        });
    }

    /**
     * Lock source order items and validate requested split quantities before mutating state.
     */
    private function validateAndPlanTransfer(Order $sourceOrder, array $requestedItems): array
    {
        $sourceItems = OrderItem::where('order_id', $sourceOrder->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $quantities = [];
        foreach ($requestedItems as $entry) {
            $itemId = (int) $entry['order_item_id'];
            $qty = (int) $entry['quantity'];

            if (!$sourceItems->has($itemId)) {
                return ['error' => 'Món được chọn không thuộc đơn hàng của bàn này.'];
            }

            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $qty;
            if ($quantities[$itemId] > (int) $sourceItems->get($itemId)->quantity) {
                return ['error' => 'Số lượng tách vượt quá số lượng hiện có trong đơn.'];
            }
        }

        return [
            'sourceItems' => $sourceItems,
            'quantities' => $quantities,
        ];
    }

    private function executeItemTransfer($sourceItems, array $quantities, Order $destinationOrder): void
    {
        foreach ($quantities as $itemId => $moveQty) {
            /** @var OrderItem $sourceItem */
            $sourceItem = $sourceItems->get($itemId);
            $currentQty = (int) $sourceItem->quantity;

            if ($moveQty === $currentQty) {
                $sourceItem->update(['order_id' => $destinationOrder->id]);
            } else {
                $sourceItem->update(['quantity' => $currentQty - $moveQty]);

                OrderItem::create([
                    'order_id' => $destinationOrder->id,
                    'product_id' => $sourceItem->product_id,
                    'quantity' => $moveQty,
                    'price' => $sourceItem->price,
                    'status' => $sourceItem->status,
                    'note' => $sourceItem->note,
                    'options_json' => $sourceItem->options_json,
                ]);
            }
        }
    }

    private function recalculateOrCloseSourceOrder(Order $sourceOrder, Table $sourceTable): bool
    {
        $remainingItems = $sourceOrder->orderItems()->get();
        if ($remainingItems->isEmpty()) {
            $sourceOrder->update([
                'status' => 'completed',
                'total_amount' => 0,
            ]);
            $sourceTable->update(['status' => 'empty']);
            $sourceTable->generateQrToken();

            return true;
        }

        $remainingTotal = (float) $remainingItems->sum(function (OrderItem $item) {
            return (float) $item->price * (int) $item->quantity;
        });
        $sourceOrder->update(['total_amount' => $remainingTotal]);

        return false;
    }
}
