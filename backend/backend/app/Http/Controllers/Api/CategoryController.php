<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category; // QUAN TRỌNG: Phải import Model
use Illuminate\Support\Str; // QUAN TRỌNG: Phải import thư viện Str để dùng slug

class CategoryController extends Controller
{
    // Lấy danh sách danh mục
    public function index() 
    {
        return response()->json(Category::all());
    }

    public function store(Request $request) 
    {
        $request->validate([
            'name' => 'required|unique:categories,name'
        ]);

        try {
            $category = Category::create([
                'name' => $request->name,
                'slug' => Str::slug($request->name)
            ]);
            
            return response()->json([
                'message' => 'Tạo danh mục thành công',
                'data' => $category
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Có lỗi xảy ra',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    // CategoryController.php

// Cập nhật danh mục
public function update(Request $request, $id)
{
    $category = Category::findOrFail($id);
    $request->validate([
        'name' => 'required|unique:categories,name,' . $id
    ]);

    $category->update([
        'name' => $request->name,
        'slug' => Str::slug($request->name)
    ]);

    return response()->json(['message' => 'Cập nhật thành công', 'data' => $category]);
}

// Xóa danh mục
public function destroy($id)
{
    $category = Category::findOrFail($id);
    $category->delete();
    return response()->json(['message' => 'Xóa thành công']);
}
}