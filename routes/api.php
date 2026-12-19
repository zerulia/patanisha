<?php

use App\Http\Controllers\SmsController;
use App\Http\Middleware\CheckDeviceKey;
use Illuminate\Support\Facades\Route;

Route::post('/sms', SmsController::class)
    ->middleware(['throttle:60,1', CheckDeviceKey::class])
    ->name('sms.receive');
