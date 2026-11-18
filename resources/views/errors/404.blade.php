{{-- Page d'erreur 404 en français : Laravel l'affiche automatiquement à la place de sa page par défaut. --}}
@extends('layouts.app')
@section('title', 'Page introuvable')
@section('content')
<div class="card">
    <h1>Page introuvable</h1>
    <p>Cette page ou cet élément n'existe pas (il a peut-être été supprimé).</p>
    <p><a href="{{ route('dashboard') }}">Retour à l'accueil</a></p>
</div>
@endsection
