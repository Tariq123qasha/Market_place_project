<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Support\TicketController as SupportTicketController;

// ✅ المسار الرئيسي للوحة الدعم (يستخدم الكنترولر ويمرر $tickets)
Route::get('/', [SupportTicketController::class, 'dashboard'])->name('dashboard');

// ✅ مسار بديل بنفس الاسم (اختياري، لكن الأفضل توحيده)
// Route::get('/dashboard', [SupportTicketController::class, 'dashboard'])->name('dashboard.alt');

Route::get('/tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
Route::get('/tickets/{ticket}', [SupportTicketController::class, 'show'])->name('tickets.show');
Route::post('/tickets/{ticket}/assign-me', [SupportTicketController::class, 'assignToMe'])->name('tickets.assign-me');
Route::post('/tickets/{ticket}/reassign', [SupportTicketController::class, 'reassign'])->name('tickets.reassign');
Route::post('/tickets/{ticket}/status', [SupportTicketController::class, 'changeStatus'])->name('tickets.change-status');
Route::post('/tickets/{ticket}/priority', [SupportTicketController::class, 'changePriority'])->name('tickets.change-priority');
Route::post('/tickets/{ticket}/department', [SupportTicketController::class, 'changeDepartment'])->name('tickets.change-department');
Route::post('/tickets/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('tickets.reply');
Route::post('/tickets/{ticket}/escalate', [SupportTicketController::class, 'escalate'])->name('tickets.escalate');