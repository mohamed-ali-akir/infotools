<?php

/*
| ROUTES WEB (portail, pages HTML) : associent une URL + une méthode HTTP à une méthode
| de contrôleur. Exemple : GET /produits → PortalController::products().
| Commande utile pour voir toutes les routes : php artisan route:list
|
| Méthodes HTTP : GET = afficher, POST = créer/envoyer, PUT = modifier, DELETE = supprimer.
| ->name('...') donne un nom à la route, utilisé dans le code : route('dashboard') → /dashboard
*/

use App\Http\Controllers\Web\AppointmentController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\PortalController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// MIDDLEWARE = filtre exécuté avant le contrôleur.
// « guest » : réservé aux visiteurs NON connectés (un connecté est renvoyé à l'accueil).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    // throttle:login = 5 essais par minute (défini dans AppServiceProvider)
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

// « auth » : réservé aux utilisateurs connectés (sinon redirection vers /login)
// throttle:web = 120 pages par minute et par utilisateur (défini dans AppServiceProvider)
Route::middleware(['auth', 'throttle:web'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/produits', [PortalController::class, 'products'])->name('products');
    // {client} = paramètre : Laravel charge le Client correspondant à l'id (404 s'il n'existe pas)
    Route::get('/clients/{client}/achats', [PortalController::class, 'purchases'])->name('clients.purchases');

    // Route::resource crée d'un coup les 7 routes CRUD classiques (index, create, store,
    // show, edit, update, destroy) ; except('show') retire celle dont on n'a pas besoin.
    Route::resource('clients', ClientController::class)->except('show');

    // Mêmes routes CRUD pour les RDV, avec une URL en français (/rendez-vous/...),
    // un paramètre nommé {appointment} et des noms de routes appointments.*
    Route::resource('rendez-vous', AppointmentController::class)
        ->parameters(['rendez-vous' => 'appointment'])
        ->names('appointments')
        ->except('show'); // index = historique des RDV passés
});
