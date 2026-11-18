<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** CRUD clients / prospects du portail (mêmes validations et droits que l'API). */
class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = Client::visibleTo($request->user())->with('user:id,name')->orderBy('name')->paginate(20);

        return view('clients.index', ['clients' => $clients]);
    }

    public function create(Request $request): View
    {
        return view('clients.form', ['client' => new Client, 'commercials' => $this->commercials($request)]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        Client::create(['user_id' => $request->validated('user_id') ?? $request->user()->id] + $request->validated());

        return redirect()->route('clients.index')->with('status', 'Client créé.');
    }

    public function edit(Request $request, Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.form', ['client' => $client, 'commercials' => $this->commercials($request)]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('clients.index')->with('status', 'Client modifié.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);
        DB::transaction(fn () => $client->delete());

        return redirect()->route('clients.index')->with('status', 'Client supprimé (avec ses RDV et achats).');
    }

    /** Liste des commerciaux pour le responsable (attribution d'un client), vide sinon. */
    private function commercials(Request $request)
    {
        return $request->user()->isManager()
            ? User::where('role', User::ROLE_COMMERCIAL)->orderBy('name')->get(['id', 'name'])
            : collect();
    }
}
