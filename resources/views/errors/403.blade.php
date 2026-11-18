{{-- Page d'erreur 403 en français : Laravel l'affiche automatiquement à la place de sa page par défaut. --}}
@extends('layouts.app')
@section('title', 'Accès refusé')
@section('content')
<div class="card">
    <h1>Accès refusé</h1>
    <p>Vous n'avez pas le droit d'accéder à cette page : ces données appartiennent à un autre commercial.</p>
    <p><a href="{{ route('dashboard') }}">Retour à l'accueil</a></p>
</div>
@endsection
