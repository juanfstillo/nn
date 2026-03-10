<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\ReadyController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);
Route::get('/ready', ReadyController::class);
