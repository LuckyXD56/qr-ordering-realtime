<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Kho Nguyên liệu - Hệ thống Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800" x-data="inventoryPage()">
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

    <main class="p-8 max-w-7xl mx-auto w-full space-y-8">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="text-3xl font-black text-slate-800">Quản lý Kho Nguyên Liệu</h2>
                <p class="text-sm text-slate-500 mt-1">
                    Tổng: <span class="font-bold text-slate-700">{{ $ingredients->count() }}</span> nguyên liệu &bull;
                    @if($lowStockCount > 0)
                        <span class="font-bold text-red-600">{{ $lowStockCount }} nguyên liệu sắp hết hàng</span>
                    @else
                        <span class="font-bold text-emerald-600">Tất cả nguyên liệu đang đủ tồn kho</span>
                    @endif
                </p>
            </div>
            <button @click="addModalOpen = true" class="bg-slate-900 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-slate-800 transition-colors shadow-lg flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Thêm Nguyên Liệu
            </button>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold border border-emerald-200">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 text-red-700 p-4 rounded-xl font-bold border border-red-200">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl shadow-sm">
                <ul class="list-disc list-inside font-bold">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ingredients Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="p-4 font-bold text-slate-600">Nguyên liệu</th>
                        <th class="p-4 font-bold text-slate-600">Đơn vị</th>
                        <th class="p-4 font-bold text-slate-600 text-right">Tồn kho hiện tại</th>
                        <th class="p-4 font-bold text-slate-600 text-right">Ngưỡng cảnh báo</th>
                        <th class="p-4 font-bold text-slate-600 text-center">Trạng thái</th>
                        <th class="p-4 font-bold text-slate-600 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ingredients as $ingredient)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="p-4">
                                <p class="font-bold text-slate-800">{{ $ingredient->name }}</p>
                                <p class="text-xs text-slate-400">Dùng trong {{ $ingredient->product_ingredients_count }} món</p>
                            </td>
                            <td class="p-4 font-semibold text-slate-600">{{ $ingredient->unit }}</td>
                            <td class="p-4 font-black text-right {{ $ingredient->isLowStock() ? 'text-red-600' : 'text-slate-800' }}">
                                {{ rtrim(rtrim(number_format($ingredient->current_stock, 2, '.', ','), '0'), '.') }}
                            </td>
                            <td class="p-4 font-semibold text-slate-500 text-right">
                                {{ rtrim(rtrim(number_format($ingredient->min_stock_alert, 2, '.', ','), '0'), '.') }}
                            </td>
                            <td class="p-4 text-center">
                                @if($ingredient->isLowStock())
                                    <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-bold">Sắp hết hàng</span>
                                @else
                                    <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold">Đủ dùng</span>
                                @endif
                            </td>
                            <td class="p-4 text-right space-x-1.5 whitespace-nowrap">
                                <button
                                    type="button"
                                    data-action="{{ route('inventory.adjust', $ingredient) }}"
                                    data-name="{{ $ingredient->name }}"
                                    data-unit="{{ $ingredient->unit }}"
                                    data-stock="{{ (float) $ingredient->current_stock }}"
                                    @click="openAdjust($el.dataset.action, $el.dataset.name, $el.dataset.unit, $el.dataset.stock)"
                                    class="inline-block bg-orange-50 hover:bg-orange-100 text-orange-600 font-bold text-xs px-3 py-2 rounded-lg transition-colors">
                                    Nhập / Điều chỉnh
                                </button>
                                <button
                                    type="button"
                                    data-action="{{ route('inventory.update', $ingredient) }}"
                                    data-name="{{ $ingredient->name }}"
                                    data-unit="{{ $ingredient->unit }}"
                                    data-stock="{{ (float) $ingredient->current_stock }}"
                                    data-min="{{ (float) $ingredient->min_stock_alert }}"
                                    @click="openEdit($el.dataset.action, $el.dataset.name, $el.dataset.unit, $el.dataset.stock, $el.dataset.min)"
                                    class="inline-block text-slate-500 hover:text-slate-800 bg-slate-100 p-2 rounded-lg transition-colors align-middle">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                <form action="{{ route('inventory.destroy', $ingredient) }}" method="POST" class="inline-block align-middle" onsubmit="return confirm('Xóa nguyên liệu này?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 bg-red-50 p-2 rounded-lg transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-slate-400 font-medium">Chưa có nguyên liệu nào trong kho.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Recent StockTransaction History -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70">
                <h3 class="text-lg font-extrabold text-slate-800">Lịch sử biến động kho gần đây</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-3">Thời gian</th>
                            <th class="px-6 py-3">Nguyên liệu</th>
                            <th class="px-6 py-3">Loại</th>
                            <th class="px-6 py-3 text-right">Thay đổi</th>
                            <th class="px-6 py-3">Người thực hiện</th>
                            <th class="px-6 py-3">Ghi chú</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentTransactions as $tx)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3 text-slate-500 whitespace-nowrap">{{ $tx->created_at?->format('H:i d/m/Y') }}</td>
                                <td class="px-6 py-3 font-bold text-slate-800">{{ $tx->ingredient->name ?? 'N/A' }}</td>
                                <td class="px-6 py-3">
                                    @php
                                        $badgeMap = [
                                            'import' => ['Nhập kho', 'bg-emerald-100 text-emerald-700'],
                                            'adjust' => ['Điều chỉnh', 'bg-blue-100 text-blue-700'],
                                            'deduct' => ['Trừ bán hàng', 'bg-amber-100 text-amber-700'],
                                            'restore' => ['Hoàn kho', 'bg-purple-100 text-purple-700'],
                                        ];
                                        [$label, $cls] = $badgeMap[$tx->type] ?? [$tx->type, 'bg-slate-100 text-slate-600'];
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $cls }}">{{ $label }}</span>
                                </td>
                                <td class="px-6 py-3 text-right font-black {{ (float) $tx->change_amount >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ (float) $tx->change_amount >= 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($tx->change_amount, 2, '.', ','), '0'), '.') }} {{ $tx->ingredient->unit ?? '' }}
                                </td>
                                <td class="px-6 py-3 text-slate-600 font-medium">{{ $tx->user->name ?? 'Hệ thống' }}</td>
                                <td class="px-6 py-3 text-slate-500">
                                    {{ $tx->note ?? '' }}
                                    @if($tx->reference_order_id)
                                        <span class="text-xs font-semibold text-slate-400">(Đơn #{{ $tx->reference_order_id }})</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-400">Chưa có lịch sử giao dịch kho.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Add Ingredient Modal -->
        <div x-show="addModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div @click.away="addModalOpen = false" class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 class="text-xl font-bold mb-4">Thêm Nguyên Liệu</h3>
                <form action="{{ route('inventory.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Tên nguyên liệu</label>
                        <input type="text" name="name" required placeholder="VD: Cà phê hạt, Sữa tươi..." class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Đơn vị tính</label>
                        <input type="text" name="unit" required placeholder="VD: gram, ml, kg, hộp..." class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Tồn kho ban đầu</label>
                            <input type="number" step="0.01" min="0" name="current_stock" value="0" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Ngưỡng cảnh báo</label>
                            <input type="number" step="0.01" min="0" name="min_stock_alert" value="0" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold">
                        </div>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-xl">Hủy</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 text-white font-bold rounded-xl hover:bg-orange-600 shadow-lg">Lưu</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Ingredient Modal -->
        <div x-show="editModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div @click.away="editModalOpen = false" class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 class="text-xl font-bold mb-4">Sửa Nguyên Liệu</h3>
                <form :action="editAction" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Tên nguyên liệu</label>
                        <input type="text" name="name" x-model="editName" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Đơn vị tính</label>
                        <input type="text" name="unit" x-model="editUnit" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Tồn kho hiện tại</label>
                            <input type="number" step="0.01" min="0" name="current_stock" x-model="editStock" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Ngưỡng cảnh báo</label>
                            <input type="number" step="0.01" min="0" name="min_stock_alert" x-model="editMin" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold">
                        </div>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-xl">Hủy</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 text-white font-bold rounded-xl hover:bg-orange-600 shadow-lg">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Adjust Stock Modal -->
        <div x-show="adjustModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div @click.away="adjustModalOpen = false" class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 class="text-xl font-bold mb-1">Nhập / Điều chỉnh kho</h3>
                <p class="text-sm text-slate-500 mb-4"><span class="font-bold text-slate-700" x-text="adjustName"></span> &mdash; Hiện có: <span class="font-bold text-orange-600" x-text="adjustCurrentStock + ' ' + adjustUnit"></span></p>
                <form :action="adjustAction" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Loại giao dịch</label>
                        <select name="type" x-model="adjustType" required class="w-full border-2 border-slate-200 px-3 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 bg-white font-medium">
                            <option value="import">Nhập kho (+ số lượng)</option>
                            <option value="adjust">Điều chỉnh kiểm kê (+/- số lượng)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Số lượng thay đổi (<span x-text="adjustUnit"></span>)</label>
                        <input type="number" step="0.01" name="amount" required placeholder="VD: 1000 hoặc -50" class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold">
                        <p class="text-xs text-slate-400 mt-1">Nhập số dương để tăng, hoặc số âm (khi chọn Điều chỉnh) để giảm.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Ghi chú (Tùy chọn)</label>
                        <textarea name="note" rows="2" placeholder="Lý do nhập / điều chỉnh..." class="w-full border-2 border-slate-200 px-4 py-2 rounded-xl focus:outline-none focus:border-orange-500 font-medium"></textarea>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" @click="adjustModalOpen = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-xl">Hủy</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 text-white font-bold rounded-xl hover:bg-orange-600 shadow-lg">Xác nhận</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function inventoryPage() {
            return {
                addModalOpen: false,
                editModalOpen: false,
                editAction: '',
                editName: '',
                editUnit: '',
                editStock: 0,
                editMin: 0,
                adjustModalOpen: false,
                adjustAction: '',
                adjustName: '',
                adjustUnit: '',
                adjustCurrentStock: 0,
                adjustType: 'import',
                openEdit(action, name, unit, stock, min) {
                    this.editAction = action;
                    this.editName = name;
                    this.editUnit = unit;
                    this.editStock = stock;
                    this.editMin = min;
                    this.editModalOpen = true;
                },
                openAdjust(action, name, unit, stock) {
                    this.adjustAction = action;
                    this.adjustName = name;
                    this.adjustUnit = unit;
                    this.adjustCurrentStock = stock;
                    this.adjustType = 'import';
                    this.adjustModalOpen = true;
                }
            };
        }
    </script>
</body>
</html>
