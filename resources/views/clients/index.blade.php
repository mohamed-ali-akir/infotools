{{-- Liste des clients / prospects (Web\ClientController::index) avec les actions. --}}
@extends('layouts.app')
@section('title', 'Clients')
@section('content')
{{-- @php(...) exécute une ligne de PHP : on calcule une fois si l'utilisateur est responsable --}}
@php($manager = auth()->user()->isManager())
<div class="actions"><h1 style="flex:1">{{ $manager ? 'Clients et prospects' : 'Mes clients et prospects' }}</h1>
    <a class="btn" href="{{ route('clients.create') }}">Nouveau client</a></div>
<div class="card">
    {{-- Formulaire GET : les critères apparaissent dans l'URL (?q=...&status=...), la page reste partageable --}}
    <form method="GET" action="{{ route('clients.index') }}" class="filters">
        {{-- is_string : une recherche envoyée en tableau (?q[]=x) n'est pas réaffichée (sinon erreur 500) --}}
        <input name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Rechercher (nom, société, email)" aria-label="Rechercher">
        <select name="status" aria-label="Statut">
            <option value="">Tous les statuts</option>
            @foreach (\App\Models\Client::STATUSES as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <button class="btn">Filtrer</button>
        @if (request()->filled('q') || request()->filled('status'))
            <a href="{{ route('clients.index') }}">Effacer</a>
        @endif
    </form>
    <div class="table-wrap"><table>
        <tr><th>Nom</th><th>Société</th><th>Email</th><th>Statut</th>@if($manager)<th>Commercial</th>@endif<th></th></tr>
        @forelse ($clients as $c)
            <tr><td>{{ $c->name }}</td><td>{{ $c->company }}</td><td>{{ $c->email }}</td><td>{{ $c->status }}</td>
                @if($manager)<td>{{ $c->user->name }}</td>@endif
                <td><div class="actions">
                    <a href="{{ route('clients.purchases', $c) }}">Achats</a>
                    <a href="{{ route('appointments.create', ['client_id' => $c->id]) }}">RDV</a>
                    <a href="{{ route('clients.edit', $c) }}">Modifier</a>
                    <form method="POST" action="{{ route('clients.destroy', $c) }}" data-confirm="Supprimer ce client, ses RDV et ses achats ?">
                        @csrf @method('DELETE')<button>Supprimer</button>
                    </form>
                </div></td></tr>
        @empty
            <tr><td colspan="{{ $manager ? 6 : 5 }}">Aucun client ne correspond.</td></tr>
        @endforelse
    </table></div>
    {{ $clients->links() }}
</div>
@endsection
