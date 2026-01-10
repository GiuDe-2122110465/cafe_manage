<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\WorkController;
use App\Http\Controllers\Api\RatingController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- 1. GIAO DIỆN CÔNG KHAI ---
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/menu', [ProductController::class, 'index']);
Route::get('/tables/{id}', [TableController::class, 'show']); 
Route::post('/login', [AuthController::class, 'login'])->name('login');

// Khách đặt món & Thanh toán
Route::post('/checkout', [OrderController::class, 'checkout']);
Route::get('/confirm-payment', [OrderController::class, 'confirmPayment']); 
Route::get('/my-orders', [OrderController::class, 'getMyOrders']);
// --- 2. NHÓM YÊU CẦU ĐĂNG NHẬP (Sanctum) ---
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/submit-rating', [RatingController::class, 'store']);

    
    // Route gửi đánh giá (giả sử bạn đã có)
Route::get('/orders/{id}/invoice', [OrderController::class, 'exportInvoice']);

    Route::post('/submit-rating', [RatingController::class, 'store']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', fn (Request $request) => $request->user());
    Route::put('/my-profile', [UserController::class, 'updateMe']);

    // --- 2.1 DÀNH CHO NHÂN VIÊN (STAFF) ---
    Route::get('/active-orders', [OrderController::class, 'getActiveOrders']);
    Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus']);
    
    // Quản lý lịch làm việc cá nhân
    Route::get('/shifts', [WorkController::class, 'getShifts']);
    Route::get('/my-work-schedules', [WorkController::class, 'mySchedule']);
    Route::post('/work-schedules/bulk-register', [WorkController::class, 'bulkRegister']);

    // --- 2.2 DÀNH CHO QUẢN TRỊ (ADMIN) ---
    Route::prefix('admin')->group(function () {
        Route::get('/ratings', [RatingController::class, 'index']);
        Route::delete('/ratings/{id}', [RatingController::class, 'destroy']);

        
        // --- QUẢN LÝ ĐIỀU PHỐI LỊCH LÀM VIỆC (Page 2 sử dụng các dòng này) ---
       Route::get('/all-staff', [WorkController::class, 'getAllStaff']);
    Route::get('/registrations', [WorkController::class, 'getRegistrations']);
    Route::get('/get-finalized-schedule', [WorkController::class, 'getFinalizedSchedule']);
    Route::post('/finalize-schedule', [WorkController::class, 'finalizeSchedule']); 
    
    // BỔ SUNG: Route chốt lịch hàng loạt mà Page 2 đã viết nhưng Page 1 chưa có
    Route::post('/bulk-approve-schedules', [WorkController::class, 'bulkApprove']); 
        // --- QUẢN LÝ NHÂN SỰ ---
        Route::prefix('users')->group(function () {
            Route::get('/staff', [UserController::class, 'index']);
            Route::post('/staff', [UserController::class, 'store']);
            Route::put('/staff/{id}', [UserController::class, 'update']); 
            Route::delete('/staff/{id}', [UserController::class, 'destroy']);
        });

        // --- QUẢN LÝ ĐƠN HÀNG ---
        Route::prefix('orders')->group(function () {
            Route::get('/{id}/invoice', [OrderController::class, 'exportInvoice']);

            Route::get('/', [OrderController::class, 'index']);
            Route::delete('/{id}', [OrderController::class, 'destroy']);
            Route::post('/bulk-delete', [OrderController::class, 'bulkDelete']);
        });

        // --- QUẢN LÝ MÓN ĂN & DANH MỤC ---
        Route::prefix('products')->group(function () {
            Route::post('/', [ProductController::class, 'store']);
            Route::post('/{id}', [ProductController::class, 'update']);
            Route::delete('/{id}', [ProductController::class, 'destroy']);
        });

        Route::prefix('categories')->group(function () {
            Route::post('/', [CategoryController::class, 'store']);
            Route::put('/{id}', [CategoryController::class, 'update']);
            Route::delete('/{id}', [CategoryController::class, 'destroy']);
        });
        
        // --- QUẢN LÝ BÀN ---
        Route::prefix('tables')->group(function () {
            Route::get('/', [TableController::class, 'index']);
            Route::post('/', [TableController::class, 'store']);
            Route::delete('/{id}', [TableController::class, 'destroy']);
            Route::put('/{id}/status', [TableController::class, 'updateStatus']);
            Route::post('/{id}/reset', [TableController::class, 'resetStatus']);
        });
    });
});