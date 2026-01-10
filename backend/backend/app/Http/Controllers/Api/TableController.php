<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Table;
use Illuminate\Http\Request;

class TableController extends Controller
{
    // Lấy danh sách bàn
    public function index()
    {
        return response()->json(Table::orderBy('id', 'asc')->get());
    }

    // Cấp bàn hàng loạt
    public function store(Request $request)
{
    $request->validate(['quantity' => 'required|integer|min:1']);

    // Lấy số lớn nhất từ cột 'number'
    $lastTable = Table::orderBy('number', 'desc')->first();
    $currentMax = $lastTable ? $lastTable->number : 0;

    for ($i = 1; $i <= $request->quantity; $i++) {
        $nextNumber = $currentMax + $i;
        Table::create([
            'number' => $nextNumber,
            'table_number' => 'Bàn ' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT),
            'status' => 'empty', // Đảm bảo dùng 'empty' khớp với Vue
            'last_activity' => null
        ]);
    }
    return response()->json(['message' => 'Thêm bàn thành công']);
}

    // Xóa bàn
    public function destroy($id)
    {
        $table = Table::findOrFail($id);
        $table->delete();
        return response()->json(['message' => 'Đã xóa bàn']);
    }
   // Page 2 - TableController.php

// app/Http/Controllers/Api/TableController.php

public function show($id)
{
    $table = Table::findOrFail($id);
    
    // Nếu bàn đang ở trạng thái 'empty', chuyển sang 'occupied' và lưu giờ vào
    if ($table->status === 'empty') {
        $table->update([
            'status' => 'occupied',
            'last_activity' => now() // Ghi nhận thời điểm khách bắt đầu truy cập
        ]);
    }

    return response()->json($table);
}

// app/Http/Controllers/Api/TableController.php

public function resetStatus($id) 
{
    return \DB::transaction(function () use ($id) {
        $table = Table::findOrFail($id);
        
        // 1. Cập nhật trạng thái bàn
        $table->update([
            'status' => 'empty',
            'last_activity' => null
        ]);

        // 2. QUAN TRỌNG: Ẩn tất cả đơn hàng cũ của bàn này
        // Để khách tiếp theo vào sẽ không thấy đơn của khách trước
        \App\Models\Order::where('table_id', $id)
            ->where('hidden_in_dashboard', false)
            ->update(['hidden_in_dashboard' => true]);

        return response()->json(['message' => 'Bàn đã được làm mới và ẩn đơn hàng cũ']);
    });
}
    public function updateStatus(Request $request, $id) {
    $table = Table::findOrFail($id);
    $table->update(['status' => $request->status]);
    return response()->json(['message' => 'Cập nhật thành công']);
}


}