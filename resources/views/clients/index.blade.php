@extends('layouts.app')
@section('title', 'Mes clients')
@section('content')
<h1>Mes clients</h1>
<div class="card">
    <table>
        <tr><th>Nom</th><th>Société</th><th>Email</th><th></th></tr>
        @foreach ($clients as $c)
            <tr><td>{{ $c->name }}</td><td>{{ $c->company }}</td><td>{{ $c->email }}</td>
                <td><a href="{{ route('clients.purchases', $c) }}">Achats</a></td></tr>
        @endforeach
    </table>
    {{ $clients->links() }}
</div>
@endsection
