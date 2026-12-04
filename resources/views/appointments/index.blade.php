{{-- Historique des RDV passés (Web\AppointmentController::index), du plus récent au plus ancien. --}}
@extends('layouts.app')
@section('title', 'Historique')
@section('content')
@php($manager = auth()->user()->isManager())
<h1>{{ $manager ? 'Historique des rendez-vous de l\'équipe' : 'Historique de vos rendez-vous' }}</h1>
<div class="card">
    <div class="table-wrap"><table>
        <tr><th>Date</th><th>Objet</th><th>Client</th>@if($manager)<th>Commercial</th>@endif<th>Notes</th></tr>
        @forelse ($appointments as $a)
            <tr>
                <td>{{ $a->starts_at->format('d/m/Y H:i') }}</td>
                <td>{{ $a->subject }}</td>
                <td>{{ $a->client->name }}@if($a->client->company), {{ $a->client->company }}@endif</td>
                @if($manager)<td>{{ $a->user->name }}</td>@endif
                <td>{{ $a->notes }}</td>
            </tr>
        @empty
            <tr><td colspan="{{ $manager ? 5 : 4 }}">Aucun rendez-vous passé.</td></tr>
        @endforelse
    </table></div>
    {{ $appointments->links() }}
</div>
@endsection
