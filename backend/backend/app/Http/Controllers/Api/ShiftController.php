<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ShiftController extends Controller
{
    /**
     * 1. Lấy danh sách các ca làm việc (Sáng, Chiều, Tối)
     */
    public function getShifts()
    {
        return response()->json(Shift::all());
    }

    /**
     * 2. Lấy lịch trực cá nhân của nhân viên đang đăng nhập
     * API này dùng cho `axiosClient.get('/my-work-schedules')` ở Page 1
     */
    public function getMySchedules()
    {
        $userId = auth()->id();
        $schedules = WorkSchedule::where('user_id', $userId)
            ->where('work_date', '>=', now()->startOfWeek()) // Lấy từ đầu tuần này
            ->get();

        return response()->json($schedules);
    }

    /**
     * 3. Đăng ký hàng loạt (Phát triển dựa trên logic Page 1)
     */
    public function bulkRegister(Request $request)
    {
        // Kiểm tra cấu trúc dữ liệu gửi lên
        $validator = Validator::make($request->all(), [
            'schedules' => 'required|array|min:1',
            'schedules.*.work_date' => 'required|date|after_or_equal:today',
            'schedules.*.shift_id'  => 'required|exists:shifts,id',
        ], [
            'schedules.*.work_date.after_or_equal' => 'Không thể đăng ký ca làm cho những ngày đã qua.',
            'schedules.*.shift_id.exists' => 'Ca làm việc không hợp lệ.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validator->errors()
            ], 422);
        }

        $userId = auth()->id();

        try {
            // Sử dụng Transaction để đảm bảo nếu 1 ca lỗi thì không lưu ca nào cả
            DB::beginTransaction();

            foreach ($request->schedules as $item) {
                // updateOrCreate giúp tránh trùng lặp: 
                // Nếu User + Ngày + Ca đã tồn tại thì chỉ cập nhật trạng thái về pending
                WorkSchedule::updateOrCreate(
                    [
                        'user_id'   => $userId,
                        'work_date' => $item['work_date'],
                        'shift_id'  => $item['shift_id'],
                    ],
                    [
                        'status' => 'pending' // Luôn reset về chờ duyệt khi đăng ký lại
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Đăng ký thành công! Đang chờ Admin duyệt.'
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Có lỗi xảy ra khi lưu lịch trực: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 4. Admin xem danh sách tất cả yêu cầu (Có kèm phân trang)
     */
    public function getAllRegistrations()
    {
        $registrations = WorkSchedule::with(['user', 'shift'])
            ->orderBy('work_date', 'desc')
            ->paginate(20);

        return response()->json($registrations);
    }

    /**
     * 5. Admin duyệt hoặc từ chối ca làm
     */
    public function approveShift(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);
        
        $schedule = WorkSchedule::findOrFail($id);
        $schedule->update(['status' => $request->status]);

        $statusText = $request->status == 'approved' ? 'duyệt' : 'từ chối';
        return response()->json(['message' => "Đã $statusText ca làm việc của nhân viên!"]);
    }
}