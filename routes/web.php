<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ManualAttendanceController;
use App\Http\Controllers\RejectionController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::post('/groups/{group}/students', [GroupController::class, 'enroll'])->name('groups.enroll');
    Route::delete('/groups/{group}/students/{student}', [GroupController::class, 'unenroll'])->name('groups.unenroll');
    Route::get('/groups/{group}/history', [HistoryController::class, 'index'])->name('groups.history');
    Route::get('/groups/{group}/export.csv', [HistoryController::class, 'export'])->name('groups.export');

    Route::post('/groups/{group}/sessions', [SessionController::class, 'open'])->name('sessions.open');
    Route::get('/sessions/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{session}/close', [SessionController::class, 'close'])->name('sessions.close');
    Route::get('/sessions/{session}/token.json', [SessionController::class, 'token'])->name('sessions.token');
    Route::get('/sessions/{session}/status.json', [SessionController::class, 'status'])->name('sessions.status');
    Route::post('/sessions/{session}/attendance', [ManualAttendanceController::class, 'store'])->name('sessions.attendance');

    Route::get('/scan/{token}', [ScanController::class, 'checkin'])->name('scan.checkin');
    Route::post('/sessions/{session}/scan', [ScanController::class, 'checkinForSession'])->name('sessions.scan');

    Route::get('/rejections', [RejectionController::class, 'index'])->name('rejections.index');
});
