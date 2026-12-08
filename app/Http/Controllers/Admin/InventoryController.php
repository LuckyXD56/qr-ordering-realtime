<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $ingredients = Ingredient::withCount('productIngredients')
            ->orderBy('name')
            ->get();

        $lowStockCount = $ingredients->filter->isLowStock()->count();

        $recentTransactions = StockTransaction::with(['ingredient', 'user'])
            ->latest('id')
            ->take(25)
            ->get();

        return view('admin.inventory.index', compact('ingredients', 'lowStockCount', 'recentTransactions'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateIngredient($request);

        Ingredient::create($validated);

        return back()->with('success', 'Đã thêm nguyên liệu mới thành công.');
    }

    public function update(Request $request, Ingredient $ingredient)
    {
        $validated = $this->validateIngredient($request);

        $ingredient->update($validated);

        return back()->with('success', 'Đã cập nhật nguyên liệu thành công.');
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->productIngredients()->exists() || $ingredient->stockTransactions()->exists()) {
            return back()->with('error', 'Không thể xóa nguyên liệu đang được dùng trong công thức hoặc đã có lịch sử kho.');
        }

        $ingredient->delete();

        return back()->with('success', 'Đã xóa nguyên liệu.');
    }

    public function adjust(Request $request, Ingredient $ingredient)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:import,adjust'],
            'amount' => ['required', 'numeric', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = (float) $validated['amount'];
        if (abs($amount) < 0.01) {
            return back()->with('error', 'Số lượng điều chỉnh phải khác 0.');
        }
        if ($validated['type'] === 'import' && $amount <= 0) {
            return back()->with('error', 'Số lượng nhập kho phải lớn hơn 0.');
        }

        $error = null;

        DB::transaction(function () use ($ingredient, $validated, $amount, &$error) {
            $locked = Ingredient::whereKey($ingredient->id)->lockForUpdate()->firstOrFail();
            $newStock = (float) $locked->current_stock + $amount;

            if ($newStock < 0) {
                $error = 'Tồn kho sau điều chỉnh không thể nhỏ hơn 0.';
                return;
            }

            $locked->update(['current_stock' => $newStock]);

            StockTransaction::create([
                'ingredient_id' => $locked->id,
                'user_id' => auth()->id(),
                'change_amount' => $amount,
                'type' => $validated['type'],
                'note' => $validated['note'] ?? null,
            ]);
        });

        if ($error !== null) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Đã cập nhật tồn kho và ghi nhận lịch sử kho.');
    }

    private function validateIngredient(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'current_stock' => ['required', 'numeric', 'min:0'],
            'min_stock_alert' => ['required', 'numeric', 'min:0'],
        ]);
    }
}
