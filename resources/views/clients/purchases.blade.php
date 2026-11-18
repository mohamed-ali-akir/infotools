{{-- Récapitulatif des achats d'un client (PortalController::purchases). number_format met les prix au format français. --}}
@extends('layouts.app')
@section('title', 'Achats')
@section('content')
<h1>Achats de {{ $client->name }}</h1>
<div class="card">
    <div class="table-wrap"><table>
        <tr><th>Date</th><th>Produit</th><th>Qté</th><th>Prix unitaire</th><th>Total</th></tr>
        @forelse ($purchases as $p)
            <tr><td>{{ $p->purchased_at->format('d/m/Y') }}</td><td>{{ $p->product->name }}</td><td>{{ $p->quantity }}</td>
                <td>{{ number_format((float) $p->unit_price, 2, ',', ' ') }} €</td>
                <td>{{ number_format($p->total, 2, ',', ' ') }} €</td></tr>
        @empty
            <tr><td colspan="5">Aucun achat.</td></tr>
        @endforelse
    </table></div>
    <p><strong>Total : {{ number_format((float) $total, 2, ',', ' ') }} €</strong></p>
</div>
@endsection
