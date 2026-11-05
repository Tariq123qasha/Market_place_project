<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Agent\{
    DashboardController, TaskController, PODController,
    ShiftController, ProfileController, WalletController,
    PerformanceController, NotificationController,
    IncidentController, SupportController,
};

// ═══════════════════════════════════════════════════════════════
// Dashboard
// ═══════════════════════════════════════════════════════════════
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/status', [DashboardController::class, 'updateStatus'])->name('status.update');
Route::post('/ping', [DashboardController::class, 'pingLocation'])->name('ping');
// ═══════════════════════════════════════════════════════════════
// 📍 Agent Address (حفظ عنوان المندوب)
// ═══════════════════════════════════════════════════════════════
Route::post('/address/save', [DashboardController::class, 'saveAddress'])
    ->name('address.save');

// ═══════════════════════════════════════════════════════════════
// Tasks
// ═══════════════════════════════════════════════════════════════
Route::prefix('tasks')->name('tasks.')->group(function () {
    Route::get('/', [TaskController::class, 'index'])->name('index');
    Route::get('/available', [TaskController::class, 'available'])->name('available');
    Route::get('/{task}', [TaskController::class, 'show'])->name('show');

    Route::post('/{task}/accept', [TaskController::class, 'accept'])->name('accept');
    Route::post('/{task}/reject', [TaskController::class, 'reject'])->name('reject');
    Route::post('/{task}/self-assign', [TaskController::class, 'selfAssign'])->name('self-assign');
    Route::post('/{task}/status', [TaskController::class, 'updateStatus'])->name('update-status');
    Route::post('/{task}/pickup', [TaskController::class, 'confirmPickup'])->name('pickup');
    Route::post('/{task}/arrive', [TaskController::class, 'arriveAtCustomer'])->name('arrive');
    Route::post('/{task}/attempts', [TaskController::class, 'recordAttempt'])->name('attempts.store');
    Route::post('/{task}/postpone', [TaskController::class, 'postpone'])->name('postpone');
    Route::post('/{task}/rto', [TaskController::class, 'initiateRto'])->name('rto');
});

// ═══════════════════════════════════════════════════════════════
// POD
// ═══════════════════════════════════════════════════════════════
Route::prefix('tasks/{task}/pod')->name('pod.')->group(function () {
    Route::get('/', [PODController::class, 'show'])->name('show');
    Route::post('/signature', [PODController::class, 'submitSignature'])->name('signature');
    Route::post('/photos', [PODController::class, 'submitPhotos'])->name('photos');
    Route::post('/otp/send', [PODController::class, 'sendOtp'])->name('otp.send');
    Route::post('/otp/verify', [PODController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('/complete', [PODController::class, 'complete'])->name('complete');
});

// ═══════════════════════════════════════════════════════════════
// Shifts
// ═══════════════════════════════════════════════════════════════
Route::prefix('shifts')->name('shifts.')->group(function () {
    Route::get('/', [ShiftController::class, 'index'])->name('index');
    Route::post('/check-in', [ShiftController::class, 'checkIn'])->name('check-in');
    Route::post('/check-out', [ShiftController::class, 'checkOut'])->name('check-out');
    Route::post('/break', [ShiftController::class, 'toggleBreak'])->name('break');
});

// ═══════════════════════════════════════════════════════════════
// Wallet
// ═══════════════════════════════════════════════════════════════
Route::prefix('wallet')->name('wallet.')->group(function () {
    Route::get('/', [WalletController::class, 'index'])->name('index');
    Route::post('/withdraw', [WalletController::class, 'withdraw'])->name('withdraw');
});

// ═══════════════════════════════════════════════════════════════
// Performance
// ═══════════════════════════════════════════════════════════════
Route::get('/performance', [PerformanceController::class, 'index'])->name('performance.index');

// ═══════════════════════════════════════════════════════════════
// Notifications
// ═══════════════════════════════════════════════════════════════
Route::prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all');
});

// ═══════════════════════════════════════════════════════════════
// Incidents
// ═══════════════════════════════════════════════════════════════
Route::prefix('incidents')->name('incidents.')->group(function () {
    Route::get('/', [IncidentController::class, 'index'])->name('index');
    Route::post('/', [IncidentController::class, 'store'])->name('store');
});

// ═══════════════════════════════════════════════════════════════
// Support
// ═══════════════════════════════════════════════════════════════
Route::prefix('support')->name('support.')->group(function () {
    Route::get('/', [SupportController::class, 'index'])->name('index');
    Route::post('/', [SupportController::class, 'store'])->name('store');
});

// ═══════════════════════════════════════════════════════════════
// Profile
// ═══════════════════════════════════════════════════════════════
Route::prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
    Route::post('/documents', [ProfileController::class, 'uploadDocument'])->name('documents.upload');
});