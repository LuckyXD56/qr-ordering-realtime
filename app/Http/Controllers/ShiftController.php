<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftController extends Controller
{
    public function index()
    {
        $activeShift = Shift::whereNull('ended_at')
            ->with(['user', 'invoices' => fn ($q) => $q->where('status', 'paid')])
            ->latest('started_at')
            ->first();

        $shifts = Shift::with(['user', 'invoices' => fn ($q) => $q->where('status', 'paid')])
            ->latest('started_at')
            ->paginate(15);

        return view('admin.shifts.index', compact('activeShift', 'shifts'));
    }

    public function open(Request $request)
    {
        $validated = $request->validate([
            'starting_cash' => 'required|numeric|min:0',
        ]);

        $opened = DB::transaction(function () use ($validated) {
            if (Shift::whereNull('ended_at')->lockForUpdate()->exists()) {
                return null;
            }

            return Shift::create([
                'user_id' => auth()->id(),
                'started_at' => now(),
                'starting_cash' => $validated['starting_cash'],
                'total_sales' => 0,
            ]);
        });

        if (!$opened) {
            return back()->with('error', 'Hiện đang có ca làm việc chưa đóng. Vui lòng đóng ca hiện tại trước khi mở ca mới.');
        }

        return back()->with('success', 'Đã mở ca làm việc #' . $opened->id . ' thành công!');
    }

    public function close(Request $request, Shift $shift)
    {
        $validated = $request->validate([
            'ending_cash' => 'required|numeric|min:0',
        ]);

        $closedShift = DB::transaction(function () use ($shift, $validated) {
            $lockedShift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if ($lockedShift->ended_at !== null) {
                return null;
            }

            $totalSales = (float) $lockedShift->invoices()
                ->where('status', 'paid')
                ->sum('total');

            $lockedShift->update([
                'ended_at' => now(),
                'ending_cash' => $validated['ending_cash'],
                'total_sales' => $totalSales,
            ]);

            return $lockedShift->fresh(['user', 'invoices' => fn ($q) => $q->where('status', 'paid')]);
        });

        if (!$closedShift) {
            return back()->with('error', 'Ca làm việc này đã được đóng trước đó.');
        }

        $cashSales = (float) $closedShift->invoices->where('payment_method', 'cash')->sum('total');
        $expectedCash = (float) $closedShift->starting_cash + $cashSales;
        $diff = (float) $closedShift->ending_cash - $expectedCash;

        $summary = sprintf(
            'Đã đóng ca #%d! Tổng doanh thu: %sđ | Tiền mặt dự kiến: %sđ | Thực kiểm: %sđ | Chênh lệch: %sđ',
            $closedShift->id,
            number_format((float) $closedShift->total_sales, 0, ',', '.'),
            number_format($expectedCash, 0, ',', '.'),
            number_format((float) $closedShift->ending_cash, 0, ',', '.'),
            number_format($diff, 0, ',', '.')
        );

        return back()->with('success', $summary);
    }
}
