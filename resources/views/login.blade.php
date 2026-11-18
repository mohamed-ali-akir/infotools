{{-- Page de connexion (Web\AuthController::show). Le formulaire est envoyé en POST à /login. --}}
@extends('layouts.app')
@section('title', 'Connexion')
@section('content')
<div class="card" style="max-width:380px;margin:3rem auto">
    <h2>Connexion au CRM</h2>
    <p>Utilisez votre compte Active Directory.</p>
    <form method="POST" action="{{ url('/login') }}">
        @csrf
        <p><label>Identifiant<br><input name="username" value="{{ old('username') }}" required autofocus style="width:100%"></label></p>
        <p><label>Mot de passe<br><input type="password" name="password" required style="width:100%"></label></p>
        {{-- old('username') remet la valeur saisie ; $errors contient les erreurs de validation --}}
        @foreach ($errors->all() as $e)<p class="err">{{ $e }}</p>@endforeach
        <button>Se connecter</button>
    </form>
</div>
@endsection
