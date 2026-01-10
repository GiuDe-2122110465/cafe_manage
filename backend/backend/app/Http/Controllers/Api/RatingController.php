<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\ProductRating;
use App\Models\StaffRating;
use Illuminate\Support\Facades\DB;

class RatingController extends Controller
{
    /**
     * Lưu đánh giá từ khách hàng
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'items_feedback' => 'required|array',
            'staff_feedback' => 'required|array',
        ]);

        return DB::transaction(function () use ($request) {
            $order = Order::findOrFail($request->order_id);

            // 1. Lưu đánh giá món ăn (ProductRating)
            foreach ($request->items_feedback as $item) {
                // Chỉ lưu nếu có điểm đánh giá
                if (isset($item['product_id']) && isset($item['rating']) && $item['rating'] > 0) {
                    ProductRating::create([
                        'order_id'   => $request->order_id,
                        'product_id' => $item['product_id'],
                        'rating'     => $item['rating'],
                        'comment'    => $item['comment'] ?? null,
                    ]);
                }
            }

            // 2. Lưu đánh giá dịch vụ/nhân viên (StaffRating)
            if (isset($request->staff_feedback['rating']) && $request->staff_feedback['rating'] > 0) {
                StaffRating::create([
                    'order_id' => $request->order_id,
                    'table_id' => $order->table_id, // Lấy table_id trực tiếp từ đơn hàng
                    'rating'   => $request->staff_feedback['rating'],
                    'comment'  => $request->staff_feedback['comment'] ?? null,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Cảm ơn bạn đã gửi đánh giá!'
            ]);
        });
    }

    /**
     * Lấy danh sách đánh giá cho Dashboard Admin
     */
    public function index()
    {
        // 1. Lấy đánh giá món ăn kèm thông tin sản phẩm và bàn
        $productRatings = ProductRating::with(['product', 'order.table'])->get()
            ->map(function ($item) {
                return [
                    'id' => 'p' . $item->id, // Tiền tố p để phân biệt Product
                    'type' => 'product',
                    'target' => $item->product->name ?? 'Món ăn đã xóa',
                    'table_name' => $item->order->table->name ?? 'Mang về',
                    'rating' => (int)$item->rating,
                    'comment' => $item->comment,
                    'customer_name' => $item->order->customer_name ?? 'Khách vãng lai',
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'), 
                ];
            });

        // 2. Lấy đánh giá phục vụ kèm thông tin bàn
        $staffRatings = StaffRating::with(['order.table'])->get()
            ->map(function ($item) {
                return [
                    'id' => 's' . $item->id, // Tiền tố s để phân biệt Service/Staff
                    'type' => 'service',
                    'target' => 'Dịch vụ phục vụ',
                    'table_name' => $item->order->table->name ?? 'N/A',
                    'rating' => (int)$item->rating,
                    'comment' => $item->comment,
                    'customer_name' => $item->order->customer_name ?? 'Khách vãng lai',
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'), 
                ];
            });

        // 3. Gộp 2 mảng, sắp xếp theo thời gian mới nhất và trả về
        $allRatings = $productRatings->concat($staffRatings)
            ->sortByDesc('created_at')
            ->values();

        return response()->json($allRatings);
    }

    /**
     * Xóa đánh giá dựa trên ID có tiền tố (p hoặc s)
     */
    public function destroy($id)
    {
        try {
            $prefix = substr($id, 0, 1);
            $realId = substr($id, 1);

            if ($prefix === 'p') {
                ProductRating::findOrFail($realId)->delete();
            } elseif ($prefix === 's') {
                StaffRating::findOrFail($realId)->delete();
            } else {
                return response()->json(['message' => 'Định dạng ID không hợp lệ.'], 400);
            }

            return response()->json(['message' => 'Đã xóa đánh giá thành công.']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Không tìm thấy đánh giá hoặc có lỗi xảy ra.'], 404);
        }
    }
}