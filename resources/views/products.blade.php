{{-- Catalogue produits (PortalController::products). $products->links() affiche la pagination. --}}
@extends('layouts.app')
@section('title', 'Produits')
@section('content')
<h1>Produits</h1>
<div class="card">
    <table>
        <tr><th>Référence</th><th>Nom</th><th>Description</th><th>Prix</th><th>Stock</th></tr>
        @foreach ($products as $p)
            <tr><td>{{ $p->sku }}</td><td>{{ $p->name }}</td><td>{{ $p->description }}</td>
                <td>{{ number_format((float) $p->price, 2, ',', ' ') }} €</td><td>{{ $p->stock }}</td></tr>
        @endforeach
    </table>
    {{ $products->links() }}
</div>
@endsection
