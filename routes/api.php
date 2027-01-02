<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\BookingController;
use Illuminate\Support\Facades\Route;


// --- 1. مسارات عامة (Public Routes) ---
// متاحة للجميع ولا تحتاج لتسجيل دخول
Route::post('/register', [AuthController::class, 'register']); // تسجيل مستخدم جديد
Route::post('/login', [AuthController::class, 'login']);       // تسجيل الدخول
Route::get('/get/events', [EventController::class, 'index']);  // عرض الفعاليات (مطلب API)
Route::get('/events/{id}/seats', [EventController::class, 'showSeats']); // عرض المقاعد


// --- 2. مسارات محمية (Protected Routes - Sanctum) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // أ. ملف المستخدم (متاح لأي مستخدم مسجل)
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ب. عمليات الحجز (متاحة لأي مستخدم مسجل)
    Route::get('/my-bookings', [BookingController::class, 'index']);
    Route::post('/post/bookings', [BookingController::class, 'store']); 

  
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/bookings', [AdminController::class, 'allBookings']); 
        Route::post('/events', [AdminController::class, 'store']);  
        Route::put('/events/{id}', [AdminController::class, 'update']);  
        Route::delete('/events/{id}', [AdminController::class, 'destroy']);
    });
});