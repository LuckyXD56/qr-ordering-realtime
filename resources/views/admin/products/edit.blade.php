<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sửa Món - Hệ thống Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <header class="bg-white shadow-sm border-b border-slate-200 px-8 py-4 flex flex-wrap justify-between items-center gap-4 sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <div class="bg-orange-500 p-2 rounded-lg"><svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg></div>
            <h1 class="text-2xl font-extrabold tracking-tight">HỆ THỐNG ADMIN</h1>
        </div>
        <nav class="flex flex-wrap items-center gap-5">
            <a href="{{ route('reports.index') }}" class="text-sm font-semibold {{ request()->routeIs('reports.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Báo Cáo</a>
            <a href="{{ route('tables.index') }}" class="text-sm font-semibold {{ request()->routeIs('tables.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Quản lý Bàn</a>
            <a href="{{ route('categories.index') }}" class="text-sm font-semibold {{ request()->routeIs('categories.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Danh Mục</a>
            <a href="{{ route('products.index') }}" class="text-sm font-semibold {{ request()->routeIs('products.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Thực Đơn</a>
            <a href="{{ route('options.index') }}" class="text-sm font-semibold {{ request()->routeIs('options.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Tùy Chọn</a>
            <a href="{{ route('inventory.index') }}" class="text-sm font-semibold {{ request()->routeIs('inventory.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Kho Hàng</a>
            <a href="{{ route('shifts.index') }}" class="text-sm font-semibold {{ request()->routeIs('shifts.*') ? 'text-orange-500' : 'text-slate-500 hover:text-orange-500' }} transition-colors">Ca Làm Việc</a>
            <div class="h-6 w-px bg-slate-300"></div>
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center font-bold text-slate-600">{{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 1)) : 'A' }}</div>
                    <span class="text-sm font-bold">{{ auth()->check() ? auth()->user()->name : 'Admin' }}</span>
                </div>
                <form action="{{ route('logout') }}" method="POST">@csrf <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-bold transition-colors bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>Thoát</button></form>
            </div>
        </nav>
    </header>

    @php
        $defaultIngredients = $product->ingredients->map(fn ($ing) => [
            'ingredient_id' => (string) $ing->id,
            'quantity_required' => (string) $ing->pivot->quantity_required,
        ])->values()->all();

        $initialIngredients = collect(old('ingredients', $defaultIngredients))
            ->map(fn ($row) => [
                'ingredient_id' => (string) ($row['ingredient_id'] ?? ''),
                'quantity_required' => (string) ($row['quantity_required'] ?? ''),
            ])
            ->values()
            ->all();

        $selectedOptionIds = collect(old('option_ids', $product->options->pluck('id')->all()))
            ->map(fn ($id) => (int) $id)
            ->all();

        $sizeOptions = $options->where('type', 'size');
        $toppingOptions = $options->where('type', 'topping');
    @endphp

    <main class="p-8 max-w-7xl mx-auto w-full">
        <div class="max-w-3xl mx-auto">
            <div class="flex items-center gap-4 mb-8">
                <a href="{{ route('products.index') }}" class="text-slate-400 hover:text-slate-700 bg-slate-200 p-2 rounded-full"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg></a>
                <h2 class="text-3xl font-black text-slate-800">Sửa món: {{ $product->name }}</h2>
            </div>

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl shadow-sm mb-6">
                    <ul class="list-disc list-inside font-bold">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-8">
                <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Tên món ăn <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $product->name) }}" required class="w-full border-2 border-slate-200 px-4 py-3 rounded-xl focus:outline-none focus:border-orange-500 font-medium text-slate-800">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Giá tiền (VNĐ) <span class="text-red-500">*</span></label>
                            <input type="number" name="price" value="{{ old('price', $product->price) }}" required min="0" class="w-full border-2 border-slate-200 px-4 py-3 rounded-xl focus:outline-none focus:border-orange-500 font-bold text-orange-600">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Danh mục <span class="text-red-500">*</span></label>
                        <select name="category_id" required class="w-full border-2 border-slate-200 px-4 py-3 rounded-xl focus:outline-none focus:border-orange-500 font-medium text-slate-800 bg-white">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Hình ảnh sản phẩm</label>
                        @if($product->image)
                            <div class="mb-3">
                                <img src="{{ asset('storage/' . $product->image) }}" class="w-24 h-24 object-cover rounded-xl shadow-sm border border-slate-200">
                            </div>
                        @endif
                        <input type="file" name="image" accept="image/*" class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl font-medium text-slate-800 bg-slate-50 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Mô tả (Tùy chọn)</label>
                        <textarea name="description" rows="3" class="w-full border-2 border-slate-200 px-4 py-3 rounded-xl focus:outline-none focus:border-orange-500 font-medium text-slate-800">{{ old('description', $product->description) }}</textarea>
                    </div>

                    <div class="flex items-center gap-3">
                        <input type="checkbox" name="is_available" id="is_available" value="1" {{ old('is_available', $product->is_available) ? 'checked' : '' }} class="w-5 h-5 text-orange-500 rounded border-slate-300 focus:ring-orange-500">
                        <label for="is_available" class="font-bold text-slate-700 cursor-pointer">Sản phẩm đang mở bán (Còn hàng)</label>
                    </div>

                    <hr class="border-slate-100">

                    <!-- Topping / Size Options -->
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-800">Tùy chọn Size &amp; Topping</h3>
                                <p class="text-xs text-slate-500">Chọn các tùy chọn được phép áp dụng cho món này.</p>
                            </div>
                            <a href="{{ route('options.index') }}" class="text-xs font-bold text-orange-500 hover:text-orange-600">Quản lý tùy chọn &rarr;</a>
                        </div>

                        @if($options->isEmpty())
                            <p class="text-sm text-slate-400 italic bg-slate-50 p-4 rounded-xl border border-slate-100">Chưa có tùy chọn nào. Bạn có thể tạo ở mục Tùy Chọn.</p>
                        @else
                            <div class="space-y-4">
                                @if($sizeOptions->isNotEmpty())
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Kích cỡ (Size)</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($sizeOptions as $opt)
                                                <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 hover:border-orange-300 cursor-pointer bg-slate-50/50">
                                                    <div class="flex items-center gap-2.5">
                                                        <input type="checkbox" name="option_ids[]" value="{{ $opt->id }}" {{ in_array($opt->id, $selectedOptionIds, true) ? 'checked' : '' }} class="w-4 h-4 text-orange-500 rounded border-slate-300">
                                                        <span class="font-semibold text-sm text-slate-700">{{ $opt->name }}</span>
                                                    </div>
                                                    <span class="text-xs font-bold text-orange-600">+{{ number_format($opt->price_adjustment, 0, ',', '.') }}đ</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($toppingOptions->isNotEmpty())
                                    <div>
                                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Topping thêm</p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($toppingOptions as $opt)
                                                <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 hover:border-orange-300 cursor-pointer bg-slate-50/50">
                                                    <div class="flex items-center gap-2.5">
                                                        <input type="checkbox" name="option_ids[]" value="{{ $opt->id }}" {{ in_array($opt->id, $selectedOptionIds, true) ? 'checked' : '' }} class="w-4 h-4 text-orange-500 rounded border-slate-300">
                                                        <span class="font-semibold text-sm text-slate-700">{{ $opt->name }}</span>
                                                    </div>
                                                    <span class="text-xs font-bold text-orange-600">+{{ number_format($opt->price_adjustment, 0, ',', '.') }}đ</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <hr class="border-slate-100">

                    <!-- Recipe BOM Ingredients -->
                    <div x-data="recipeBom()">
                        <div class="flex justify-between items-center mb-3">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-800">Định lượng nguyên liệu (Công thức BOM)</h3>
                                <p class="text-xs text-slate-500">Số lượng nguyên liệu sẽ tự động trừ khi khách đặt 1 phần món này.</p>
                            </div>
                            <button type="button" @click="addRow()" class="px-3 py-1.5 bg-orange-50 text-orange-600 hover:bg-orange-100 rounded-lg text-xs font-bold transition-colors">+ Thêm nguyên liệu</button>
                        </div>

                        <template x-if="rows.length === 0">
                            <p class="text-sm text-slate-400 italic bg-slate-50 p-4 rounded-xl border border-slate-100">Chưa gắn định lượng nguyên liệu nào (không trừ kho tự động).</p>
                        </template>

                        <div class="space-y-3">
                            <template x-for="(row, idx) in rows" :key="idx">
                                <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center bg-slate-50 p-3 rounded-xl border border-slate-200">
                                    <div class="flex-1">
                                        <select :name="'ingredients[' + idx + '][ingredient_id]'" x-model="row.ingredient_id" required class="w-full border border-slate-200 px-3 py-2 rounded-lg bg-white text-sm font-medium focus:outline-none focus:border-orange-500">
                                            <option value="">-- Chọn nguyên liệu --</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="w-full sm:w-40">
                                        <input type="number" step="0.01" min="0.01" :name="'ingredients[' + idx + '][quantity_required]'" x-model="row.quantity_required" required placeholder="Định lượng" class="w-full border border-slate-200 px-3 py-2 rounded-lg bg-white text-sm font-bold text-slate-800 focus:outline-none focus:border-orange-500">
                                    </div>
                                    <button type="button" @click="removeRow(idx)" class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 px-3 py-2 rounded-lg text-xs font-bold transition-colors">Xóa</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <hr class="border-slate-100">

                    <button type="submit" class="w-full bg-slate-900 text-white font-bold py-4 rounded-xl shadow-xl hover:bg-slate-800 active:scale-[0.98] transition-all">Lưu Thay Đổi</button>
                </form>
            </div>
        </div>
    </main>

    <script>
        function recipeBom() {
            return {
                rows: @json($initialIngredients),
                addRow() {
                    this.rows.push({ ingredient_id: '', quantity_required: '' });
                },
                removeRow(idx) {
                    this.rows.splice(idx, 1);
                }
            };
        }
    </script>
</body>
</html>
