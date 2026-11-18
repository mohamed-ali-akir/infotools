<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Seuls les clients du commercial connecté sont listés
        return response()->json($request->user()->clients()->orderBy('name')->paginate(20));
    }

    public function show(Client $client): JsonResponse
    {
        Gate::authorize('view', $client);

        return response()->json($client);
    }

    public function update(UpdateClientRequest $request, Client $client, AuditLogger $audit): JsonResponse
    {
        $client->update($request->validated());
        $audit->log('client.updated', $request->user()->id, $client, ['fields' => array_keys($request->validated())]);

        return response()->json($client);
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
