<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\WorkSchedule;
use App\Models\User; // Thêm để dùng cho getAllStaff
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class WorkController extends Controller
{
    /**
     * DÀNH CHO NHÂN VIÊN
     */

    public function getShifts()
    {
        return response()->json(Shift::all());
    }

    public function bulkRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'schedules' => 'required|array|min:1',
            'schedules.*.work_date' => 'required',
            'schedules.*.shift_id'  => 'required', 
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $userId = auth()->id();
            DB::beginTransaction();
            foreach ($request->schedules as $item) {
                WorkSchedule::updateOrCreate(
                    [
                        'user_id'   => $userId,
                        'work_date' => $item['work_date'],
                        'shift_id'  => $item['shift_id'],
                    ],
                    ['status' => 'pending']
                );
            }
            DB::commit();
            return response()->json(['message' => 'Đăng ký thành công! Đang chờ quản lý duyệt.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Lỗi: ' . $e->getMessage()], 500);
        }
    }

    public function mySchedule(Request $request)
    {
        $startDate = $request->has('date') ? $request->date : now()->startOfWeek()->format('Y-m-d');
        $endDate = Carbon::parse($startDate)->addDays(6)->format('Y-m-d');

        $schedules = WorkSchedule::with('shift')
            ->where('user_id', auth()->id())
            ->whereBetween('work_date', [$startDate, $endDate])
            ->orderBy('work_date', 'asc')
            ->get();
            
        return response()->json($schedules);
    }

    /**
     * DÀNH CHO ADMIN
     */

    public function getAllStaff()
    {
        // Lấy danh sách nhân viên có role là staff
        $staff = User::where('role', 'staff')->select('id', 'name')->get();
        return response()->json($staff);
    }

    public function getRegistrations(Request $request)
    {
        $startDate = $request->query('date', now()->startOfWeek()->format('Y-m-d'));
        $endDate = Carbon::parse($startDate)->addDays(6)->format('Y-m-d');

        $registrations = WorkSchedule::with('user:id,name')
            ->whereBetween('work_date', [$startDate, $endDate])
            ->get(); 
        
        return response()->json($registrations);
    }

    public function getFinalizedSchedule(Request $request)
    {
        $startDate = $request->query('date', now()->startOfWeek()->format('Y-m-d'));
        $endDate = Carbon::parse($startDate)->addDays(6)->format('Y-m-d');

        $finalized = WorkSchedule::with('user:id,name')
            ->whereBetween('work_date', [$startDate, $endDate])
            ->where('status', 'approved') 
            ->get();
            
        return response()->json($finalized);
    }

    public function finalizeSchedule(Request $request)
    {
        $request->validate([
            'schedules' => 'required|array',
            'week_start' => 'required|date'
        ]);

        try {
            DB::beginTransaction();

            foreach ($request->schedules as $item) {
                // Chỉ sử dụng WorkSchedule, bỏ Registration
                WorkSchedule::updateOrCreate(
                    [
                        'user_id'   => $item['user_id'], 
                        'work_date' => $item['work_date'], 
                        'shift_id'  => $item['shift_id']
                    ],
                    ['status' => 'approved']
                );
            }

            DB::commit();
            return response()->json(['message' => 'Đã chốt lịch thành công']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // Các hàm phụ trợ khác nếu cần
    public function approveShift(Request $request, $id)
    {
        $schedule = WorkSchedule::findOrFail($id);
        $schedule->update(['status' => $request->status]);
        return response()->json(['message' => 'Thành công']);
    }
}