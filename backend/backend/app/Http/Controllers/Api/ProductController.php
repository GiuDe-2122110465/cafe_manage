<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        // Lấy tất cả món ăn kèm theo tên danh mục
        $products = Product::with('category')->where('is_available', true)->get();
        return response()->json($products);
    }
    public function store(Request $request)
{
    $request->validate([
        'category_id' => 'required|exists:categories,id',
        'name' => 'required|string|max:255',
        'price' => 'required|numeric|min:0',
        'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
    ]);

    $data = $request->all();

    // Xử lý upload ảnh nếu có
    if ($request->hasFile('image')) {
        $data['image'] = $request->file('image')->store('products', 'public');
    }

    $product = Product::create($data);
    return response()->json(['message' => 'Đã thêm món mới!', 'product' => $product], 201);
}

// 2. Cập nhật thông tin món
public function update(Request $request, $id)
{
    $product = Product::findOrFail($id);
    
    // Chỉ lấy các trường có dữ liệu gửi lên
    $data = $request->only(['name', 'price', 'category_id', 'description']);

    if ($request->hasFile('image')) {
        // Xóa ảnh cũ
        if ($product->image) {
            \Storage::disk('public')->delete($product->image);
        }
        $data['image'] = $request->file('image')->store('products', 'public');
    }

    $product->update($data);
    return response()->json(['message' => 'Cập nhật thành công!']);
}

// 3. Xóa món (hoặc ẩn món)
public function destroy($id)
{
    try {
        $product = Product::findOrFail($id);

        // 1. Xóa tất cả các dòng trong bảng order_items có chứa sản phẩm này
        // Việc này giúp tránh lỗi "Foreign key constraint fails"
        \DB::table('order_items')->where('product_id', $id)->delete();

        // 2. Xóa file ảnh vật lý để sạch bộ nhớ
        if ($product->image) {
            \Storage::disk('public')->delete($product->image);
        }

        // 3. Xóa sản phẩm
        $product->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Đã xóa vĩnh viễn sản phẩm và các dữ liệu liên quan.'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Lỗi: ' . $e->getMessage()
        ], 500);
    }
}
}