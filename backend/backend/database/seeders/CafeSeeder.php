<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Hash;

class CafeSeeder extends Seeder
{
    public function run()
    {
        // 1. Tạo User (Giữ nguyên)
        // 1. Tạo Tài khoản Admin
User::create([
    'username' => 'admin',         // Dùng để đăng nhập
    'name'     => 'Quản lý Admin',  // Dùng để hiển thị
    'email'    => 'admin@gmail.com',
    'password' => Hash::make('123456'),
    'role'     => User::ROLE_ADMIN,
]);

// 2. Tạo Tài khoản Nhân viên
User::create([
    'username' => 'staff01',       // Dùng để đăng nhập
    'name'     => 'Nhân viên A',    // Dùng để hiển thị
    'email'    => 'staff@gmail.com',
    'password' => Hash::make('123456'),
    'role'     => User::ROLE_STAFF,
]);

        // 2. Tạo Danh mục & 3. Sản phẩm (Giữ nguyên)
        $coffee = Category::create(['name' => 'Cà phê', 'slug' => 'ca-phe']);
        $tea = Category::create(['name' => 'Trà trái cây', 'slug' => 'tra-trai-cay']);

        $p1 = Product::create([
            'category_id' => $coffee->id,
            'name' => 'Bạc xỉu',
            'price' => 29000,
            'description' => 'Cà phê sữa nhiều sữa',
            'is_available' => true
        ]);

        $p2 = Product::create([
            'category_id' => $tea->id,
            'name' => 'Trà đào cam sả',
            'price' => 35000,
            'description' => 'Trà đào thơm ngon',
            'is_available' => true
        ]);

        // 4. Tạo Bàn (ĐÃ CẬP NHẬT: Thêm cột number)
        for ($i = 1; $i <= 10; $i++) {
            Table::create([
                'number' => $i, // Khớp với migration
                'table_number' => 'Bàn ' . str_pad($i, 2, '0', STR_PAD_LEFT),
                'status' => 'empty',
                'last_activity' => null
            ]);
        }

        // 5. Tạo 50 đơn hàng (ĐÃ CẬP NHẬT: Thêm cột hidden_in_dashboard)
        for ($i = 0; $i < 50; $i++) {
            $order = Order::create([
                'table_id' => rand(1, 10),
                'total_amount' => 0,
                'status' => 'completed',
                'payment_status' => 'paid',
                'hidden_in_dashboard' => false, // Cập nhật để tránh lỗi SQL
                'created_at' => now()->subDays(rand(0, 7))->subHours(rand(1, 23)),
            ]);

            $qty = rand(1, 5);
            $product = rand(1, 2) == 1 ? $p1 : $p2;

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $qty,
                'price' => $product->price
            ]);

            $order->update(['total_amount' => $product->price * $qty]);
        }
    }
}