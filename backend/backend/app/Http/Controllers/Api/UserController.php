<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule; // Thêm dòng này ở trên đầu file
class UserController extends Controller
{
    /**
     * Lấy danh sách nhân viên (Staff)
     */
   public function index()
{
    // Lấy tất cả người dùng hệ thống
    return User::orderBy('role', 'asc')
               ->orderBy('created_at', 'desc')
               ->get();
}

    /**
     * Thêm nhân viên mới (Hỗ trợ cấp nhanh)
     */
   public function update(Request $request, $id)
{
    $user = User::findOrFail($id);

    $data = $request->validate([
        'name'     => 'required|string|max:255',
        'role'     => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_CASHIER])],
        'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
        'email'    => ['nullable', 'email', Rule::unique('users')->ignore($user->id)],
        'phone'    => 'nullable|string|max:20',
        'password' => 'nullable|min:6',
    ]);

    // KIỂM TRA RÀNG BUỘC: Không được để một Role nào đó về 0 người
    if ($user->role !== $data['role']) {
        $countCurrentRole = User::where('role', $user->role)->count();
        if ($countCurrentRole <= 1) {
            return response()->json([
                'message' => "Không thể đổi vai trò. Hệ thống phải có ít nhất 1 người dùng vai trò: {$user->role}"
            ], 422);
        }
    }

    $updateData = [
        'name'     => $data['name'],
        'username' => $data['username'],
        'email'    => $data['email'],
        'phone'    => $data['phone'],
        'role'     => $data['role'],
    ];

    if (!empty($data['password'])) {
        $updateData['password'] = Hash::make($data['password']);
    }

    $user->update($updateData);

    return response()->json(['message' => 'Cập nhật thành công!', 'user' => $user]);
}
    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'name'     => 'required|string|max:255',
            'password' => 'required|min:6',
            // CẬP NHẬT: Cho phép email và phone được phép null (trống)
            'email'    => 'nullable|email|unique:users,email',
            'phone'    => 'nullable|string|max:20',
        ]);

        $user = User::create([
            'username' => $data['username'],
            'name'     => $data['name'],
            'email'    => $data['email'] ?? null, // Nếu trống sẽ lưu null
            'phone'    => $data['phone'] ?? null, // Nếu trống sẽ lưu null
            'password' => Hash::make($data['password']),
            'role'     => User::ROLE_STAFF,
        ]);

        return response()->json([
            'message' => 'Cấp tài khoản nhân viên thành công!',
            'user'    => $user
        ], 201);
    }

    /**
     * Xóa nhân viên
     */
   public function destroy($id)
{
    $user = User::findOrFail($id);
    
    // Ràng buộc khi xóa: Không xóa người cuối cùng của một Role
    $countCurrentRole = User::where('role', $user->role)->count();
    if ($countCurrentRole <= 1) {
        return response()->json(['message' => "Không thể xóa. Đây là nhân sự cuối cùng của vai trò: {$user->role}"], 422);
    }

    $user->delete();
    return response()->json(['message' => 'Đã xóa người dùng thành công']);
}
    public function updateMe(Request $request)
{
    $user = auth()->user(); // Lấy đúng nhân viên đang đăng nhập

    $data = $request->validate([
        'name'     => 'required|string|max:255',
        'username' => [
            'required', 'string', 'max:50',
            \Illuminate\Validation\Rule::unique('users')->ignore($user->id),
        ],
        'email'    => ['nullable', 'email', \Illuminate\Validation\Rule::unique('users')->ignore($user->id)],
        'phone'    => 'nullable|string|max:20',
        'password' => 'nullable|min:6', 
    ]);

    $updateData = [
        'name'     => $data['name'],
        'username' => $data['username'],
        'email'    => $data['email'],
        'phone'    => $data['phone'],
    ];

    if (!empty($data['password'])) {
        $updateData['password'] = \Illuminate\Support\Facades\Hash::make($data['password']);
    }

    $user->update($updateData);

    return response()->json(['message' => 'Cập nhật thành công!', 'user' => $user]);
}
}