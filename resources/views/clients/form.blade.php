@extends('layouts.app')
@section('title', $client->exists ? 'Modifier le client' : 'Nouveau client')
@section('content')
<div class="card" style="max-width:560px">
    <h1>{{ $client->exists ? 'Modifier le client' : 'Nouveau client' }}</h1>
    <form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}">
        @csrf
        @if ($client->exists) @method('PUT') @endif
        <label>Nom <input name="name" required maxlength="120" value="{{ old('name', $client->name) }}"></label>
        <label>Société <input name="company" maxlength="120" value="{{ old('company', $client->company) }}"></label>
        <label>Email <input type="email" name="email" maxlength="190" value="{{ old('email', $client->email) }}"></label>
        <label>Téléphone <input name="phone" maxlength="20" value="{{ old('phone', $client->phone) }}"></label>
        <label>Adresse <input name="address" maxlength="255" value="{{ old('address', $client->address) }}"></label>
        <label>Statut
            <select name="status">
                @foreach (\App\Models\Client::STATUSES as $s)
                    <option value="{{ $s }}" @selected(old('status', $client->status ?? 'prospect') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </label>
        @if ($commercials->isNotEmpty())
            <label>Commercial
                <select name="user_id">
                    @foreach ($commercials as $u)
                        <option value="{{ $u->id }}" @selected(old('user_id', $client->user_id) == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @foreach ($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach
        <button class="btn">Enregistrer</button> <a href="{{ route('clients.index') }}">Annuler</a>
    </form>
</div>
@endsection
