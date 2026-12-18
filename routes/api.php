<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CheckoutController;

Route::post('/midtrans/notifications', [CheckoutController::class, 'notifyMidtrans'])
    ->name('midtrans.notifications');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
