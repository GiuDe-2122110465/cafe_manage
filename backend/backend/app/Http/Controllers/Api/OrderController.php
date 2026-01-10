<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;


class OrderController extends Controller
{
    
    // 1. Xuất hóa đơn PDF
    // Sửa hàm exportInvoice trong OrderController.php
public function exportInvoice(Request $request, $id)
{
    // Thêm with để tránh n-plus-1 query
    $order = Order::with(['table', 'items.product', 'user'])->findOrFail($id);
    
    $pdf = Pdf::loadView('invoices.order', compact('order'));

    // Quan trọng: Đặt tên file rõ ràng trong header
    $fileName = 'hoadon_' . $order->id . '.pdf';

    if ($request->query('view')) {
        return $pdf->stream($fileName);
    }

    return $pdf->download($fileName);
}

    // 2. Xử lý đặt món (Checkout)
    public function checkout(Request $request)
    {
        $request->validate([
            'table_id' => 'required|exists:tables,id',
            'items' => 'required|array|min:1',
            'payment_method' => 'required|in:cod,momo,vnpay'
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // Tạo đơn hàng mới
                $order = Order::create([
                    'user_id' => auth('sanctum')->id(),
                    'table_id' => $request->table_id,
                    'total_amount' => 0,
                    'status' => 'pending',
                    'payment_method' => $request->payment_method,
                    'payment_status' => 'unpaid',
                    'note' => $request->note ?? "Đặt món tại bàn " . $request->table_id,
                ]);

                // Lưu chi tiết món ăn và tính tổng tiền
                $total = 0;
                foreach ($request->items as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    OrderItem::create([
                        'order_id'   => $order->id,
                        'product_id' => $product->id,
                        'quantity'   => $item['quantity'],
                        'price'      => $product->price,
                    ]);
                    $total += $product->price * $item['quantity'];
                }
                $order->update(['total_amount' => $total]);

                // XỬ LÝ CHUYỂN HƯỚNG THANH TOÁN
                if ($request->payment_method === 'vnpay') {
                    return response()->json([
                        'paymentUrl' => $this->generateVnpayUrl($order),
                        'order_id'   => $order->id
                    ], 201);
                }

                if ($request->payment_method === 'momo') {
                    $momoRes = $this->generateMomoUrl($order);
                    if (isset($momoRes['payUrl'])) {
                        return response()->json([
                            'paymentUrl' => $momoRes['payUrl'], 
                            'order_id'   => $order->id
                        ], 201);
                    }
                    throw new \Exception("Không thể tạo liên kết thanh toán MoMo.");
                }

                // Nếu là COD
                return response()->json([
                    'message' => 'Đặt món thành công! Vui lòng thanh toán tại quầy.', 
                    'order_id' => $order->id
                ], 201);
            });
        } catch (\Exception $e) {
            Log::error("Checkout Error: " . $e->getMessage());
            return response()->json(['message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
        }
    }

    // 3. Logic VNPAY
    private function generateVnpayUrl($order)
    {
        $vnp_TmnCode = env('VNP_TMN_CODE');
        $vnp_HashSecret = env('VNP_HASH_SECRET');
        $vnp_Url = env('VNP_URL');
        $vnp_Returnurl = "http://localhost:5173/menu/table/{$order->table_id}/success";

        $vnp_TxnRef = $order->id . '_' . time(); 
        $vnp_OrderInfo = "Thanh toan don hang #" . $order->id;
        $vnp_Amount = $order->total_amount * 100;

        $inputData = [
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => request()->ip(),
            "vnp_Locale" => 'vn',
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => 'billpayment',
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef,
        ];

        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) { $hashdata .= '&' . urlencode($key) . "=" . urlencode($value); }
            else { $hashdata .= urlencode($key) . "=" . urlencode($value); $i = 1; }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }

        $vnp_Url = $vnp_Url . "?" . $query;
        $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);
        $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;

        return $vnp_Url;
    }

    // 4. Logic MOMO (Sandbox)
    private function generateMomoUrl($order)
    {
        $endpoint = "https://test-payment.momo.vn/v2/gateway/api/create";
        $partnerCode = 'MOMOBKUN20180529';
        $accessKey = 'klm05TvNBzhg7h7j';
        $secretKey = 'at67qH6mk8w5Y1nAyMoYKMWACiEi2bsa';
        
        $amount = (string)$order->total_amount;
        $orderId = $order->id . "T" . time();
        $requestId = (string)time();
        $redirectUrl = "http://localhost:5173/menu/table/{$order->table_id}/success";
        
        $rawHash = "accessKey=$accessKey&amount=$amount&extraData=&ipnUrl=$redirectUrl&orderId=$orderId&orderInfo=Momo&partnerCode=$partnerCode&redirectUrl=$redirectUrl&requestId=$requestId&requestType=payWithATM";
        $signature = hash_hmac("sha256", $rawHash, $secretKey);

        $data = [
            'partnerCode' => $partnerCode, 
            'requestId'   => $requestId,
            'amount'      => $amount, 
            'orderId'     => $orderId,
            'orderInfo'   => "Momo", 
            'redirectUrl' => $redirectUrl,
            'ipnUrl'      => $redirectUrl, 
            'lang'        => 'vi',
            'extraData'   => '', 
            'requestType' => "payWithATM",
            'signature'   => $signature
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);
        $result = curl_exec($ch);
        curl_close($ch);
        return json_decode($result, true);
    }

    // 5. Xác nhận thanh toán (Dùng chung)
    public function confirmPayment(Request $request)
    {
        // 1. Kiểm tra VNPay
        if ($request->has('vnp_ResponseCode')) {
            if ($request->vnp_ResponseCode == '00') {
                $orderId = explode('_', $request->vnp_TxnRef)[0];
                return $this->updateOrderPaid($orderId);
            }
        }

        // 2. Kiểm tra MoMo
        if ($request->has('resultCode')) {
            if ($request->resultCode == 0) {
                // MoMo orderId dạng: "15T1742968258"
                $orderId = explode('T', $request->orderId)[0];
                return $this->updateOrderPaid($orderId);
            }
        }

        return response()->json(['message' => 'Thanh toán không thành công hoặc đã bị hủy.'], 400);
    }

    // Hàm cập nhật trạng thái đơn hàng và bàn
    private function updateOrderPaid($orderId) 
    {
        $order = Order::find($orderId);
        if ($order && $order->payment_status !== 'paid') {
            $order->update([
                'status' => 'processing', 
                'payment_status' => 'paid'
            ]);
            // Cập nhật bàn thành "Đang ngồi"
            Table::where('id', $order->table_id)->update(['status' => 'occupied']);
            
            return response()->json(['message' => 'Thanh toán thành công và đơn hàng đã được xử lý.']);
        }
        return response()->json(['message' => 'Đơn hàng không tồn tại hoặc đã được thanh toán trước đó.'], 400);
    }
    /**
 * Lấy các đơn hàng chưa hoàn thành (Dành cho Staff)
 */
/**
 * Lấy lịch sử đơn hàng của User đang đăng nhập (Dành cho Khách)
 */
// Sửa tại Page 3: OrderController.php
// Sửa lại hàm getMyOrders trong OrderController.php
// app/Http/Controllers/Api/OrderController.php

public function getMyOrders(Request $request)
{
    $userId = auth('sanctum')->id();
    $tableId = $request->query('table_id');

    // Luôn bắt đầu với điều kiện đơn hàng chưa bị ẩn
    $query = Order::where('hidden_in_dashboard', false)->with(['items.product', 'table']);

    if ($tableId) {
        // Lọc theo bàn và trong ngày
        $query->where('table_id', $tableId)
              ->whereDate('created_at', now()->today());
    } 
    elseif ($userId) {
        $query->where('user_id', $userId);
    } 
    else {
        return response()->json([], 200);
    }

    return $query->orderBy('created_at', 'desc')
        ->get()
        ->map(function ($order) {
            $order->is_rated = \DB::table('staff_ratings')
                ->where('order_id', $order->id)
                ->exists();
            return $order;
        });
}
public function myOrders(Request $request) {
    $tableId = $request->query('table_id');
    
    return Order::where('table_id', $tableId)
        ->whereDate('created_at', now()->today()) // Chỉ lấy đơn trong ngày
        ->with(['items.product'])
        ->orderBy('created_at', 'desc')
        ->get();
}

public function getActiveOrders()
{
    return Order::with(['items.product', 'table'])
        ->where('hidden_in_dashboard', false) // Chỉ lấy những đơn chưa ẩn
        ->whereDate('created_at', today())
        ->orderBy('updated_at', 'desc')
        ->get();
}

    // Sửa hàm updateStatus để nhận thêm lệnh 'archive'
public function updateStatus(Request $request, $id)
{
    // Thêm 'archive' vào validation tạm thời
    $request->validate([
        'status' => 'required|in:pending,processing,completed,cancelled,archive'
    ]);

    $order = Order::findOrFail($id);

    if ($request->status === 'archive') {
        $order->hidden_in_dashboard = true;
        $order->save();
    } else {
        $order->status = $request->status;
        $order->save();
        // ... giữ nguyên logic cập nhật bàn của bạn ...
    }

    return response()->json(['status' => 'success']);
}
/**
 * Lấy toàn bộ lịch sử đơn hàng (Dành cho Admin)
 */
public function index()
{
    // Lấy tất cả các đơn hàng, kèm theo thông tin bàn
    // Sắp xếp theo ngày tạo mới nhất
    $orders = Order::with(['table'])
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json($orders);
}
// 1. Xóa một đơn hàng cụ thể
public function destroy($id)
{
    $order = Order::findOrFail($id);
    $order->delete(); // Xóa mềm hoặc xóa vĩnh viễn tùy cấu hình Model
    return response()->json(['message' => 'Đã xóa đơn hàng thành công']);
}

// 2. Xóa hàng loạt đơn hàng
public function bulkDelete(Request $request)
{
    $request->validate([
        'ids' => 'required|array',
        'ids.*' => 'exists:orders,id'
    ]);

    Order::whereIn('id', $request->ids)->delete();

    return response()->json(['message' => 'Đã xóa các đơn hàng đã chọn']);
}
}