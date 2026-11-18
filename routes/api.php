<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/products', [ProductController::class, 'index']);

    // index, store, show, update, destroy (noms préfixés « api. » pour ne pas écraser les routes web)
    Route::apiResource('clients', ClientController::class)->names('api.clients');
    Route::get('/clients/{client}/purchases', [ClientController::class, 'purchases']);

    Route::apiResource('appointments', AppointmentController::class)->names('api.appointments');
});
