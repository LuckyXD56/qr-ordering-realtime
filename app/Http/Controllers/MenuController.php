<?php

namespace App\Http\Controllers;

use App\Events\OrderPlaced;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Table;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index(string $qr_token)
    {
        $table = Table::where('qr_token', $qr_token)->firstOrFail();

        $categories = Category::with([
            'products' => function ($query) {
                $query->where('is_available', true)
                    ->with([
                        'options' => fn ($q) => $q->where('is_available', true)
                            ->orderBy('type')
                            ->orderBy('price_adjustment')
                            ->orderBy('id'),
                        'ingredients',
                    ]);
            },
        ])->orderBy('sort_order')->get();

        return view('menu.index', compact('table', 'categories', 'qr_token'));
    }

    public function checkout(Request $request, string $qr_token)
    {
        $validated = $request->validate([
            'cart' => ['required', 'array', 'min:1', 'max:50'],
            'cart.*.id' => ['required', 'integer', 'exists:products,id'],
            'cart.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'cart.*.option_ids' => ['nullable', 'array'],
            'cart.*.option_ids.*' => ['integer', 'exists:product_options,id'],
            'cart.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $cartItems = $validated['cart'];

        try {
            $order = DB::transaction(function () use ($cartItems, $qr_token) {
                $table = Table::where('qr_token', $qr_token)->lockForUpdate()->firstOrFail();

                $productIds = collect($cartItems)->pluck('id')->unique()->values();
                $products = Product::with([
                    'options' => fn ($q) => $q->where('is_available', true),
                    'ingredients',
                ])
                    ->whereIn('id', $productIds)
                    ->where('is_available', true)
                    ->get()
                    ->keyBy('id');

                foreach ($cartItems as $item) {
                    if (!$products->has($item['id'])) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Một hoặc nhiều món đã ngừng phục vụ hoặc không tồn tại.',
                        ], 422));
                    }
                }

                // Aggregate required ingredient quantities across the whole cart
                $requiredByIngredient = [];
                $ingredientProductMap = [];

                foreach ($cartItems as $item) {
                    $product = $products->get($item['id']);
                    $qty = (int) $item['quantity'];

                    foreach ($product->ingredients as $ingredient) {
                        $needed = (float) $ingredient->pivot->quantity_required * $qty;
                        if ($needed <= 0) {
                            continue;
                        }

                        $requiredByIngredient[$ingredient->id] = ($requiredByIngredient[$ingredient->id] ?? 0.0) + $needed;
                        if (!isset($ingredientProductMap[$ingredient->id])) {
                            $ingredientProductMap[$ingredient->id] = $product;
                        }
                    }
                }

                if (!empty($requiredByIngredient)) {
                    $ingredientIds = array_keys($requiredByIngredient);
                    sort($ingredientIds);

                    $lockedIngredients = Ingredient::whereIn('id', $ingredientIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($ingredientIds as $ingredientId) {
                        $ingredient = $lockedIngredients->get($ingredientId);
                        $needed = $requiredByIngredient[$ingredientId];
                        $productForError = $ingredientProductMap[$ingredientId];

                        if (!$ingredient || (float) $ingredient->current_stock < $needed) {
                            $ingredientName = $ingredient ? $ingredient->name : 'Không xác định';
                            throw new HttpResponseException(response()->json([
                                'success' => false,
                                'message' => "Món {$productForError->name} đã hết nguyên liệu ({$ingredientName}).",
                            ], 422));
                        }
                    }

                    foreach ($ingredientIds as $ingredientId) {
                        $lockedIngredients->get($ingredientId)->decrement('current_stock', $requiredByIngredient[$ingredientId]);
                    }
                }

                $order = $table->orders()
                    ->whereIn('status', ['active', 'cooking', 'ready'])
                    ->lockForUpdate()
                    ->first();

                if (!$order) {
                    $order = Order::create([
                        'table_id' => $table->id,
                        'status' => 'active',
                        'total_amount' => 0,
                    ]);
                } elseif ($order->status === 'ready') {
                    // Reset back to active so Kitchen sees newly added items in "Mới nhận"
                    $order->update(['status' => 'active']);
                }

                $table->update(['status' => 'occupied']);

                foreach ($cartItems as $item) {
                    $product = $products->get($item['id']);
                    $submittedOptionIds = collect($item['option_ids'] ?? [])
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->all();

                    $validOptions = $product->options
                        ->whereIn('id', $submittedOptionIds)
                        ->values();

                    if ($validOptions->where('type', 'size')->count() > 1) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Mỗi món chỉ được chọn tối đa 1 kích cỡ (Size).',
                        ], 422));
                    }

                    $unitPrice = max(
                        0.0,
                        (float) $product->price + (float) $validOptions->sum('price_adjustment')
                    );

                    $optionsJson = $validOptions->map(fn ($opt) => [
                        'id' => $opt->id,
                        'name' => $opt->name,
                        'type' => $opt->type,
                        'price_adjustment' => (float) $opt->price_adjustment,
                    ])->values()->all();

                    $noteParts = $validOptions->pluck('name')->all();
                    $rawNote = trim((string) ($item['note'] ?? ''));
                    if ($rawNote !== '') {
                        $noteParts[] = 'Ghi chú: ' . $rawNote;
                    }

                    $order->orderItems()->create([
                        'product_id' => $product->id,
                        'quantity' => (int) $item['quantity'],
                        'price' => $unitPrice,
                        'status' => 'pending',
                        'note' => !empty($noteParts) ? implode(' | ', $noteParts) : null,
                        'options_json' => !empty($optionsJson) ? $optionsJson : null,
                    ]);
                }

                foreach ($requiredByIngredient as $ingredientId => $needed) {
                    StockTransaction::create([
                        'ingredient_id' => $ingredientId,
                        'user_id' => auth()->id(),
                        'change_amount' => -$needed,
                        'type' => 'deduct',
                        'reference_order_id' => $order->id,
                        'note' => "Trừ kho tự động cho đơn #{$order->id}",
                    ]);
                }

                $totalAmount = $order->orderItems()
                    ->get()
                    ->sum(fn ($orderItem) => (float) $orderItem->price * (int) $orderItem->quantity);

                $order->update(['total_amount' => $totalAmount]);

                DB::afterCommit(function () use ($order) {
                    broadcast(new OrderPlaced($order->fresh(['table', 'orderItems.product'])));
                });

                return $order;
            });
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        }

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'total_amount' => (float) $order->total_amount,
        ]);
    }
}
