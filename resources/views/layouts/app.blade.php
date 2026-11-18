<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CRM') – CRM Commerciaux</title>
    <style>
        body{font-family:system-ui,sans-serif;margin:0;background:#f4f6f8;color:#222}
        nav{background:#1f3a5f;color:#fff;padding:.8rem 1.5rem;display:flex;gap:1.2rem;align-items:center}
        nav a{color:#fff;text-decoration:none} nav .sp{flex:1}
        main{max-width:960px;margin:1.5rem auto;padding:0 1rem}
        .card{background:#fff;border-radius:8px;padding:1rem 1.4rem;box-shadow:0 1px 3px #0002;margin-bottom:1rem}
        table{width:100%;border-collapse:collapse} th,td{text-align:left;padding:.5rem;border-bottom:1px solid #e3e7eb}
        .err{color:#b00020} button{cursor:pointer}
    </style>
</head>
<body>
@auth
    <nav>
        <strong>CRM</strong>
        <a href="{{ route('dashboard') }}">Accueil</a>
        <a href="{{ route('clients') }}">Mes clients</a>
        <a href="{{ route('products') }}">Produits</a>
        <span class="sp"></span>
        <span>{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button>Déconnexion</button></form>
    </nav>
@endauth
<main>@yield('content')</main>
</body>
</html>
