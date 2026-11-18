@extends('layouts.app')
@section('title', 'Accueil')
@section('content')
<h1>Bonjour {{ $user->name }}</h1>
<div class="card">
    <div class="actions"><h2 style="flex:1">{{ $user->isManager() ? 'Prochains rendez-vous de l\'équipe' : 'Vos prochains rendez-vous' }}</h2>
        <a class="btn" href="{{ route('appointments.create') }}">Nouveau RDV</a></div>
    <table>
        <tr><th>Date</th><th>Objet</th><th>Client</th>@if($user->isManager())<th>Commercial</th>@endif<th></th></tr>
        @forelse ($appointments as $a)
            <tr>
                <td><strong>{{ $a->starts_at->format('d/m/Y H:i') }}</strong></td>
                <td>{{ $a->subject }}</td>
                <td>{{ $a->client->name }}@if($a->client->company), {{ $a->client->company }}@endif</td>
                @if($user->isManager())<td>{{ $a->user->name }}</td>@endif
                <td><div class="actions">
                    <a href="{{ route('appointments.edit', $a) }}">Modifier</a>
                    <form method="POST" action="{{ route('appointments.destroy', $a) }}" onsubmit="return confirm('Supprimer ce rendez-vous ?')">
                        @csrf @method('DELETE')<button>Supprimer</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="5">Aucun rendez-vous à venir.</td></tr>
        @endforelse
    </table>
</div>
@endsection
