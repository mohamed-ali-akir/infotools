<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuditLogger;
use App\Services\CommercialAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, CommercialAuthService $auth): JsonResponse
    {
        $user = $auth->attempt($request->validated('username'), $request->validated('password'));

        if (! $user) {
            return response()->json(['message' => 'Identifiants invalides ou accès réservé aux commerciaux.'], 401);
        }

        return response()->json([
            'token' => $user->createToken('api')->plainTextToken,
            'user' => $user,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $audit->log('LOGOUT', userId: $request->user()->id);
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Déconnecté.']);
    }
}
