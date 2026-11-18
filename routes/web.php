<?php

use App\Http\Controllers\Web\AppointmentController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\PortalController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/produits', [PortalController::class, 'products'])->name('products');
    Route::get('/clients/{client}/achats', [PortalController::class, 'purchases'])->name('clients.purchases');

    Route::resource('clients', ClientController::class)->except('show');
    Route::resource('rendez-vous', AppointmentController::class)
        ->parameters(['rendez-vous' => 'appointment'])
        ->names('appointments')
        ->except(['index', 'show']);
});
