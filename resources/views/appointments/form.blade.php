{{--
    Formulaire RDV, partagé entre création et modification (Web\AppointmentController).
    En création on choisit le client ; en modification le client est affiché mais ne change pas.
    Le champ datetime-local envoie une date au format 2026-11-20T14:30, que la règle « date » accepte.
--}}
@extends('layouts.app')
@section('title', $appointment->exists ? 'Modifier le RDV' : 'Nouveau RDV')
@section('content')
<div class="card" style="max-width:560px">
    <h1>{{ $appointment->exists ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous' }}</h1>
    <form method="POST" action="{{ $appointment->exists ? route('appointments.update', $appointment) : route('appointments.store') }}">
        @csrf
        @if ($appointment->exists)
            @method('PUT')
            <p>Client : <strong>{{ $appointment->client->name }}</strong></p>
        @else
            <label>Client
                <select name="client_id" required>
                    <option value="">— Choisir —</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected(old('client_id', $appointment->client_id) == $c->id)>{{ $c->name }}@if($c->company) ({{ $c->company }})@endif</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label>Date et heure
            <input type="datetime-local" name="starts_at" required value="{{ old('starts_at', $appointment->starts_at?->format('Y-m-d\TH:i')) }}"></label>
        <label>Objet <input name="subject" required maxlength="150" value="{{ old('subject', $appointment->subject) }}"></label>
        <label>Notes <textarea name="notes" rows="4" maxlength="2000">{{ old('notes', $appointment->notes) }}</textarea></label>
        @foreach ($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach
        <button class="btn">Enregistrer</button> <a href="{{ route('dashboard') }}">Annuler</a>
    </form>
</div>
@endsection
