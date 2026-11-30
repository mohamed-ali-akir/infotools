<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CRUD clients / prospects du portail (Create, Read, Update, Delete).
 * Mêmes FormRequests et mêmes Policies que l'API : une seule source de vérité pour
 * la validation et les droits. Seule la réponse change : une page HTML ou une
 * redirection au lieu de JSON.
 * Routes : Route::resource('clients', ...) dans routes/web.php.
 */
class ClientController extends Controller
{
    /** GET /clients?q=…&status=… → liste filtrable (resources/views/clients/index.blade.php) */
    public function index(Request $request): View
    {
        $clients = Client::visibleTo($request->user())
            ->filter($request->only('q', 'status'))
            ->with('user:id,name')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString(); // garde la recherche dans les liens de pagination

        return view('clients.index', ['clients' => $clients]);
    }

    /** GET /clients/create → formulaire vide (le même formulaire sert à la modification) */
    public function create(Request $request): View
    {
        return view('clients.form', ['client' => new Client, 'commercials' => $this->commercials($request)]);
    }

    /** POST /clients → enregistre puis revient à la liste avec un message */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        Client::createFor($request->user(), $request->validated());

        // with('status', ...) = message « flash » affiché une seule fois sur la page suivante
        return redirect()->route('clients.index')->with('status', 'Client créé.');
    }

    /** GET /clients/{client}/edit → formulaire pré-rempli */
    public function edit(Request $request, Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.form', ['client' => $client, 'commercials' => $this->commercials($request)]);
    }

    /** PUT /clients/{client} */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->updateWithAppointments($request->validated()); // transaction : client et RDV ensemble

        return redirect()->route('clients.index')->with('status', 'Client modifié.');
    }

    /** DELETE /clients/{client} → avec ses RDV et achats */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);
        $client->deleteWithHistory();

        return redirect()->route('clients.index')->with('status', 'Client supprimé (avec ses RDV et achats).');
    }

    /** Liste des commerciaux pour le responsable (choix du commercial dans le formulaire), vide sinon. */
    private function commercials(Request $request): Collection
    {
        return $request->user()->isManager()
            ? User::where('role', User::ROLE_COMMERCIAL)->orderBy('name')->get(['id', 'name'])
            : collect(); // collection vide : la liste déroulante ne s'affiche pas
    }
}
