{{-- Page d'erreur 429 en français : trop de tentatives (limitation de débit). --}}
@extends('layouts.app')
@section('title', 'Trop de tentatives')
@section('content')
<div class="card">
    <h1>Trop de tentatives</h1>
    <p>Trop d'essais en peu de temps : par sécurité, patientez une minute avant de réessayer.</p>
    <p><a href="{{ route('login') }}">Retour à la connexion</a></p>
</div>
@endsection
