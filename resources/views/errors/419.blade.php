{{-- Page d'erreur 419 en français : Laravel l'affiche automatiquement à la place de sa page par défaut. --}}
@extends('layouts.app')
@section('title', 'Page expirée')
@section('content')
<div class="card">
    <h1>Page expirée</h1>
    <p>Votre session a expiré. Revenez en arrière, rechargez la page puis recommencez.</p>
    <p><a href="{{ route('dashboard') }}">Retour à l'accueil</a></p>
</div>
@endsection
