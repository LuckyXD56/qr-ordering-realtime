<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Màn hình Thu ngân (Cashier)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 h-screen flex flex-col text-slate-800" x-data="cashierApp()">

    @php
        $shiftCashSales = $activeShift ? (float) $activeShift->invoices->where('payment_method', 'cash')->sum('total') : 0;
        $shiftTransferSales = $activeShift ? (float) $activeShift->invoices->where('payment_method', 'transfer')->sum('total') : 0;
        $shiftCardSales = $activeShift ? (float) $activeShift->invoices->where('payment_method', 'card')->sum('total') : 0;
        $shiftExpectedCash = $activeShift ? ((float) $activeShift->starting_cash + $shiftCashSales) : 0;
    @endphp

    <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center z-20 shadow-sm">
        <div class="flex items-center gap-4">
            <div class="bg-slate-900 p-2 rounded-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-800">CASHIER POS</h1>
        </div>

        <!-- Shift Status Bar -->
        <div class="flex items-center gap-3">
            @if($activeShift)
                <div class="hidden md:flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 px-3.5 py-1.5 rounded-full text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Ca #{{ $activeShift->id }} • {{ $activeShift->user->name ?? 'Thu ngân' }} ({{ $activeShift->started_at->format('H:i') }})</span>
                </div>
                <button @click="shiftModalOpen = true" type="button" class="text-xs font-bold px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white transition-colors">
                    Đóng ca
                </button>
            @else
                <div class="hidden md:flex items-center gap-2 bg-amber-50 border border-amber-200 text-amber-800 px-3.5 py-1.5 rounded-full text-xs font-bold">
                    <span>Chưa mở ca</span>
                </div>
                <button @click="shiftModalOpen = true" type="button" class="text-xs font-bold px-3.5 py-2 rounded-xl bg-orange-500 hover:bg-orange-600 text-white transition-colors">
                    Mở ca
                </button>
            @endif
            <a href="{{ route('shifts.index') }}" class="text-xs font-bold px-3 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors">
                Quản lý ca
            </a>
        </div>

        <div class="flex items-center gap-5">
            @if(auth()->user() && auth()->user()->role === 'admin')
                <a href="{{ route('tables.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Quản lý Bàn</a>
                <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Báo Cáo</a>
                <div class="h-6 w-px bg-slate-300"></div>
            @endif
            <div class="text-right">
                <p class="text-sm font-bold text-slate-800">{{ auth()->user() ? auth()->user()->name : 'Thu Ngân' }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user() && auth()->user()->role === 'admin' ? 'Quản trị viên' : 'Thu Ngân' }}</p>
            </div>
            <img src="https://ui-avatars.com/api/?name=Thu+Ngan&background=f97316&color=fff" class="w-10 h-10 rounded-full shadow-sm" alt="Avatar">
            <form action="{{ route('logout') }}" method="POST" class="ml-1">@csrf <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-bold transition-colors bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg flex items-center gap-1"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>Thoát</button></form>
        </div>
    </header>

    <main class="flex-1 flex overflow-hidden">

        <!-- Danh sách bàn (Tables Grid) -->
        <section class="w-2/3 p-8 overflow-y-auto bg-slate-50 relative">

            <div class="flex justify-between items-end mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800">Sơ đồ Bàn</h2>
                    <p class="text-sm text-slate-500 mt-1">Chọn bàn đang có khách để thanh toán, gộp bàn hoặc tách món/hóa đơn.</p>
                </div>
                <div class="flex gap-4 text-sm font-medium">
                    <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-slate-200"></div>Trống</div>
                    <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-orange-500"></div>Có khách</div>
                </div>
            </div>

            <div class="grid grid-cols-3 xl:grid-cols-4 gap-5">
                <template x-for="table in tables" :key="table.id">
                    <div @click="selectTable(table)"
                         class="cursor-pointer rounded-2xl p-6 border-2 transition-all duration-200 flex flex-col items-center justify-center min-h-[140px] relative overflow-hidden group"
                         :class="[
                            selectedTable && selectedTable.id === table.id ? 'border-slate-800 shadow-lg scale-[1.02]' : 'border-transparent shadow-sm hover:shadow-md',
                            table.status === 'empty' ? 'bg-white' : 'bg-orange-50 border-orange-200 hover:bg-orange-100'
                         ]">

                        <!-- Table status dot -->
                        <div class="absolute top-4 right-4 w-3 h-3 rounded-full shadow-sm"
                             :class="table.status === 'empty' ? 'bg-slate-200' : 'bg-orange-500'"></div>

                        <h3 class="text-3xl font-black" :class="table.status === 'empty' ? 'text-slate-400' : 'text-orange-900'" x-text="table.name"></h3>

                        <div x-show="table.activeOrder" class="mt-3 text-sm font-bold text-orange-600 bg-white/60 px-3 py-1 rounded-full backdrop-blur-sm">
                            <span x-text="formatCurrency(table.activeOrderTotal)"></span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- Chi tiết hóa đơn (Order Summary) -->
        <section class="w-1/3 bg-white flex flex-col shadow-2xl z-10 border-l border-slate-200">

            @if(session('success'))
                <div class="bg-emerald-50 border-b border-emerald-200 text-emerald-700 px-6 py-4 flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <span class="font-medium text-sm">{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border-b border-red-200 text-red-700 px-6 py-4 flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="font-medium text-sm">{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-50 border-b border-red-200 text-red-700 px-6 py-4">
                    <ul class="list-disc list-inside text-xs font-semibold space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="p-6 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-2xl font-black text-slate-800" x-text="selectedTable ? selectedTable.name : 'Chưa chọn bàn'"></h2>
                <p class="text-sm font-medium text-slate-500 mt-1" x-show="selectedTable && selectedTable.activeOrder">
                    Mã Đơn: <span class="text-slate-700 font-bold" x-text="'#' + selectedTable.activeOrder.id"></span>
                    <span class="ml-2 text-xs px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 font-semibold" x-text="selectedTable?.activeOrder?.status"></span>
                </p>
            </div>

            <div class="flex-1 overflow-y-auto p-6">
                <template x-if="!selectedTable">
                    <div class="h-full flex flex-col items-center justify-center text-slate-400 space-y-4">
                        <svg class="w-16 h-16 opacity-20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        <p class="font-medium">Vui lòng chọn một bàn để xem chi tiết</p>
                    </div>
                </template>

                <template x-if="selectedTable && !selectedTable.activeOrder">
                    <div class="h-full flex flex-col items-center justify-center text-slate-400 space-y-4">
                        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center">
                            <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                        </div>
                        <p class="font-medium">Bàn này chưa gọi món.</p>
                    </div>
                </template>

                <template x-if="selectedTable && selectedTable.activeOrder">
                    <div class="space-y-4">
                        <template x-for="item in (selectedTable.activeOrder.order_items || [])" :key="item.id">
                            <div class="flex justify-between items-start py-3 border-b border-dashed border-slate-200 last:border-0">
                                <div class="pr-4">
                                    <span class="font-bold text-slate-800 text-lg" x-text="item.product?.name || 'Món'"></span>
                                    <div class="text-sm font-medium text-slate-500 mt-0.5" x-text="formatCurrency(item.price) + ' x ' + item.quantity"></div>
                                    <template x-if="Array.isArray(item.options_json) && item.options_json.length > 0">
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <template x-for="(opt, optIdx) in item.options_json" :key="optIdx">
                                                <span class="text-[11px] bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full font-semibold" x-text="typeof opt === 'string' ? opt : (opt.name || '')"></span>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="item.note">
                                        <div class="text-xs text-orange-600 font-bold mt-1 bg-orange-50 px-2 py-1 rounded w-fit" x-text="item.note"></div>
                                    </template>
                                </div>
                                <span class="font-bold text-slate-800 text-lg whitespace-nowrap" x-text="formatCurrency(item.price * item.quantity)"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <!-- Action buttons: Merge / Split Table / Split Bill -->
            <div class="px-6 py-3.5 border-t border-b border-slate-100 bg-white space-y-2" x-show="selectedTable && selectedTable.activeOrder">
                <div class="grid grid-cols-3 gap-2">
                    <button @click="mergeModalOpen = true" type="button" class="bg-white border border-slate-200 text-slate-700 px-2.5 py-2 rounded-xl text-xs font-bold hover:bg-slate-50 hover:border-slate-300 transition-colors flex justify-center items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                        Gộp bàn
                    </button>
                    <button @click="openSplitModal('table')" type="button" class="bg-white border border-slate-200 text-slate-700 px-2.5 py-2 rounded-xl text-xs font-bold hover:bg-slate-50 hover:border-slate-300 transition-colors flex justify-center items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12M8 12h12m-12 5h12M4 7h.01M4 12h.01M4 17h.01"></path></svg>
                        Tách bàn
                    </button>
                    <button @click="openSplitModal('bill')" type="button" class="bg-orange-50 border border-orange-200 text-orange-700 px-2.5 py-2 rounded-xl text-xs font-bold hover:bg-orange-100 transition-colors flex justify-center items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"></path></svg>
                        Tách hóa đơn
                    </button>
                </div>
            </div>

            <div class="p-6 bg-slate-50 border-t border-slate-200" x-show="selectedTable && selectedTable.activeOrder">

                <div class="space-y-3 mb-5">
                    <div class="flex justify-between text-slate-500 text-sm font-medium">
                        <span>Tạm tính</span>
                        <span x-text="formatCurrency(selectedTable ? selectedTable.activeOrderTotal : 0)"></span>
                    </div>
                    <div class="flex justify-between text-slate-500 text-sm font-medium">
                        <span>Thuế &amp; Phí (0%)</span>
                        <span>0đ</span>
                    </div>
                    <div class="flex justify-between items-end pt-3 border-t border-slate-200">
                        <span class="text-slate-800 font-bold uppercase tracking-wider text-sm">Thành tiền</span>
                        <span class="font-black text-4xl text-orange-600" x-text="formatCurrency(selectedTable ? selectedTable.activeOrderTotal : 0)"></span>
                    </div>
                </div>

                <form :action="'/admin/cashier/' + selectedTable?.id + '/checkout'" method="POST" @submit="return confirm('Bạn có chắc chắn muốn thanh toán bàn này?')">
                    @csrf

                    <div class="grid grid-cols-3 gap-2.5 mb-4">
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="cash" class="peer sr-only" checked>
                            <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                Tiền mặt
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="transfer" class="peer sr-only">
                            <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                Chuyển khoản
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="card" class="peer sr-only">
                            <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                Thẻ
                            </div>
                        </label>
                    </div>

                    <button type="submit" class="w-full bg-slate-900 text-white font-bold py-4 rounded-xl shadow-lg hover:bg-slate-800 active:scale-[0.98] transition-all text-lg">
                        THANH TOÁN
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>
        function cashierApp() {
            const tablesData = @json($tables);

            const hydrateTable = (t) => {
                const orders = Array.isArray(t.orders) ? t.orders : [];
                const activeOrder = orders.find(o => ['active', 'cooking', 'ready'].includes(o.status)) || null;
                if (activeOrder) {
                    const items = Array.isArray(activeOrder.order_items) ? activeOrder.order_items : [];
                    t.activeOrder = activeOrder;
                    t.activeOrderTotal = items.reduce((sum, item) => sum + (parseFloat(item.price) * parseInt(item.quantity, 10)), 0);
                    t.status = 'occupied';
                } else {
                    t.activeOrder = null;
                    t.activeOrderTotal = 0;
                    t.status = 'empty';
                }
            };

            tablesData.forEach(hydrateTable);

            return {
                tables: tablesData,
                selectedTable: null,
                mergeModalOpen: false,
                shiftModalOpen: false,
                splitModalOpen: false,
                splitMode: 'table', // 'table' | 'bill'
                splitQuantities: {},

                init() {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

                    window.Echo = new Echo({
                        broadcaster: 'reverb',
                        key: @json(config('broadcasting.connections.reverb.key')),
                        wsHost: window.location.hostname,
                        wsPort: @json((int) (config('broadcasting.connections.reverb.options.port', 8080) ?: 8080)),
                        wssPort: @json((int) (config('broadcasting.connections.reverb.options.port', 8080) ?: 8080)),
                        forceTLS: window.location.protocol === 'https:',
                        enabledTransports: ['ws', 'wss'],
                        authEndpoint: '/broadcasting/auth',
                        auth: {
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                        },
                    });

                    if (window.Echo) {
                        window.Echo.private('kitchen')
                            .listen('OrderPlaced', (e) => {
                                if (!e || !e.order) return;
                                this.applyOrderUpdate(e.order, 'placed');
                            })
                            .listen('OrderStatusUpdated', (e) => {
                                if (!e || !e.order) return;
                                this.applyOrderUpdate(e.order, e.action || 'status_updated');
                            });
                    }
                },

                applyOrderUpdate(order, action) {
                    const table = this.tables.find(t => t.id === order.table_id);
                    if (!table) return;

                    const items = Array.isArray(order.order_items) ? order.order_items : [];
                    const isClosed = order.status === 'completed' || action === 'checked_out' || items.length === 0;

                    if (isClosed) {
                        table.activeOrder = null;
                        table.activeOrderTotal = 0;
                        table.status = 'empty';
                    } else {
                        table.activeOrder = order;
                        table.activeOrderTotal = items.reduce((sum, item) => sum + (parseFloat(item.price) * parseInt(item.quantity, 10)), 0);
                        table.status = 'occupied';
                    }

                    if (this.selectedTable && this.selectedTable.id === table.id) {
                        this.selectedTable = table;
                    }
                },

                selectTable(table) {
                    this.selectedTable = table;
                },

                openSplitModal(mode) {
                    if (!this.selectedTable || !this.selectedTable.activeOrder) return;
                    this.splitMode = mode;
                    this.splitQuantities = {};
                    const items = this.selectedTable.activeOrder.order_items || [];
                    items.forEach(item => {
                        this.splitQuantities[item.id] = 0;
                    });
                    this.splitModalOpen = true;
                },

                adjustSplitQty(itemId, delta, maxQty) {
                    const current = parseInt(this.splitQuantities[itemId] || 0, 10);
                    const next = Math.max(0, Math.min(maxQty, current + delta));
                    this.splitQuantities[itemId] = next;
                },

                selectAllSplitItems() {
                    if (!this.selectedTable?.activeOrder?.order_items) return;
                    this.selectedTable.activeOrder.order_items.forEach(item => {
                        this.splitQuantities[item.id] = parseInt(item.quantity, 10);
                    });
                },

                resetSplitItems() {
                    if (!this.selectedTable?.activeOrder?.order_items) return;
                    this.selectedTable.activeOrder.order_items.forEach(item => {
                        this.splitQuantities[item.id] = 0;
                    });
                },

                get selectedSplitItems() {
                    if (!this.selectedTable?.activeOrder?.order_items) return [];
                    return this.selectedTable.activeOrder.order_items
                        .map(item => ({
                            order_item_id: item.id,
                            quantity: parseInt(this.splitQuantities[item.id] || 0, 10),
                            price: parseFloat(item.price),
                        }))
                        .filter(entry => entry.quantity > 0);
                },

                get splitTotal() {
                    return this.selectedSplitItems.reduce((sum, entry) => sum + (entry.price * entry.quantity), 0);
                },

                formatCurrency(value) {
                    return new Intl.NumberFormat('vi-VN').format(value || 0) + 'đ';
                }
            }
        }
    </script>

    <!-- Gộp Bàn Modal -->
    <div x-show="mergeModalOpen"
         x-transition.opacity.duration.300ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
         style="display: none;">

        <div @click.away="mergeModalOpen = false"
             x-show="mergeModalOpen"
             class="bg-white rounded-3xl p-8 max-w-sm w-full mx-4 relative shadow-2xl">

            <button @click="mergeModalOpen = false" type="button" class="absolute top-5 right-5 text-slate-400 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-full p-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            <h2 class="text-2xl font-black text-slate-800 mb-6">Gộp Bàn</h2>

            <form action="{{ route('cashier.merge') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="source_table_id" :value="selectedTable?.id">

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Chọn bàn muốn gộp vào (đích)</label>
                    <select name="target_table_id" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500 font-medium text-slate-800 bg-white">
                        <option value="" disabled selected>-- Chọn bàn --</option>
                        <template x-for="t in tables" :key="t.id">
                            <option x-show="t.id != selectedTable?.id && t.activeOrder" :value="t.id" x-text="t.name"></option>
                        </template>
                    </select>
                </div>

                <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3.5 rounded-xl transition-all shadow-lg active:scale-95 flex items-center justify-center gap-2 mt-6">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                    Xác nhận Gộp
                </button>
            </form>
        </div>
    </div>

    <!-- Tách Bàn / Tách Hóa Đơn Modal -->
    <div x-show="splitModalOpen"
         x-transition.opacity.duration.300ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
         style="display: none;">

        <div @click.away="splitModalOpen = false"
             x-show="splitModalOpen"
             class="bg-white rounded-3xl p-7 max-w-lg w-full mx-4 relative shadow-2xl max-h-[90vh] flex flex-col">

            <button @click="splitModalOpen = false" type="button" class="absolute top-5 right-5 text-slate-400 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-full p-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            <div class="mb-4 pr-10">
                <span class="text-xs font-bold uppercase tracking-wider text-orange-600" x-text="selectedTable?.name"></span>
                <h2 class="text-2xl font-black text-slate-800" x-text="splitMode === 'table' ? 'Tách Bàn (Chuyển món)' : 'Tách Hóa Đơn (Thanh toán riêng)'"></h2>
            </div>

            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-slate-500">Chọn số lượng món cần tách (0 .. SL hiện có)</span>
                <div class="flex gap-2">
                    <button @click="selectAllSplitItems()" type="button" class="text-xs font-bold text-orange-600 hover:underline">Chọn tất cả</button>
                    <span class="text-slate-300">|</span>
                    <button @click="resetSplitItems()" type="button" class="text-xs font-bold text-slate-500 hover:underline">Đặt lại</button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto space-y-2.5 pr-1 mb-5 border border-slate-100 rounded-2xl p-3 bg-slate-50/70">
                <template x-for="item in (selectedTable?.activeOrder?.order_items || [])" :key="item.id">
                    <div class="bg-white p-3.5 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-800 text-sm truncate" x-text="item.product?.name || 'Món'"></p>
                            <p class="text-xs text-slate-500" x-text="formatCurrency(item.price) + ' • Tối đa: ' + item.quantity"></p>
                            <template x-if="Array.isArray(item.options_json) && item.options_json.length > 0">
                                <p class="text-[11px] text-slate-500 mt-0.5 truncate" x-text="item.options_json.map(o => typeof o === 'string' ? o : (o.name || '')).filter(Boolean).join(', ')"></p>
                            </template>
                            <template x-if="item.note">
                                <p class="text-[11px] text-orange-600 font-semibold mt-0.5 truncate" x-text="item.note"></p>
                            </template>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button @click="adjustSplitQty(item.id, -1, item.quantity)" type="button" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 font-black text-slate-700 flex items-center justify-center">-</button>
                            <span class="w-8 text-center font-black text-slate-800 text-sm" x-text="splitQuantities[item.id] || 0"></span>
                            <button @click="adjustSplitQty(item.id, 1, item.quantity)" type="button" class="w-8 h-8 rounded-lg bg-orange-100 hover:bg-orange-200 font-black text-orange-700 flex items-center justify-center">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <form :action="splitMode === 'table' ? ('/admin/cashier/' + selectedTable?.id + '/split-table') : ('/admin/cashier/' + selectedTable?.id + '/split-bill')" method="POST" class="space-y-4">
                @csrf

                <template x-for="(entry, idx) in selectedSplitItems" :key="entry.order_item_id">
                    <div>
                        <input type="hidden" :name="`items[${idx}][order_item_id]`" :value="entry.order_item_id">
                        <input type="hidden" :name="`items[${idx}][quantity]`" :value="entry.quantity">
                    </div>
                </template>

                <template x-if="splitMode === 'table'">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1.5">Chuyển sang bàn đích (bàn trống hoặc bàn đang có khách)</label>
                        <select name="target_table_id" required class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500 font-medium text-slate-800 bg-white">
                            <option value="" disabled selected>-- Chọn bàn đích --</option>
                            <template x-for="t in tables" :key="t.id">
                                <option x-show="t.id != selectedTable?.id" :value="t.id" x-text="t.name + (t.activeOrder ? ' (Đang có khách)' : ' (Trống)')"></option>
                            </template>
                        </select>
                    </div>
                </template>

                <template x-if="splitMode === 'bill'">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Hình thức thanh toán phần tách</label>
                        <div class="grid grid-cols-3 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="cash" class="peer sr-only" checked>
                                <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                    Tiền mặt
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="transfer" class="peer sr-only">
                                <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                    Chuyển khoản
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="payment_method" value="card" class="peer sr-only">
                                <div class="text-center py-2.5 rounded-xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-bold text-sm transition-all text-slate-500">
                                    Thẻ
                                </div>
                            </label>
                        </div>
                    </div>
                </template>

                <div class="flex items-center justify-between pt-2 border-t border-slate-200">
                    <span class="text-sm font-bold text-slate-600">Tổng tiền phần tách</span>
                    <span class="text-2xl font-black text-orange-600" x-text="formatCurrency(splitTotal)"></span>
                </div>

                <button type="submit"
                        :disabled="selectedSplitItems.length === 0"
                        :class="selectedSplitItems.length === 0 ? 'bg-slate-300 cursor-not-allowed' : 'bg-slate-900 hover:bg-slate-800 active:scale-[0.99]'"
                        class="w-full text-white font-bold py-3.5 rounded-xl transition-all shadow-lg"
                        x-text="splitMode === 'table' ? 'Xác nhận Tách Bàn' : 'Thanh toán Phần Tách'">
                </button>
            </form>
        </div>
    </div>

    <!-- Mở / Đóng Ca Modal -->
    <div x-show="shiftModalOpen"
         x-transition.opacity.duration.300ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm"
         style="display: none;">

        <div @click.away="shiftModalOpen = false"
             x-show="shiftModalOpen"
             class="bg-white rounded-3xl p-8 max-w-md w-full mx-4 relative shadow-2xl">

            <button @click="shiftModalOpen = false" type="button" class="absolute top-5 right-5 text-slate-400 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-full p-2 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>

            @if($activeShift)
                <h2 class="text-2xl font-black text-slate-800 mb-2">Đóng Ca #{{ $activeShift->id }}</h2>
                <p class="text-sm text-slate-500 mb-5">Mở lúc {{ $activeShift->started_at->format('d/m/Y H:i') }} bởi {{ $activeShift->user->name ?? 'Nhân viên' }}</p>

                <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200 space-y-2 text-sm mb-5">
                    <div class="flex justify-between">
                        <span class="text-slate-600">Tiền đầu ca:</span>
                        <span class="font-bold text-slate-800">{{ number_format((float) $activeShift->starting_cash, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Thu tiền mặt:</span>
                        <span class="font-bold text-emerald-700">{{ number_format($shiftCashSales, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600">Chuyển khoản / Thẻ:</span>
                        <span class="font-bold text-blue-700">{{ number_format($shiftTransferSales + $shiftCardSales, 0, ',', '.') }}đ</span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-200">
                        <span class="font-bold text-slate-800">Tiền mặt dự kiến trong két:</span>
                        <span class="font-black text-orange-600">{{ number_format($shiftExpectedCash, 0, ',', '.') }}đ</span>
                    </div>
                </div>

                <form action="{{ route('shifts.close', $activeShift) }}" method="POST" onsubmit="return confirm('Xác nhận đóng ca làm việc?')" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Tiền mặt thực kiểm cuối ca (đ)</label>
                        <input type="number" name="ending_cash" min="0" step="1000" value="{{ (int) $shiftExpectedCash }}" required
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500 font-bold text-slate-800 bg-white">
                    </div>
                    <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3.5 rounded-xl transition-all shadow-lg">
                        Xác nhận Đóng Ca
                    </button>
                </form>
            @else
                <h2 class="text-2xl font-black text-slate-800 mb-2">Mở Ca Mới</h2>
                <p class="text-sm text-slate-500 mb-6">Nhập số tiền mặt đầu ca để bắt đầu ghi nhận doanh thu theo ca.</p>

                <form action="{{ route('shifts.open') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Tiền đầu ca (đ)</label>
                        <input type="number" name="starting_cash" min="0" step="1000" value="0" required
                               class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:outline-none focus:border-orange-500 font-bold text-slate-800 bg-white">
                    </div>
                    <button type="submit" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-3.5 rounded-xl transition-all shadow-lg">
                        Xác nhận Mở Ca
                    </button>
                </form>
            @endif
        </div>
    </div>
</body>

</html>
