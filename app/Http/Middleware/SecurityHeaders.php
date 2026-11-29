<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * MIDDLEWARE appliqué à TOUTES les réponses (déclaré dans bootstrap/app.php) :
 * ajoute des en-têtes HTTP qui demandent au navigateur de bloquer des attaques courantes.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request); // on laisse d'abord l'application produire la réponse

        $response->headers->set('X-Frame-Options', 'DENY');                 // pas d'affichage dans une iframe (clickjacking)
        $response->headers->set('X-Content-Type-Options', 'nosniff');       // le navigateur ne devine pas le type des fichiers
        $response->headers->set('Referrer-Policy', 'same-origin');          // les URL internes ne fuient pas vers d'autres sites
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // CSP : seuls les scripts venant du site sont exécutés → un script injecté (XSS) est bloqué.
        // Désactivée en mode debug, car la page d'erreur de développement de Laravel utilise des scripts intégrés.
        if (! config('app.debug')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; "
                ."style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'; "
                ."frame-ancestors 'none'; base-uri 'self'");
        }

        // HTTPS : le navigateur refusera ensuite toute connexion en clair pendant un an,
        // sur ce nom de domaine et ses sous-domaines
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
