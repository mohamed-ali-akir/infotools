<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API des rendez-vous (utilisée notamment par l'application mobile, mission 4).
 * Même organisation que Api\ClientController : FormRequest pour valider, Policy pour
 * les droits, journalisation automatique par le trait Auditable.
 */
class AppointmentController extends Controller
{
    /** GET /api/appointments → RDV à venir (tous pour le responsable, les siens pour un commercial) */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Appointment::visibleTo($request->user())->upcoming()->with('client:id,name,company')->get()
        );
    }

    /** GET /api/appointments/{appointment} */
    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        // load() ajoute le client lié dans la réponse JSON
        return response()->json($appointment->load('client:id,name,company'));
    }

    /**
     * POST /api/appointments → crée un RDV (201).
     * Le RDV est attribué au commercial qui suit le client : ainsi, quand le responsable
     * crée un RDV, il apparaît bien dans l'agenda du bon commercial.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $client = Client::findOrFail($request->validated('client_id'));
        // créer via la relation remplit client_id automatiquement
        $appointment = $client->appointments()->create($request->validated() + ['user_id' => $client->user_id]);

        return response()->json($appointment, 201);
    }

    /** PUT /api/appointments/{appointment} → droits vérifiés dans UpdateAppointmentRequest */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $appointment->update($request->validated());

        return response()->json($appointment);
    }

    /** DELETE /api/appointments/{appointment} → 204 */
    public function destroy(Appointment $appointment): Response
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();

        return response()->noContent();
    }
}
