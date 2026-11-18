@extends('layouts.app')
@section('title', 'Clients')
@section('content')
@php($manager = auth()->user()->isManager())
<div class="actions"><h1 style="flex:1">{{ $manager ? 'Clients et prospects' : 'Mes clients et prospects' }}</h1>
    <a class="btn" href="{{ route('clients.create') }}">Nouveau client</a></div>
<div class="card">
    <table>
        <tr><th>Nom</th><th>Société</th><th>Email</th><th>Statut</th>@if($manager)<th>Commercial</th>@endif<th></th></tr>
        @forelse ($clients as $c)
            <tr><td>{{ $c->name }}</td><td>{{ $c->company }}</td><td>{{ $c->email }}</td><td>{{ $c->status }}</td>
                @if($manager)<td>{{ $c->user->name }}</td>@endif
                <td><div class="actions">
                    <a href="{{ route('clients.purchases', $c) }}">Achats</a>
                    <a href="{{ route('appointments.create', ['client_id' => $c->id]) }}">RDV</a>
                    <a href="{{ route('clients.edit', $c) }}">Modifier</a>
                    <form method="POST" action="{{ route('clients.destroy', $c) }}" onsubmit="return confirm('Supprimer ce client, ses RDV et ses achats ?')">
                        @csrf @method('DELETE')<button>Supprimer</button>
                    </form>
                </div></td></tr>
        @empty
            <tr><td colspan="6">Aucun client.</td></tr>
        @endforelse
    </table>
    {{ $clients->links() }}
</div>
@endsection
