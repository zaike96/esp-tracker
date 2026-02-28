<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceDataController;
use App\Http\Controllers\TelegramController;

// --------------------
// Dashboard & Device
// --------------------
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::get('/dashboard', [DeviceDataController::class, 'dashboard'])->name('dashboard');
    Route::get('/device/latest-status', [DeviceDataController::class, 'latestStatus'])->name('device.latest-status');

    // Telegram manual actions
    Route::post('/telegram/store', [DeviceDataController::class, 'storeTelegram'])->name('telegram.store');
    Route::post('/telegram/send-last', [DeviceDataController::class, 'sendLastInfo'])->name('telegram.sendLast');
    Route::post('/telegram/send-current', [DeviceDataController::class, 'sendCurrentInfo'])->name('telegram.sendCurrent');
    Route::delete('/telegram/delete/{id}', [DeviceDataController::class, 'deleteTelegram'])->name('telegram.delete');
});

// --------------------
// Public Routes
// --------------------
Route::get('/', function () {
    return view('welcome');
});

// Telegram webhook (public, no auth)
Route::post('/telegram/webhook', [TelegramController::class, 'handleWebhook']);

// Device data API from ESP32
Route::post('/device-data', [DeviceDataController::class, 'store'])->name('device.store');