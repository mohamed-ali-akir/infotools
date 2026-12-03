<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuditLogger;
use App\Services\CommercialAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Connexion / déconnexion de l'API (utilisée par l'application mobile).
 * L'API ne garde pas de session : après le login, le client envoie un JETON (token Sanctum)
 * dans l'en-tête de chaque requête : « Authorization: Bearer <token> ».
 */
class AuthController extends Controller
{
    /**
     * POST /api/v1/login {username, password} → {token, user}
     * Les paramètres typés (LoginRequest, CommercialAuthService) sont fournis par Laravel :
     * la requête est déjà validée quand on arrive ici.
     */
    public function login(LoginRequest $request, CommercialAuthService $auth): JsonResponse
    {
        $user = $auth->attempt($request->validated('username'), $request->validated('password'));

        if (! $user) {
            // 401 Unauthorized ; message volontairement vague (on ne dit pas si c'est
            // l'identifiant ou le mot de passe qui est faux)
            return response()->json(['message' => 'Identifiants invalides ou accès réservé aux commerciaux.'], 401);
        }

        return response()->json([
            // createToken crée un jeton en base (table personal_access_tokens) ;
            // plainTextToken est la valeur à renvoyer au client (affichée une seule fois)
            'token' => $user->createToken('api')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    /** GET /api/v1/me → l'utilisateur à qui appartient le jeton */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * POST /api/v1/logout → supprime le jeton utilisé pour cette requête : il ne fonctionne plus.
     * Les jetons des autres appareils du commercial restent valides (déconnexion de CET appareil).
     */
    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $audit->log('LOGOUT', userId: $request->user()->id);
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }
}
