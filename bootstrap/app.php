<?php

/*
| Point de démarrage de l'application Laravel : déclare les fichiers de routes,
| les middlewares et la gestion des erreurs. Rarement modifié.
*/

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',        // portail (HTML, sessions)
        api: __DIR__.'/../routes/api.php',        // API (JSON, jetons), préfixe /api
        commands: __DIR__.'/../routes/console.php', // commandes artisan
        health: '/up',                             // URL de supervision : répond 200 si l'appli tourne
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Les erreurs de l'API (403, 404, 422...) sont renvoyées en JSON, jamais en page HTML
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
