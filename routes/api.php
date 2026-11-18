<?php

/*
| ROUTES API (JSON), pour l'application mobile ou d'autres programmes.
| Laravel ajoute automatiquement le préfixe /api/v1 (voir bootstrap/app.php) :
| '/login' ci-dessous = /api/v1/login.
| Pas de session ni de cookie : l'appelant s'authentifie avec un jeton (Sanctum)
| envoyé dans l'en-tête « Authorization: Bearer <token> ».
*/

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Seule route publique : on y obtient le jeton. Limitée à 5 essais par minute.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// auth:sanctum = jeton obligatoire (sinon 401) ; throttle:api = 60 requêtes / minute
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/products', [ProductController::class, 'index']);

    // apiResource = 5 routes : index (GET liste), store (POST), show (GET un), update (PUT), destroy (DELETE).
    // Noms préfixés « api. » pour ne pas écraser les routes web du même nom (clients.index...).
    Route::apiResource('clients', ClientController::class)->names('api.clients');
    Route::get('/clients/{client}/purchases', [ClientController::class, 'purchases']);

    Route::apiResource('appointments', AppointmentController::class)->names('api.appointments');
});
