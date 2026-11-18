<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Ajout / modification / suppression des RDV depuis le portail. */
class AppointmentController extends Controller
{
    public function create(Request $request): View
    {
        return view('appointments.form', [
            'appointment' => new Appointment(['client_id' => $request->integer('client_id') ?: null]),
            'clients' => Client::visibleTo($request->user())->orderBy('name')->get(['id', 'name', 'company']),
        ]);
    }

    /** Le RDV est attribué au commercial qui suit le client. */
    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $client = Client::findOrFail($request->validated('client_id'));
        $client->appointments()->create($request->validated() + ['user_id' => $client->user_id]);

        return redirect()->route('dashboard')->with('status', 'Rendez-vous créé.');
    }

    public function edit(Appointment $appointment): View
    {
        Gate::authorize('update', $appointment);

        return view('appointments.form', ['appointment' => $appointment, 'clients' => collect()]);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $appointment->update($request->validated());

        return redirect()->route('dashboard')->with('status', 'Rendez-vous modifié.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();

        return redirect()->route('dashboard')->with('status', 'Rendez-vous supprimé.');
    }
}
