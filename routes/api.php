<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
// في routes/api.php أضف:
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/payment/gateways', [PaymentController::class, 'gateways']);
    Route::post('/payment/{order}/process', [PaymentController::class, 'process']);
    Route::get('/transactions', [PaymentController::class, 'transactions']);
});
