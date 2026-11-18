<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Http\Resources\PurchaseResource;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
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
    /** GET /api/v1/clients?q=…&status=… → les clients visibles par l'utilisateur, 20 par page */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ClientResource::collection(
            Client::visibleTo($request->user())->filter($request->only('q', 'status'))->orderBy('name')->paginate(20)
        );
    }

    /** POST /api/v1/clients → crée un client (201 Created) */
    public function store(StoreClientRequest $request): JsonResponse
    {
        // rattaché à son créateur, ou au commercial choisi par le responsable (voir Client::createFor)
        $client = Client::createFor($request->user(), $request->validated());

        return (new ClientResource($client))->response()->setStatusCode(201);
    }

    /**
     * GET /api/v1/clients/{client}
     * LIAISON DE MODÈLE (route model binding) : Laravel lit l'id dans l'URL, cherche le client
     * en base et le passe en paramètre. S'il n'existe pas → 404 automatiquement.
     */
    public function show(Client $client): ClientResource
    {
        Gate::authorize('view', $client); // pas le sien → 403 (ClientPolicy::view)

        return new ClientResource($client);
    }

    /** PUT /api/v1/clients/{client} → droits vérifiés dans UpdateClientRequest::authorize() */
    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        $client->update($request->validated());

        return new ClientResource($client);
    }

    /** DELETE /api/v1/clients/{client} → supprime le client, ses RDV et ses achats (cascade tracée) */
    public function destroy(Client $client): Response
    {
        Gate::authorize('delete', $client);
        $client->deleteWithHistory(); // transaction : tout est supprimé, ou rien

        return response()->noContent(); // 204 No Content : succès, rien à renvoyer
    }

    /** GET /api/v1/clients/{client}/purchases → récapitulatif des achats d'un client */
    public function purchases(Client $client): JsonResponse
    {
        Gate::authorize('view', $client);

        // with('product:...') = charge les produits en UNE requête (évite une requête par achat)
        $purchases = $client->purchases()->with('product:id,name,sku')->orderByDesc('purchased_at')->get();

        return response()->json([
            'client' => new ClientResource($client),
            'purchases' => PurchaseResource::collection($purchases),
            'total' => round($purchases->sum('total'), 2), // somme des attributs « total » (voir Purchase)
        ]);
    }
}
