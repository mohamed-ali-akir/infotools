<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * API des clients / prospects : liste, création, lecture, modification, suppression, achats.
 * Les routes sont déclarées dans routes/api.php avec Route::apiResource('clients', ...).
 *
 * Sécurité, dans chaque méthode :
 *  - la validation est faite par les FormRequests (StoreClientRequest, UpdateClientRequest) ;
 *  - les droits sont vérifiés par ClientPolicy (Gate::authorize ou authorize() du FormRequest) ;
 *  - la journalisation (INSERT/UPDATE/DELETE) est automatique grâce au trait Auditable.
 */
class ClientController extends Controller
{
    /** GET /api/clients → les clients visibles par l'utilisateur, 20 par page */
    public function index(Request $request): JsonResponse
    {
        return response()->json(Client::visibleTo($request->user())->orderBy('name')->paginate(20));
    }

    /** POST /api/clients → crée un client (201 Created) */
    public function store(StoreClientRequest $request): JsonResponse
    {
        // Par défaut le client est rattaché à son créateur. Le responsable peut choisir
        // le commercial (user_id). « + » fusionne les tableaux, celui de gauche est prioritaire.
        $client = Client::create(['user_id' => $request->validated('user_id') ?? $request->user()->id] + $request->validated());

        return response()->json($client, 201);
    }

    /**
     * GET /api/clients/{client}
     * LIAISON DE MODÈLE (route model binding) : Laravel lit l'id dans l'URL, cherche le client
     * en base et le passe en paramètre. S'il n'existe pas → 404 automatiquement.
     */
    public function show(Client $client): JsonResponse
    {
        Gate::authorize('view', $client); // pas le sien → 403 (ClientPolicy::view)

        return response()->json($client);
    }

    /** PUT /api/clients/{client} → droits vérifiés dans UpdateClientRequest::authorize() */
    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        return response()->json($client);
    }

    /** DELETE /api/clients/{client} → supprime le client, ses RDV et ses achats (cascade tracée) */
    public function destroy(Client $client): Response
    {
        Gate::authorize('delete', $client);
        // TRANSACTION : tout est supprimé, ou rien si une erreur survient au milieu
        DB::transaction(fn () => $client->delete());

        return response()->noContent(); // 204 No Content : succès, rien à renvoyer
    }

    /** GET /api/clients/{client}/purchases → récapitulatif des achats d'un client */
    public function purchases(Client $client): JsonResponse
    {
        Gate::authorize('view', $client);

        // with('product:...') = charge les produits en UNE requête (évite une requête par achat)
        $purchases = $client->purchases()->with('product:id,name,sku')->orderByDesc('purchased_at')->get();

        return response()->json([
            'client' => $client,
            'purchases' => $purchases,
            'total' => round($purchases->sum('total'), 2), // somme des attributs « total » (voir Purchase)
        ]);
    }
}
