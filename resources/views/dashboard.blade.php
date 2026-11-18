@extends('layouts.app')
@section('title', 'Accueil')
@section('content')
<h1>Bonjour {{ $user->name }}</h1>
<div class="card">
    <h2>Vos prochains rendez-vous</h2>
    @forelse ($appointments as $a)
        <p><strong>{{ $a->starts_at->format('d/m/Y H:i') }}</strong> – {{ $a->subject }}
           ({{ $a->client->name }}@if($a->client->company), {{ $a->client->company }}@endif)</p>
    @empty
        <p>Aucun rendez-vous à venir.</p>
    @endforelse
</div>
@endsection
