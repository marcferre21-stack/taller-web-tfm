<?php

use App\Http\Controllers\Api\AdminAppointmentController;
use App\Http\Controllers\Api\AdminContactMessageController;
use App\Http\Controllers\Api\AdminCustomerController;
use App\Http\Controllers\Api\AdminQuoteController;
use App\Http\Controllers\Api\AdminServiceController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

// API pública (sense autenticació): serveis, disponibilitat i cita prèvia.
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/availability', [AvailabilityController::class, 'index']);

// Limitem les reserves per evitar abusos (10 peticions per minut i IP).
Route::post('/appointments', [AppointmentController::class, 'store'])
    ->middleware('throttle:10,1');

// Formulari de contacte: màxim 5 enviaments per minut i IP.
Route::post('/contact-messages', [ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1');

// Autenticació amb tokens (Laravel Sanctum). Límit de 5 intents per minut.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Panell del taller: personal (administrador i mecànic).
    Route::middleware(EnsureStaff::class)->prefix('admin')->group(function () {
        Route::get('/availability', [AvailabilityController::class, 'staff']);
        Route::get('/appointments', [AdminAppointmentController::class, 'index']);
        Route::post('/appointments', [AdminAppointmentController::class, 'store']);
        Route::patch('/appointments/{appointment}', [AdminAppointmentController::class, 'update']);
        Route::get('/customers', [AdminCustomerController::class, 'index']);
        Route::post('/customers', [AdminCustomerController::class, 'store']);
        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show']);

        // Pressupostos.
        Route::get('/quotes', [AdminQuoteController::class, 'index']);
        Route::post('/quotes', [AdminQuoteController::class, 'store']);
        Route::get('/quotes/{quote}', [AdminQuoteController::class, 'show']);
        Route::put('/quotes/{quote}', [AdminQuoteController::class, 'update']);
        Route::patch('/quotes/{quote}', [AdminQuoteController::class, 'updateStatus']);
        Route::delete('/quotes/{quote}', [AdminQuoteController::class, 'destroy']);

        // Formularis de contacte rebuts.
        Route::get('/contact-messages', [AdminContactMessageController::class, 'index']);
        Route::patch('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'update']);

        // Només l'administrador pot esborrar un client o un formulari (dret de supressió).
        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])
            ->middleware(EnsureAdmin::class);
        Route::delete('/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])
            ->middleware(EnsureAdmin::class);

        // Catàleg de serveis i comptes del personal: només l'administrador.
        Route::middleware(EnsureAdmin::class)->group(function () {
            Route::get('/services', [AdminServiceController::class, 'index']);
            Route::post('/services', [AdminServiceController::class, 'store']);
            Route::put('/services/{service}', [AdminServiceController::class, 'update']);
            Route::delete('/services/{service}', [AdminServiceController::class, 'destroy']);

            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::put('/users/{user}', [AdminUserController::class, 'update']);
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);
        });
    });
});
