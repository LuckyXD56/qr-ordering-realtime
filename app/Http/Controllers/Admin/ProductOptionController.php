<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductOption;
use Illuminate\Http\Request;

class ProductOptionController extends Controller
{
    public function index()
    {
        $options = ProductOption::withCount('products')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('admin.options.index', compact('options'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateOption($request);
        $validated['is_available'] = $request->boolean('is_available');

        ProductOption::create($validated);

        return back()->with('success', 'Đã thêm tùy chọn mới thành công.');
    }

    public function update(Request $request, ProductOption $option)
    {
        $validated = $this->validateOption($request);
        $validated['is_available'] = $request->boolean('is_available');

        $option->update($validated);

        return back()->with('success', 'Đã cập nhật tùy chọn thành công.');
    }

    public function destroy(ProductOption $option)
    {
        $option->delete();

        return back()->with('success', 'Đã xóa tùy chọn.');
    }

    private function validateOption(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:size,topping'],
            'price_adjustment' => ['required', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ]);
    }
}
