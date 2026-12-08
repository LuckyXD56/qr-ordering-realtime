<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Ca Làm Việc</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">

    <!-- Navbar -->
    <header class="bg-white shadow-sm border-b border-slate-200 px-8 py-4 flex justify-between items-center sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <div class="bg-orange-500 p-2 rounded-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight">QUẢN LÝ CA LÀM VIỆC</h1>
        </div>
        <nav class="flex items-center gap-5">
            <a href="{{ route('cashier.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Thu Ngân POS</a>
            <a href="{{ route('shifts.index') }}" class="text-sm font-semibold text-orange-500 transition-colors">Ca Làm Việc</a>
            @if(auth()->user() && auth()->user()->role === 'admin')
                <a href="{{ route('reports.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Báo Cáo</a>
                <a href="{{ route('tables.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Quản lý Bàn</a>
                <a href="{{ route('categories.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Danh Mục</a>
                <a href="{{ route('products.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Thực Đơn</a>
                <a href="{{ route('options.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Topping/Size</a>
                <a href="{{ route('inventory.index') }}" class="text-sm font-semibold text-slate-500 hover:text-orange-500 transition-colors">Kho Hàng</a>
            @endif
            <div class="h-6 w-px bg-slate-300"></div>
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center font-bold text-slate-600">
                    {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 1)) : 'N' }}
                </div>
                <span class="text-sm font-bold">{{ auth()->check() ? auth()->user()->name : 'Nhân viên' }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-sm text-red-500 hover:text-red-700 font-bold transition-colors bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg">Thoát</button>
                </form>
            </div>
        </nav>
    </header>

    <main class="p-8 max-w-7xl mx-auto space-y-8">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-sm">
                <svg class="w-5 h-5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                <span class="font-semibold text-sm">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-4 rounded-2xl flex items-center gap-3 shadow-sm">
                <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="font-semibold text-sm">{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-4 rounded-2xl shadow-sm">
                <ul class="list-disc list-inside text-sm font-medium space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Current Shift Card -->
        @if($activeShift)
            @php
                $activeCashSales = (float) $activeShift->invoices->where('payment_method', 'cash')->sum('total');
                $activeTransferSales = (float) $activeShift->invoices->where('payment_method', 'transfer')->sum('total');
                $activeCardSales = (float) $activeShift->invoices->where('payment_method', 'card')->sum('total');
                $activeTotalSales = (float) $activeShift->invoices->sum('total');
                $activeExpectedCash = (float) $activeShift->starting_cash + $activeCashSales;
            @endphp
            <section class="bg-white rounded-3xl shadow-sm border border-slate-200 p-7">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 pb-6 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <span class="inline-flex items-center gap-1.5 bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1 rounded-full">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                CA ĐANG MỞ
                            </span>
                            <span class="text-sm font-bold text-slate-500">Ca #{{ $activeShift->id }}</span>
                        </div>
                        <h2 class="text-2xl font-black text-slate-800">
                            Nhân viên phụ trách: {{ $activeShift->user->name ?? 'Nhân viên' }}
                        </h2>
                        <p class="text-sm text-slate-500 mt-1">
                            Bắt đầu lúc: <span class="font-semibold text-slate-700">{{ $activeShift->started_at->format('d/m/Y H:i') }}</span>
                            • Số hóa đơn đã thu: <span class="font-semibold text-slate-700">{{ $activeShift->invoices->count() }}</span>
                        </p>
                    </div>

                    <form action="{{ route('shifts.close', $activeShift) }}" method="POST" onsubmit="return confirm('Xác nhận đóng ca và chốt sổ doanh thu?')" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                        @csrf
                        <div>
                            <label for="ending_cash" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Tiền mặt thực kiểm cuối ca (đ)</label>
                            <input type="number" id="ending_cash" name="ending_cash" min="0" step="1000" value="{{ old('ending_cash', (int) $activeExpectedCash) }}" required
                                   class="w-full sm:w-56 px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-orange-500 font-bold text-slate-800 bg-white">
                        </div>
                        <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl shadow transition-colors whitespace-nowrap">
                            Đóng Ca &amp; Chốt Sổ
                        </button>
                    </form>
                </div>

                <!-- Cash Reconciliation Breakdown -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 pt-6">
                    <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                        <p class="text-xs font-semibold text-slate-500 uppercase">Tiền đầu ca</p>
                        <p class="text-xl font-black text-slate-800 mt-1">{{ number_format((float) $activeShift->starting_cash, 0, ',', '.') }}đ</p>
                    </div>
                    <div class="bg-emerald-50 rounded-2xl p-4 border border-emerald-100">
                        <p class="text-xs font-semibold text-emerald-700 uppercase">Thu tiền mặt</p>
                        <p class="text-xl font-black text-emerald-700 mt-1">{{ number_format($activeCashSales, 0, ',', '.') }}đ</p>
                    </div>
                    <div class="bg-blue-50 rounded-2xl p-4 border border-blue-100">
                        <p class="text-xs font-semibold text-blue-700 uppercase">Chuyển khoản / Thẻ</p>
                        <p class="text-xl font-black text-blue-700 mt-1">{{ number_format($activeTransferSales + $activeCardSales, 0, ',', '.') }}đ</p>
                        <p class="text-[11px] text-blue-600 mt-0.5">CK: {{ number_format($activeTransferSales, 0, ',', '.') }}đ • Thẻ: {{ number_format($activeCardSales, 0, ',', '.') }}đ</p>
                    </div>
                    <div class="bg-orange-50 rounded-2xl p-4 border border-orange-100">
                        <p class="text-xs font-semibold text-orange-700 uppercase">Tiền mặt dự kiến (Két)</p>
                        <p class="text-xl font-black text-orange-700 mt-1">{{ number_format($activeExpectedCash, 0, ',', '.') }}đ</p>
                        <p class="text-[11px] text-orange-600 mt-0.5">Đầu ca + Tiền mặt thu</p>
                    </div>
                    <div class="bg-slate-900 rounded-2xl p-4 text-white">
                        <p class="text-xs font-semibold text-slate-300 uppercase">Tổng doanh thu ca</p>
                        <p class="text-xl font-black text-white mt-1">{{ number_format($activeTotalSales, 0, ',', '.') }}đ</p>
                    </div>
                </div>
            </section>
        @else
            <section class="bg-white rounded-3xl shadow-sm border border-slate-200 p-7 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div>
                    <span class="inline-flex items-center gap-1.5 bg-amber-100 text-amber-800 text-xs font-bold px-3 py-1 rounded-full mb-2">
                        CHƯA MỞ CA
                    </span>
                    <h2 class="text-2xl font-black text-slate-800">Hiện chưa có ca làm việc nào đang mở</h2>
                    <p class="text-sm text-slate-500 mt-1">Nhập số tiền mặt đầu ca (tiền lẻ chuẩn bị trong két) để bắt đầu ghi nhận hóa đơn theo ca.</p>
                </div>

                <form action="{{ route('shifts.open') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                    @csrf
                    <div>
                        <label for="starting_cash" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Tiền đầu ca (đ)</label>
                        <input type="number" id="starting_cash" name="starting_cash" min="0" step="1000" value="{{ old('starting_cash', 0) }}" required
                               class="w-full sm:w-52 px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-orange-500 font-bold text-slate-800 bg-white">
                    </div>
                    <button type="submit" class="px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl shadow transition-colors whitespace-nowrap">
                        Mở Ca Mới
                    </button>
                </form>
            </section>
        @endif

        <!-- Shift History Table -->
        <section class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-7 py-5 border-b border-slate-100 flex justify-between items-center">
                <h3 class="text-lg font-extrabold text-slate-800">Lịch sử Ca làm việc &amp; Đối soát tiền mặt</h3>
                <span class="text-xs font-semibold text-slate-500">Tổng {{ $shifts->total() }} ca</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs font-bold uppercase tracking-wider border-b border-slate-200">
                            <th class="px-6 py-3.5">Mã Ca</th>
                            <th class="px-6 py-3.5">Thu ngân</th>
                            <th class="px-6 py-3.5">Thời gian</th>
                            <th class="px-6 py-3.5 text-right">Đầu ca</th>
                            <th class="px-6 py-3.5 text-right">Tiền mặt</th>
                            <th class="px-6 py-3.5 text-right">CK / Thẻ</th>
                            <th class="px-6 py-3.5 text-right">Tổng DT</th>
                            <th class="px-6 py-3.5 text-right">Cuối ca / Chênh lệch</th>
                            <th class="px-6 py-3.5 text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($shifts as $shift)
                            @php
                                $cashSales = (float) $shift->invoices->where('payment_method', 'cash')->sum('total');
                                $transferSales = (float) $shift->invoices->where('payment_method', 'transfer')->sum('total');
                                $cardSales = (float) $shift->invoices->where('payment_method', 'card')->sum('total');
                                $nonCashSales = $transferSales + $cardSales;
                                $expectedCash = (float) $shift->starting_cash + $cashSales;
                                $totalSales = $shift->ended_at ? (float) $shift->total_sales : (float) $shift->invoices->sum('total');
                                $diff = $shift->ended_at !== null && $shift->ending_cash !== null
                                    ? ((float) $shift->ending_cash - $expectedCash)
                                    : null;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-4 font-bold text-slate-800">#{{ $shift->id }}</td>
                                <td class="px-6 py-4 font-semibold text-slate-700">{{ $shift->user->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-xs text-slate-600">
                                    <div>Bắt đầu: <span class="font-semibold">{{ $shift->started_at?->format('d/m/Y H:i') }}</span></div>
                                    @if($shift->ended_at)
                                        <div>Kết thúc: <span class="font-semibold">{{ $shift->ended_at->format('d/m/Y H:i') }}</span></div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-slate-700">{{ number_format((float) $shift->starting_cash, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-right font-semibold text-emerald-700">{{ number_format($cashSales, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-right font-semibold text-blue-700">
                                    <div>{{ number_format($nonCashSales, 0, ',', '.') }}đ</div>
                                    @if($nonCashSales > 0)
                                        <div class="text-[11px] font-normal text-slate-500">CK: {{ number_format($transferSales, 0, ',', '.') }} • Thẻ: {{ number_format($cardSales, 0, ',', '.') }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-bold text-slate-900">{{ number_format($totalSales, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-right">
                                    @if($shift->ended_at !== null && $shift->ending_cash !== null)
                                        <div class="font-bold text-slate-800">{{ number_format((float) $shift->ending_cash, 0, ',', '.') }}đ</div>
                                        <div class="text-xs font-semibold {{ $diff == 0 ? 'text-emerald-600' : ($diff > 0 ? 'text-blue-600' : 'text-red-600') }}">
                                            {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 0, ',', '.') }}đ
                                            <span class="text-slate-400 font-normal">(DK: {{ number_format($expectedCash, 0, ',', '.') }}đ)</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">DK két: {{ number_format($expectedCash, 0, ',', '.') }}đ</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($shift->ended_at === null)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Đang mở</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">Đã đóng</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-10 text-center text-slate-400 font-medium">Chưa có lịch sử ca làm việc nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($shifts->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $shifts->links() }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
