<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'options', 'ingredients'])->get();
        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();
        $options = ProductOption::orderBy('type')->orderBy('name')->get();
        $ingredients = Ingredient::orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'options', 'ingredients'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);

        $data = Arr::only($validated, ['category_id', 'name', 'description', 'price']);
        $data['is_available'] = $request->boolean('is_available');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($data, $validated) {
            $product = Product::create($data);
            $this->syncRelations($product, $validated);
        });

        return redirect()->route('products.index')->with('success', 'Đã thêm món mới thành công.');
    }

    public function edit(Product $product)
    {
        $product->load(['options', 'ingredients']);
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();
        $options = ProductOption::orderBy('type')->orderBy('name')->get();
        $ingredients = Ingredient::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories', 'options', 'ingredients'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request);

        $data = Arr::only($validated, ['category_id', 'name', 'description', 'price']);
        $data['is_available'] = $request->boolean('is_available');

        $oldImage = $product->image;
        $hasNewImage = $request->hasFile('image');
        if ($hasNewImage) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $data, $validated) {
            $product->update($data);
            $this->syncRelations($product, $validated);
        });

        if ($hasNewImage && $oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('products.index')->with('success', 'Đã cập nhật món ăn.');
    }

    public function destroy(Product $product)
    {
        if ($product->orderItems()->exists()) {
            return redirect()->route('products.index')->with('error', 'Không thể xóa món này vì đã có khách hàng đặt (có lịch sử đơn hàng). Vui lòng "Sửa" và tắt "Đang mở bán" thay vì xóa!');
        }

        $imagePath = $product->image;
        $deleted = $product->delete();

        if ($deleted && $imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route('products.index')->with('success', 'Đã xóa món ăn.');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:102400'],
            'option_ids' => ['nullable', 'array'],
            'option_ids.*' => ['integer', 'exists:product_options,id'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id'],
            'ingredients.*.quantity_required' => ['required', 'numeric', 'gt:0'],
        ]);
    }

    private function syncRelations(Product $product, array $validated): void
    {
        $product->options()->sync($validated['option_ids'] ?? []);

        $ingredientSync = [];
        foreach ($validated['ingredients'] ?? [] as $row) {
            $ingredientSync[(int) $row['ingredient_id']] = [
                'quantity_required' => $row['quantity_required'],
            ];
        }
        $product->ingredients()->sync($ingredientSync);
    }
}
