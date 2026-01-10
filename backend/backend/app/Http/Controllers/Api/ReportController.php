<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function getSummary()
    {
        // 1. Doanh thu hôm nay
        $todayRevenue = Order::whereDate('created_at', Carbon::today())
            ->where('status', 'completed')
            ->sum('total_amount');

        // 2. Tổng số đơn hàng hôm nay
        $todayOrdersCount = Order::whereDate('created_at', Carbon::today())
            ->where('status', 'completed')
            ->count();

        // 3. Top 5 món bán chạy nhất
        $topProducts = OrderItem::select('product_id', DB::raw('SUM(quantity) as total_quantity'))
            ->with('product:id,name')
            ->groupBy('product_id')
            ->orderBy('total_quantity', 'desc')
            ->take(5)
            ->get();

        // 4. Doanh thu 7 ngày gần nhất (để vẽ biểu đồ đường)
        $last7Days = Order::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->where('status', 'completed')
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->groupBy('date')
            ->get();

        return response()->json([
            'today_revenue' => $todayRevenue,
            'today_orders' => $todayOrdersCount,
            'top_products' => $topProducts,
            'chart_data' => $last7Days
        ]);
    }
}