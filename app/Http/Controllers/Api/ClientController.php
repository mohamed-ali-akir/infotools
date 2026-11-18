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

/** Les traces d'audit (INSERT/UPDATE/DELETE) sont écrites automatiquement par le modèle. */
class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(Client::visibleTo($request->user())->orderBy('name')->paginate(20));
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        // par défaut le client est rattaché à son créateur (le responsable peut choisir le commercial)
        $client = Client::create(['user_id' => $request->validated('user_id') ?? $request->user()->id] + $request->validated());

        return response()->json($client, 201);
    }

    public function show(Client $client): JsonResponse
    {
        Gate::authorize('view', $client);

        return response()->json($client);
    }

    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $client->update($request->validated());

        return response()->json($client);
    }

    /** Supprime le client ainsi que ses RDV et achats (cascade tracée dans l'audit). */
    public function destroy(Client $client): Response
    {
        Gate::authorize('delete', $client);
        DB::transaction(fn () => $client->delete());

        return response()->noContent();
    }

    public function purchases(Client $client): JsonResponse
    {
        Gate::authorize('view', $client);

        $purchases = $client->purchases()->with('product:id,name,sku')->orderByDesc('purchased_at')->get();

        return response()->json([
            'client' => $client,
            'purchases' => $purchases,
            'total' => round($purchases->sum('total'), 2),
        ]);
    }
}
