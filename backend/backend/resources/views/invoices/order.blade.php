<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12px; line-height: 1.4; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .invoice-box { max-width: 300px; margin: auto; border: 1px solid #eee; padding: 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 5px 0; }
        .line { border-bottom: 1px dashed #000; margin: 10px 0; }
        .payment-info { font-size: 11px; margin-top: 5px; }
        .status-paid { color: #059669; font-weight: bold; } /* Màu xanh lá */
        .status-unpaid { color: #dc2626; font-weight: bold; } /* Màu đỏ */
    </style>
</head>
<body>
    <div class="invoice-box">
        <h2 class="text-center">CAFE GENIUS</h2>
        <div class="line"></div>
        
        <p><strong>Hóa đơn:</strong> #{{ $order->id }}</p>
        <p><strong>Bàn:</strong> {{ $order->table->table_number }}</p>
        <p><strong>Ngày:</strong> {{ $order->created_at->format('d/m/Y H:i') }}</p>
        
        <div class="line"></div>
        
        <table>
            @foreach($order->items as $item)
            <tr>
                <td>{{ $item->product->name }} <br> <small>x{{ $item->quantity }}</small></td>
                <td class="text-right">{{ number_format($item->price * $item->quantity) }}đ</td>
            </tr>
            @endforeach
        </table>
        
        <div class="line"></div>
        
        <p class="text-right" style="font-size: 14px;">
            <strong>Tổng cộng: {{ number_format($order->total_amount) }}đ</strong>
        </p>

        <div class="payment-info">
            <p>Phương thức: <strong>{{ strtoupper($order->payment_method) }}</strong></p>
            <p>Trạng thái: 
                @if($order->payment_status === 'paid')
                    <span class="status-paid">Đã thanh toán bằng {{ strtoupper($order->payment_method) }}</span>
                @else
                    <span class="status-unpaid">  ({{ strtoupper($order->payment_method) }})</span>
                @endif
            </p>
        </div>

        <div class="line"></div>
        <p class="text-center italic">Cảm ơn quý khách!</p>
        <p class="text-center" style="font-size: 9px;">Vui lòng kiểm tra kỹ hóa đơn trước khi rời quầy</p>
    </div>
</body>
</html>