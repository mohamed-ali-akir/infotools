<?php

/*
| Point de démarrage de l'application Laravel : déclare les fichiers de routes,
| les middlewares et la gestion des erreurs. Rarement modifié.
*/

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',        // portail (HTML, sessions)
        api: __DIR__.'/../routes/api.php',        // API (JSON, jetons)
        apiPrefix: 'api/v1',                       // versionnage : une future v2 n'imposera pas de changement à l'appli mobile
        commands: __DIR__.'/../routes/console.php', // commandes artisan
        health: '/up',                             // URL de supervision : répond 200 si l'appli tourne
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // En-têtes de sécurité HTTP sur toutes les réponses (portail et API)
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Les erreurs de l'API (403, 404, 422...) sont renvoyées en JSON, jamais en page HTML
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Messages d'erreur de l'API en français (les erreurs 422 de validation sont
        // déjà traduites par lang/fr/validation.php). Le portail web utilise, lui,
        // les pages resources/views/errors/*.blade.php.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Non authentifié : jeton absent ou invalide.'], 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $messages = [
                403 => 'Action non autorisée.',
                404 => 'Ressource introuvable.',
                405 => 'Méthode HTTP non autorisée pour cette adresse.',
                429 => 'Trop de requêtes : réessayez dans une minute.',
            ];
            if ($request->is('api/*') && isset($messages[$e->getStatusCode()])) {
                // on garde les en-têtes d'origine (ex. Retry-After pour le 429)
                return response()->json(['message' => $messages[$e->getStatusCode()]], $e->getStatusCode(), $e->getHeaders());
            }
        });
    })->create();
