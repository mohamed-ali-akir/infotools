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
    <meta name="theme-color" content="#c2410c">
    {{-- Charte graphique commune avec le site vitrine (voir docs/DOC-TECHNIQUE.md, « Charte graphique ») :
         la palette est déclarée UNE seule fois dans :root, le reste du style n'utilise que var(--...). --}}
    <style>
        :root{
            color-scheme:light dark;
            --brand:#c2410c;      /* orange terracotta : boutons, liens, focus */
            --brand-soft:#feeee2; /* message flash, en-têtes et ligne survolée des tableaux */
            --ink:#1f2421;        /* anthracite : texte et menu */
            --paper:#faf8f5;      /* blanc chaud : fond de page */
            --card:#ffffff;       /* fond des cartes et des champs */
            --line:#e7e2dc;       /* bordures */
            --ok:#15803d; --err:#b91c1c;
            --on-brand:#ffffff;   /* texte posé sur --brand */
            --muted:#5f5953;      /* texte secondaire (pagination) */
        }
        /* thème sombre : seules les variables changent (contrastes WCAG AA vérifiés dans les deux thèmes) */
        @media (prefers-color-scheme:dark){:root{
            --brand:#fb923c; --brand-soft:#3b2417; --ink:#f5f2ed; --paper:#1c1917; --card:#262220; --line:#3a3431;
            --ok:#4ade80; --err:#f87171;
            --on-brand:#1c1917;   /* le blanc sur l'orange clair n'atteint que 2,3:1 : texte foncé à la place */
            --muted:#b5aca4;
        }}
        body{font-family:system-ui,sans-serif;margin:0;background:var(--paper);color:var(--ink)}
        a{color:var(--brand)}
        :focus-visible{outline:2px solid var(--brand);outline-offset:2px}
        body>nav{background:var(--ink);color:var(--paper);padding:.8rem 1.5rem;display:flex;gap:1.2rem;align-items:center}
        body>nav a{color:var(--paper);text-decoration:none} body>nav a:hover{text-decoration:underline} body>nav .sp{flex:1}
        body>nav form{margin:0}
        /* pastille « IT » du logo, comme sur le site vitrine (ajoutée en CSS, le HTML ne change pas) */
        body>nav strong{display:inline-flex;align-items:center;gap:.5rem}
        body>nav strong::before{content:"IT";content:"IT"/"";display:inline-grid;place-items:center;width:1.7rem;height:1.7rem;border-radius:6px;background:var(--brand);color:var(--on-brand);font-size:.8rem;font-weight:800;letter-spacing:.02em}
        main{max-width:960px;margin:1.5rem auto;padding:0 1rem}
        .card{background:var(--card);border-radius:12px;padding:1rem 1.4rem;box-shadow:0 1px 3px rgba(31,36,33,.08),0 4px 14px rgba(31,36,33,.08);margin-bottom:1rem}
        table{width:100%;border-collapse:collapse} th,td{text-align:left;padding:.5rem;border-bottom:1px solid var(--line)}
        th{background:var(--brand-soft)} tbody tr:hover{background:var(--brand-soft)}
        .err{color:var(--err)} .ok{color:var(--ok)}
        /* message flash : texte anthracite sur fond --brand-soft, filet vert (le vert seul sur ce fond n'atteint que 4,4:1) */
        main>.card.ok{background:var(--brand-soft);color:var(--ink);border-left:4px solid var(--ok)}
        button{cursor:pointer;font:inherit}
        .btn,button{display:inline-block;background:var(--brand);color:var(--on-brand);padding:.4rem 1rem;border-radius:999px;text-decoration:none;border:0;font-weight:600}
        .btn:hover,button:hover{background:var(--ink);color:var(--paper)}
        body>nav button:hover{background:var(--paper);color:var(--ink)} /* le menu est déjà anthracite */
        td button{background:transparent;color:var(--brand);box-shadow:inset 0 0 0 1px var(--brand)} /* « Supprimer » : bouton secondaire */
        .actions{display:flex;gap:.5rem;align-items:center} .actions form{margin:0}
        label{display:block;margin:.6rem 0}
        input,select,textarea{width:100%;padding:.45rem .6rem;box-sizing:border-box;font:inherit;color:var(--ink);background:var(--card);border:1px solid var(--line);border-radius:8px}
        input:focus,select:focus,textarea:focus{border-color:var(--brand);box-shadow:0 0 0 3px color-mix(in srgb,var(--brand) 30%,transparent);outline:none}
        .table-wrap{overflow-x:auto} /* sur téléphone, le tableau défile au lieu de déborder */
        .filters{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-bottom:.8rem}
        .filters input,.filters select{width:auto;flex:1;min-width:140px}
        .pagination{display:flex;gap:1rem;justify-content:center;margin-top:1rem;color:var(--muted)}
        @media (max-width:640px){body>nav{flex-wrap:wrap;gap:.6rem;padding:.8rem 1rem} body>nav .sp{display:none} main{margin-top:1rem}}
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
