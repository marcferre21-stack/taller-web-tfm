<?php

use App\Http\Controllers\Api\AdminAppointmentController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// API pública (sense autenticació): serveis, disponibilitat i cita prèvia.
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/availability', [AvailabilityController::class, 'index']);

// Limitem les reserves per evitar abusos (10 peticions per minut i IP).
Route::post('/appointments', [AppointmentController::class, 'store'])
    ->middleware('throttle:10,1');

// Autenticació amb tokens (Laravel Sanctum). Límit de 5 intents per minut.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Panell d'administració: només per a usuaris amb rol d'administrador.
    Route::middleware(EnsureAdmin::class)->prefix('admin')->group(function () {
        Route::get('/appointments', [AdminAppointmentController::class, 'index']);
        Route::patch('/appointments/{appointment}', [AdminAppointmentController::class, 'update']);
    });
});
