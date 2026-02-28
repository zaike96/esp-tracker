<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceDataController;

Route::post('/device-data', [DeviceDataController::class, 'store']);
