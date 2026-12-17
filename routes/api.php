<?php

use App\Http\Controllers\MidtransNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/payment-gateway/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');
