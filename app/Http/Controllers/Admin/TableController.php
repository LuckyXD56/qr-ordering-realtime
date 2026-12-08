<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TableController extends Controller
{
    public function index()
    {
        $tables = Table::orderBy('id')->get();
        return view('admin.tables.index', compact('tables'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:tables,name'],
        ], [
            'name.unique' => 'Tên bàn này đã tồn tại, vui lòng chọn tên khác!',
            'name.required' => 'Vui lòng nhập tên bàn.',
        ]);

        do {
            $token = Str::random(32);
        } while (Table::where('qr_token', $token)->exists());

        Table::create([
            'name' => $validated['name'],
            'status' => 'empty',
            'qr_token' => $token,
        ]);

        return back()->with('success', 'Đã thêm bàn mới thành công!');
    }

    public function update(Request $request, Table $table)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:tables,name,' . $table->id],
        ], [
            'name.unique' => 'Tên bàn này đã tồn tại, vui lòng chọn tên khác!',
            'name.required' => 'Vui lòng nhập tên bàn.',
        ]);

        $table->update([
            'name' => $validated['name'],
        ]);

        return back()->with('success', 'Đã cập nhật tên bàn thành công!');
    }

    public function destroy(Table $table)
    {
        if ($table->status === 'occupied' || $table->orders()->whereNotIn('status', ['completed', 'cancelled'])->exists()) {
            return back()->with('error', 'Không thể xóa bàn đang có khách hoặc có đơn hàng đang hoạt động.');
        }

        if ($table->orders()->exists()) {
            return back()->with('error', 'Không thể xóa bàn đã có lịch sử đơn hàng.');
        }

        $table->delete();

        return back()->with('success', 'Đã xóa bàn thành công!');
    }

    public function generateQr(Request $request, Table $table)
    {
        $table->generateQrToken();

        return back()->with('success', 'Đã tạo mã QR mới cho: ' . $table->name);
    }
}
