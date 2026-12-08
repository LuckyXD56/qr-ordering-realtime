<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo Cáo Doanh Thu - Hệ thống Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <header class="bg-white shadow-sm border-b border-slate-200 px-8 py-4 flex flex-wrap justify-between items-center gap-4 sticky top-0 z-50">
        <div class="flex items-center gap-4">
            <div class="bg-orange-500 p-2 rounded-lg">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
            </div>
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

    <main class="p-8 max-w-7xl mx-auto space-y-8">
        <!-- Date Filter Bar -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
            <div>
                <h2 class="text-xl font-black text-slate-800">Tổng quan doanh thu &amp; vận hành</h2>
                <p class="text-sm text-slate-500">Số liệu chỉ tính các hóa đơn đã thanh toán (paid) ngày <span class="font-bold text-slate-700">{{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</span>.</p>
            </div>
            <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-2.5">
                <input type="date" name="date" value="{{ $selectedDate }}" class="border-2 border-slate-200 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 focus:outline-none focus:border-orange-500">
                <button type="submit" class="bg-slate-900 text-white px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-slate-800 transition-colors">Xem ngày</button>
                <a href="{{ route('reports.index') }}" class="bg-slate-100 text-slate-600 px-3 py-2.5 rounded-xl text-sm font-bold hover:bg-slate-200 transition-colors">Hôm nay</a>
            </form>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">
            <!-- Doanh thu ngày chọn -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-orange-100 flex items-center justify-center text-orange-500 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 mb-1">Doanh thu ngày</p>
                    <p class="text-xl font-black text-slate-800">{{ number_format($todayRevenue, 0, ',', '.') }}đ</p>
                </div>
            </div>

            <!-- Số đơn -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-500 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 mb-1">Tổng số đơn</p>
                    <p class="text-xl font-black text-slate-800">{{ $todayOrders }} <span class="text-xs font-medium text-slate-400">đơn</span></p>
                </div>
            </div>

            <!-- Giá trị TB/Đơn -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-500 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 mb-1">Giá trị TB/Đơn</p>
                    <p class="text-xl font-black text-slate-800">{{ $todayOrders > 0 ? number_format($todayRevenue / $todayOrders, 0, ',', '.') : 0 }}đ</p>
                </div>
            </div>

            <!-- Ca làm việc hiện tại (real Shift data) -->
            <a href="{{ route('shifts.index') }}" class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 hover:border-purple-300 transition-colors flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center text-purple-500 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-500 mb-0.5">Ca làm việc</p>
                    @if($activeShift)
                        <p class="text-sm font-black text-slate-800 truncate">{{ $activeShift->user->name ?? 'Nhân viên' }}</p>
                        <p class="text-xs font-semibold text-purple-600">Mở {{ $activeShift->started_at->format('H:i d/m') }} &bull; {{ number_format($activeShift->paid_sales_sum ?? 0, 0, ',', '.') }}đ</p>
                    @else
                        <p class="text-sm font-bold text-slate-500">Chưa có ca mở</p>
                        <p class="text-xs font-semibold text-purple-600">Xem ca làm việc &rarr;</p>
                    @endif
                </div>
            </a>

            <!-- Cảnh báo tồn kho thấp -->
            <a href="{{ route('inventory.index') }}" class="bg-white p-5 rounded-2xl shadow-sm border {{ $lowStockCount > 0 ? 'border-red-200 bg-red-50/40' : 'border-slate-100' }} hover:border-red-300 transition-colors flex items-center gap-4">
                <div class="w-12 h-12 rounded-full {{ $lowStockCount > 0 ? 'bg-red-100 text-red-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                </div>
                <div>
                    <p class="text-xs font-semibold text-slate-500 mb-0.5">Cảnh báo kho</p>
                    <p class="text-xl font-black {{ $lowStockCount > 0 ? 'text-red-600' : 'text-slate-800' }}">{{ $lowStockCount }} <span class="text-xs font-medium text-slate-400">sắp hết</span></p>
                </div>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Biểu đồ doanh thu 7 ngày -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 lg:col-span-2">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-bold text-slate-800">Doanh thu 7 ngày gần nhất</h2>
                </div>
                <div class="h-[300px] w-full">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Top Món bán chạy -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                <h2 class="text-lg font-bold text-slate-800 mb-6">Món bán chạy ({{ \Carbon\Carbon::parse($selectedDate)->format('d/m') }})</h2>
                <div class="space-y-4">
                    @forelse($topProducts as $index => $item)
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm {{ $index == 0 ? 'bg-orange-500 text-white shadow-md' : 'bg-slate-100 text-slate-500' }}">
                                {{ $index + 1 }}
                            </div>
                            <div class="flex-1">
                                <h3 class="font-bold text-slate-800">{{ $item->product?->name ?? 'Món đã xóa' }}</h3>
                                <p class="text-xs text-slate-500">{{ $item->total_qty }} phần đã bán</p>
                            </div>
                            <div class="font-bold text-slate-800">
                                {{ number_format($item->total_revenue, 0, ',', '.') }}đ
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-slate-500 py-8">Chưa có dữ liệu bán hàng ngày này</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Hourly Revenue & Orders Bar Chart -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Doanh thu &amp; Số đơn theo khung giờ (00:00 - 23:00)</h2>
                    <p class="text-xs text-slate-500">Ngày {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</p>
                </div>
            </div>
            <div class="h-[320px] w-full">
                <canvas id="hourlyChart"></canvas>
            </div>
        </div>

        <!-- Recent Shifts Summary -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Ca làm việc gần đây</h2>
                <a href="{{ route('shifts.index') }}" class="text-sm font-semibold text-orange-500 hover:text-orange-600">Quản lý ca &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 font-semibold">
                        <tr>
                            <th class="px-6 py-4">Nhân viên</th>
                            <th class="px-6 py-4">Bắt đầu</th>
                            <th class="px-6 py-4">Kết thúc</th>
                            <th class="px-6 py-4 text-right">Tiền đầu ca</th>
                            <th class="px-6 py-4 text-right">Doanh thu thực thu</th>
                            <th class="px-6 py-4 text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentShifts as $shift)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-4 font-bold text-slate-800">{{ $shift->user->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-slate-500">{{ $shift->started_at?->format('H:i d/m/Y') }}</td>
                                <td class="px-6 py-4 text-slate-500">{{ $shift->ended_at ? $shift->ended_at->format('H:i d/m/Y') : '---' }}</td>
                                <td class="px-6 py-4 text-right font-semibold text-slate-700">{{ number_format($shift->starting_cash, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-right font-black text-orange-600">{{ number_format($shift->paid_sales_sum ?? 0, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-center">
                                    @if(is_null($shift->ended_at))
                                        <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold">Đang mở</span>
                                    @else
                                        <span class="bg-slate-100 text-slate-600 px-3 py-1 rounded-full text-xs font-bold">Đã đóng</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-500">Chưa có ca làm việc nào</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bảng hóa đơn gần đây -->
        <div id="recent-invoices" class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Giao dịch đã thanh toán gần đây</h2>
                @if($showAllInvoices)
                    <a href="{{ route('reports.index', ['date' => $selectedDate]) }}#recent-invoices" class="text-sm font-semibold text-orange-500 hover:text-orange-600">Thu gọn &larr;</a>
                @else
                    <a href="{{ route('reports.index', ['date' => $selectedDate, 'all' => 1]) }}#recent-invoices" class="text-sm font-semibold text-orange-500 hover:text-orange-600">Xem tất cả &rarr;</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500 font-semibold">
                        <tr>
                            <th class="px-6 py-4">Mã HĐ</th>
                            <th class="px-6 py-4">Bàn</th>
                            <th class="px-6 py-4">Thời gian</th>
                            <th class="px-6 py-4">PT Thanh toán</th>
                            <th class="px-6 py-4">Tổng tiền</th>
                            <th class="px-6 py-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentInvoices as $inv)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-4 font-bold text-slate-700">#{{ str_pad($inv->id, 5, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-6 py-4 font-semibold">{{ $inv->order->table->name ?? 'N/A' }}</td>
                                <td class="px-6 py-4 text-slate-500">{{ $inv->created_at->format('H:i d/m/Y') }}</td>
                                <td class="px-6 py-4">
                                    @if($inv->payment_method === 'cash')
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Tiền mặt</span>
                                    @elseif($inv->payment_method === 'card')
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-700">Thẻ</span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">Chuyển khoản</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 font-black text-slate-800">{{ number_format($inv->total, 0, ',', '.') }}đ</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('cashier.invoice', $inv->id) }}" target="_blank" class="text-orange-500 hover:text-orange-600 font-semibold text-sm flex items-center justify-end gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                        In lại
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-slate-500">Chưa có giao dịch nào</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 7-day Revenue Chart
            const ctx = document.getElementById('revenueChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: @json($last7Days),
                    datasets: [{
                        label: 'Doanh thu (VNĐ)',
                        data: @json($revenueData),
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#f97316',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return new Intl.NumberFormat('vi-VN').format(context.raw || 0) + 'đ';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { borderDash: [5, 5], color: '#f1f5f9' },
                            ticks: {
                                callback: function(value) {
                                    if (value === 0) return '0đ';
                                    return (value / 1000) + 'k';
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Hourly Revenue & Orders Bar Chart
            const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
            new Chart(hourlyCtx, {
                type: 'bar',
                data: {
                    labels: @json($hourlyLabels),
                    datasets: [
                        {
                            label: 'Doanh thu (VNĐ)',
                            data: @json($hourlyRevenue),
                            backgroundColor: 'rgba(249, 115, 22, 0.85)',
                            borderRadius: 6,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Số đơn hàng',
                            data: @json($hourlyOrders),
                            backgroundColor: 'rgba(59, 130, 246, 0.8)',
                            borderRadius: 6,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const val = context.raw || 0;
                                    if (context.datasetIndex === 0) {
                                        return 'Doanh thu: ' + new Intl.NumberFormat('vi-VN').format(val) + 'đ';
                                    }
                                    return 'Số đơn: ' + val + ' đơn';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            grid: { borderDash: [5, 5], color: '#f1f5f9' },
                            ticks: {
                                callback: function(value) {
                                    if (value === 0) return '0đ';
                                    return (value / 1000) + 'k';
                                }
                            }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grid: { drawOnChartArea: false },
                            ticks: {
                                stepSize: 1,
                                precision: 0
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    </script>
</body>
</html>
