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

/**
 * Ajout / modification / suppression des RDV depuis le portail.
 * URL en français (/rendez-vous) mais noms de routes en anglais (appointments.*),
 * voir routes/web.php.
 */
class AppointmentController extends Controller
{
    /** GET /rendez-vous → historique des RDV passés, 20 par page */
    public function index(Request $request): View
    {
        $appointments = Appointment::visibleTo($request->user())->past()
            ->with(['client:id,name,company', 'user:id,name'])
            ->paginate(20);

        return view('appointments.index', ['appointments' => $appointments]);
    }

    /** GET /rendez-vous/create?client_id=… → formulaire (client présélectionné si fourni) */
    public function create(Request $request): View
    {
        return view('appointments.form', [
            'appointment' => new Appointment(['client_id' => $request->integer('client_id') ?: null]),
            // la liste déroulante ne propose que les clients visibles par l'utilisateur
            'clients' => Client::visibleTo($request->user())->orderBy('name')->get(['id', 'name', 'company']),
        ]);
    }

    /** POST /rendez-vous → le RDV est attribué au commercial qui suit le client */
    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        Client::findOrFail($request->validated('client_id'))->scheduleAppointment($request->validated());

        return redirect()->route('dashboard')->with('status', 'Rendez-vous créé.');
    }

    /** GET /rendez-vous/{appointment}/edit */
    public function edit(Appointment $appointment): View
    {
        Gate::authorize('update', $appointment);

        // pas de liste de clients : le client d'un RDV existant ne se change pas
        return view('appointments.form', ['appointment' => $appointment, 'clients' => collect()]);
    }

    /** PUT /rendez-vous/{appointment} */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $appointment->update($request->validated());

        return redirect()->route('dashboard')->with('status', 'Rendez-vous modifié.');
    }

    /** DELETE /rendez-vous/{appointment} */
    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();

        return redirect()->route('dashboard')->with('status', 'Rendez-vous supprimé.');
    }
}
