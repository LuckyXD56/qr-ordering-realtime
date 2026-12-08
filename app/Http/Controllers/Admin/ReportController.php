<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\OrderItem;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $dateParam = $request->query('date');
        try {
            $selectedCarbon = $dateParam
                ? Carbon::createFromFormat('Y-m-d', $dateParam)->startOfDay()
                : Carbon::today();
        } catch (\Throwable $e) {
            $selectedCarbon = Carbon::today();
        }

        $selectedDate = $selectedCarbon->toDateString();
        $dayStart = $selectedCarbon->copy()->startOfDay();
        $dayEnd = $selectedCarbon->copy()->endOfDay();

        // 1. Fetch paid invoices for the 7-day window ending on $selectedDate in a single query
        $sevenDaysStart = $selectedCarbon->copy()->subDays(6)->startOfDay();
        $last7DaysInvoices = Invoice::where('status', 'paid')
            ->whereBetween('created_at', [$sevenDaysStart, $dayEnd])
            ->get(['id', 'total', 'created_at']);

        $invoicesByDate = $last7DaysInvoices->groupBy(fn ($inv) => $inv->created_at->toDateString());

        $last7Days = collect();
        $revenueData = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = $selectedCarbon->copy()->subDays($i);
            $dateKey = $date->toDateString();
            $last7Days->push($date->format('d/m'));
            $revenueData->push((float) $invoicesByDate->get($dateKey, collect())->sum('total'));
        }

        // 2. Selected date paid invoices, revenue, order count & hourly breakdown (00:00..23:00)
        $dayPaidInvoices = $invoicesByDate->get($selectedDate, collect());
        $todayRevenue = (float) $dayPaidInvoices->sum('total');
        $todayOrders = $dayPaidInvoices->count();

        $hourlyGrouped = $dayPaidInvoices->groupBy(fn ($inv) => (int) $inv->created_at->format('G'));
        $hourlyLabels = [];
        $hourlyRevenue = [];
        $hourlyOrders = [];
        for ($h = 0; $h < 24; $h++) {
            $hourlyLabels[] = sprintf('%02d:00', $h);
            $bucket = $hourlyGrouped->get($h, collect());
            $hourlyRevenue[] = (float) $bucket->sum('total');
            $hourlyOrders[] = $bucket->count();
        }

        // 3. Top selling products for $selectedDate (paid invoices only)
        $topProducts = OrderItem::select(
            'product_id',
            DB::raw('SUM(quantity) as total_qty'),
            DB::raw('SUM(price * quantity) as total_revenue')
        )
            ->whereHas('order.invoice', function ($q) use ($dayStart, $dayEnd) {
                $q->where('status', 'paid')
                    ->whereBetween('created_at', [$dayStart, $dayEnd]);
            })
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->take(5)
            ->get();

        // 4. Recent paid invoices
        $showAllInvoices = $request->boolean('all');
        $recentInvoicesQuery = Invoice::with(['order.table'])
            ->where('status', 'paid')
            ->orderBy('created_at', 'desc');

        $recentInvoices = ($showAllInvoices ? $recentInvoicesQuery->take(100) : $recentInvoicesQuery->take(10))->get();

        // 5. Real Shift data (active + recent shifts with user & paid invoices sum)
        $activeShift = Shift::with('user')
            ->withSum(['invoices as paid_sales_sum' => fn ($q) => $q->where('status', 'paid')], 'total')
            ->whereNull('ended_at')
            ->latest('started_at')
            ->first();

        $recentShifts = Shift::with('user')
            ->withSum(['invoices as paid_sales_sum' => fn ($q) => $q->where('status', 'paid')], 'total')
            ->latest('started_at')
            ->take(5)
            ->get();

        // 6. Low-stock ingredient alert count
        $lowStockCount = Ingredient::whereColumn('current_stock', '<=', 'min_stock_alert')->count();

        return view('admin.reports.index', compact(
            'todayRevenue',
            'todayOrders',
            'last7Days',
            'revenueData',
            'hourlyLabels',
            'hourlyRevenue',
            'hourlyOrders',
            'selectedDate',
            'topProducts',
            'recentInvoices',
            'showAllInvoices',
            'activeShift',
            'recentShifts',
            'lowStockCount'
        ));
    }
}
