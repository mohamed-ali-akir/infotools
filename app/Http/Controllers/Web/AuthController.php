<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuditLogger;
use App\Services\CommercialAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Connexion / déconnexion du portail web.
 * Contrairement à l'API (jeton), le portail utilise une SESSION : après la connexion,
 * un cookie identifie le navigateur et Laravel sait qui est connecté à chaque page.
 */
class AuthController extends Controller
{
    /** GET /login → affiche le formulaire (resources/views/login.blade.php) */
    public function show(): View
    {
        return view('login');
    }

    /** POST /login → vérifie sur l'AD puis ouvre la session */
    public function login(LoginRequest $request, CommercialAuthService $auth): RedirectResponse
    {
        $user = $auth->attempt($request->validated('username'), $request->validated('password'));

        if (! $user) {
            // retour au formulaire avec un message d'erreur ; onlyInput garde l'identifiant
            // saisi (jamais le mot de passe) pour éviter de le retaper
            return back()
                ->withErrors(['username' => 'Identifiants invalides ou accès réservé aux commerciaux.'])
                ->onlyInput('username');
        }

        Auth::login($user);
        // nouvel identifiant de session après connexion : protège contre la « fixation de session »
        $request->session()->regenerate();

        // intended = retourne vers la page demandée avant la connexion, sinon l'accueil
        return redirect()->intended(route('dashboard'));
    }

    /** POST /logout → ferme la session */
    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->log('LOGOUT', userId: $request->user()->id);
        Auth::logout();
        $request->session()->invalidate();      // vide la session
        $request->session()->regenerateToken(); // nouveau jeton CSRF

        return redirect()->route('login');
    }
}
