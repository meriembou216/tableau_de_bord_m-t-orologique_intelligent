<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatBotController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

// ── Publiques (10 req/min par IP) ─────────────────────────────────────────────
Route::middleware('throttle:auth')->prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
});

// ── Authentifiées (120 req/min) ───────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me',      [AuthController::class, 'me']);
    });

    Route::prefix('profile')->group(function () {
        Route::put('/',        [ProfileController::class, 'update']);
        Route::put('password', [ProfileController::class, 'changePassword']);
    });

    // Météo (30 req/min séparé pour éviter l'abus API externe)
    Route::middleware('throttle:weather')->prefix('weather')->group(function () {
        Route::get('current',  [WeatherController::class, 'current']);
        Route::get('forecast', [WeatherController::class, 'forecast']);
        Route::get('history',  [WeatherController::class, 'history']);
    });

    Route::get('locations/search', [LocationController::class, 'search']);
    Route::post('chatbot',         [ChatBotController::class,  'reply']);

    Route::middleware('throttle:weather')
         ->get('export/csv', [ExportController::class, 'csv']);

    // ── Gestionnaire ──────────────────────────────────────────────────────────
    Route::middleware('role:gestionnaire')->prefix('admin')->group(function () {
        Route::get('stats',                 [AdminController::class, 'stats']);
        Route::get('users',                 [AdminController::class, 'users']);
        Route::patch('users/{user}/toggle', [AdminController::class, 'toggleUser']);
    });
});
