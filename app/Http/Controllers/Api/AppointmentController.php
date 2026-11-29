<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * API des rendez-vous (utilisée notamment par l'application mobile, mission 4).
 * Même organisation que Api\ClientController : FormRequest pour valider, Policy pour
 * les droits, journalisation automatique par le trait Auditable.
 */
class AppointmentController extends Controller
{
    // Nombre maximal de RDV renvoyés par une liste (à venir ou passés)
    public const LIST_LIMIT = 100;

    /**
     * GET /api/v1/appointments → RDV à venir, 100 au plus (tous pour le responsable, les siens pour un commercial)
     * GET /api/v1/appointments?period=past → historique (100 derniers RDV passés)
     * La réponse reste une simple liste JSON (format attendu par l'appli mobile), mais bornée.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Appointment::visibleTo($request->user())->with('client:id,name,company');
        $query = $request->query('period') === 'past' ? $query->past() : $query->upcoming();

        return AppointmentResource::collection($query->limit(self::LIST_LIMIT)->get());
    }

    /** GET /api/v1/appointments/{appointment} */
    public function show(Appointment $appointment): AppointmentResource
    {
        Gate::authorize('view', $appointment);

        // load() ajoute le client lié dans la réponse JSON
        return new AppointmentResource($appointment->load('client:id,name,company'));
    }

    /**
     * POST /api/v1/appointments → crée un RDV (201).
     * Le RDV est attribué au commercial qui suit le client : ainsi, quand le responsable
     * crée un RDV, il apparaît bien dans l'agenda du bon commercial.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = Client::findOrFail($request->validated('client_id'))->scheduleAppointment($request->validated());

        return (new AppointmentResource($appointment))->response()->setStatusCode(201);
    }

    /** PUT /api/v1/appointments/{appointment} → droits vérifiés dans UpdateAppointmentRequest */
    public function update(UpdateAppointmentRequest $request, Appointment $appointment): AppointmentResource
    {
        $appointment->update($request->validated());

        return new AppointmentResource($appointment);
    }

    /** DELETE /api/v1/appointments/{appointment} → 204 */
    public function destroy(Appointment $appointment): Response
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();

        return response()->noContent();
    }
}
