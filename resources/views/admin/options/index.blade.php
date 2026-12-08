<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tùy chọn (Size &amp; Topping) - Hệ thống Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800" x-data="optionsPage()">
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

    <main class="p-8 max-w-7xl mx-auto w-full">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h2 class="text-3xl font-black text-slate-800">Quản lý Size &amp; Topping</h2>
                <p class="text-sm text-slate-500 mt-1">Tạo các tùy chọn kích cỡ hoặc topping cộng thêm tiền để gắn cho từng món ăn.</p>
            </div>
            <button @click="addModalOpen = true" class="bg-slate-900 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-slate-800 transition-colors shadow-lg flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Thêm Tùy Chọn
            </button>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl font-bold mb-6 border border-emerald-200">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-50 text-red-700 p-4 rounded-xl font-bold mb-6 border border-red-200">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl shadow-sm mb-6">
                <ul class="list-disc list-inside font-bold">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200">
                        <th class="p-4 font-bold text-slate-600">ID</th>
                        <th class="p-4 font-bold text-slate-600">Tên tùy chọn</th>
                        <th class="p-4 font-bold text-slate-600 text-center">Loại</th>
                        <th class="p-4 font-bold text-slate-600">Giá cộng thêm</th>
                        <th class="p-4 font-bold text-slate-600 text-center">Số món áp dụng</th>
                        <th class="p-4 font-bold text-slate-600 text-center">Trạng thái</th>
                        <th class="p-4 font-bold text-slate-600 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($options as $option)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="p-4 font-medium text-slate-500">#{{ $option->id }}</td>
                            <td class="p-4 font-bold text-slate-800">{{ $option->name }}</td>
                            <td class="p-4 text-center">
                                @if($option->type === 'size')
                                    <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold">Size</span>
                                @else
                                    <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-xs font-bold">Topping</span>
                                @endif
                            </td>
                            <td class="p-4 font-bold text-orange-600">+{{ number_format($option->price_adjustment, 0, ',', '.') }}đ</td>
                            <td class="p-4 text-center">
                                <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">{{ $option->products_count }}</span>
                            </td>
                            <td class="p-4 text-center">
                                @if($option->is_available)
                                    <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold">Đang mở</span>
                                @else
                                    <span class="bg-slate-200 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">Tạm ẩn</span>
                                @endif
                            </td>
                            <td class="p-4 text-right space-x-2">
                                <button
                                    type="button"
                                    data-action="{{ route('options.update', $option) }}"
                                    data-name="{{ $option->name }}"
                                    data-type="{{ $option->type }}"
                                    data-price="{{ (float) $option->price_adjustment }}"
                                    data-available="{{ $option->is_available ? '1' : '0' }}"
                                    @click="openEdit($el.dataset.action, $el.dataset.name, $el.dataset.type, $el.dataset.price, $el.dataset.available)"
                                    class="inline-block text-slate-500 hover:text-slate-800 bg-slate-100 p-2 rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                </button>
                                <form action="{{ route('options.destroy', $option) }}" method="POST" class="inline-block" onsubmit="return confirm('Xóa tùy chọn này?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 bg-red-50 p-2 rounded-lg transition-colors"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-400 font-medium">Chưa có tùy chọn nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Add Modal -->
        <div x-show="addModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div @click.away="addModalOpen = false" class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 class="text-xl font-bold mb-4">Thêm Tùy Chọn</h3>
                <form action="{{ route('options.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Tên tùy chọn</label>
                        <input type="text" name="name" required placeholder="VD: Size L, Trân châu trắng..." class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Loại</label>
                            <select name="type" required class="w-full border-2 border-slate-200 px-3 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 bg-white font-medium">
                                <option value="size">Size</option>
                                <option value="topping">Topping</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Giá cộng thêm (VNĐ)</label>
                            <input type="number" name="price_adjustment" min="0" step="100" value="0" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold text-orange-600">
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_available" id="add_is_available" value="1" checked class="w-4 h-4 text-orange-500 rounded border-slate-300">
                        <label for="add_is_available" class="text-sm font-bold text-slate-700 cursor-pointer">Đang mở bán</label>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-xl">Hủy</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 text-white font-bold rounded-xl hover:bg-orange-600 shadow-lg">Lưu</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Modal -->
        <div x-show="editModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4" style="display: none;">
            <div @click.away="editModalOpen = false" class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl">
                <h3 class="text-xl font-bold mb-4">Sửa Tùy Chọn</h3>
                <form :action="editAction" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Tên tùy chọn</label>
                        <input type="text" name="name" x-model="editName" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-medium">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Loại</label>
                            <select name="type" x-model="editType" required class="w-full border-2 border-slate-200 px-3 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 bg-white font-medium">
                                <option value="size">Size</option>
                                <option value="topping">Topping</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Giá cộng thêm (VNĐ)</label>
                            <input type="number" name="price_adjustment" x-model="editPrice" min="0" step="100" required class="w-full border-2 border-slate-200 px-4 py-2.5 rounded-xl focus:outline-none focus:border-orange-500 font-bold text-orange-600">
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <input type="checkbox" name="is_available" id="edit_is_available" value="1" x-model="editAvailable" class="w-4 h-4 text-orange-500 rounded border-slate-300">
                        <label for="edit_is_available" class="text-sm font-bold text-slate-700 cursor-pointer">Đang mở bán</label>
                    </div>
                    <div class="flex gap-2 justify-end pt-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-slate-500 font-bold hover:bg-slate-100 rounded-xl">Hủy</button>
                        <button type="submit" class="px-5 py-2 bg-orange-500 text-white font-bold rounded-xl hover:bg-orange-600 shadow-lg">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        function optionsPage() {
            return {
                addModalOpen: false,
                editModalOpen: false,
                editAction: '',
                editName: '',
                editType: 'size',
                editPrice: 0,
                editAvailable: true,
                openEdit(action, name, type, price, available) {
                    this.editAction = action;
                    this.editName = name;
                    this.editType = type;
                    this.editPrice = price;
                    this.editAvailable = available === '1';
                    this.editModalOpen = true;
                }
            };
        }
    </script>
</body>
</html>
