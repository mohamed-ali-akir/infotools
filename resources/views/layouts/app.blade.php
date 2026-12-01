{{--
    GABARIT COMMUN (layout) de toutes les pages du portail : en-tête, menu, styles.
    BLADE = le moteur de templates de Laravel (fichiers .blade.php) :
      {{ $variable }}        affiche une valeur en l'ÉCHAPPANT (protection XSS : <script> devient &lt;script&gt;)
      @if / @foreach / ...   structures de contrôle
      @yield('content')      emplacement rempli par chaque page avec @section('content')
      commentaire Blade    s'écrit entre « {{-- » et « -- }} » sans l'espace ; jamais envoyé au navigateur
    Une page l'utilise avec @extends('layouts.app').
--}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Accueil') – CRM InfoTools</title>
    <style>
        body{font-family:system-ui,sans-serif;margin:0;background:#f4f6f8;color:#222}
        nav{background:#1f3a5f;color:#fff;padding:.8rem 1.5rem;display:flex;gap:1.2rem;align-items:center}
        nav a{color:#fff;text-decoration:none} nav .sp{flex:1}
        main{max-width:960px;margin:1.5rem auto;padding:0 1rem}
        .card{background:#fff;border-radius:8px;padding:1rem 1.4rem;box-shadow:0 1px 3px #0002;margin-bottom:1rem}
        table{width:100%;border-collapse:collapse} th,td{text-align:left;padding:.5rem;border-bottom:1px solid #e3e7eb}
        .err{color:#b00020} .ok{color:#1b5e20} button{cursor:pointer}
        .btn{display:inline-block;background:#1f3a5f;color:#fff;padding:.35rem .8rem;border-radius:4px;text-decoration:none;border:0}
        .actions{display:flex;gap:.5rem;align-items:center} .actions form{margin:0}
        label{display:block;margin:.6rem 0} input,select,textarea{width:100%;padding:.4rem;box-sizing:border-box}
        .table-wrap{overflow-x:auto} /* sur téléphone, le tableau défile au lieu de déborder */
        .filters{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:.8rem}
        .filters input,.filters select{width:auto;flex:1;min-width:140px}
        .pagination{display:flex;gap:1rem;justify-content:center;margin-top:1rem;color:#666}
        @media (max-width:640px){nav{flex-wrap:wrap;gap:.6rem} nav .sp{display:none} main{margin-top:1rem}}
    </style>
    <script src="{{ asset('js/confirm.js') }}" defer></script>
</head>
<body>
{{-- @auth : ce bloc ne s'affiche que si un utilisateur est connecté --}}
@auth
    <nav>
        <strong>CRM InfoTools</strong>
        <a href="{{ route('dashboard') }}">Accueil</a>
        <a href="{{ route('clients.index') }}">{{ auth()->user()->isManager() ? 'Clients' : 'Mes clients' }}</a>
        <a href="{{ route('appointments.index') }}">Historique</a>
        <a href="{{ route('products') }}">Produits</a>
        <span class="sp"></span>
        <span>{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
        {{-- @csrf ajoute un jeton caché qui prouve que le formulaire vient bien de notre site (anti-CSRF) --}}
        <form method="POST" action="{{ route('logout') }}">@csrf<button>Déconnexion</button></form>
    </nav>
@endauth
<main>
    {{-- message « flash » envoyé par un contrôleur avec ->with('status', '...') --}}
    @if (session('status'))<p class="card ok">{{ session('status') }}</p>@endif
    @yield('content')
</main>
</body>
</html>
