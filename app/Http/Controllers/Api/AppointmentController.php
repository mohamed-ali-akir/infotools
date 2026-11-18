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

/** Les traces d'audit (INSERT/UPDATE/DELETE) sont écrites automatiquement par le modèle. */
class AppointmentController extends Controller
{
    /** Rendez-vous à venir (tous pour le responsable, les siens pour un commercial). */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Appointment::visibleTo($request->user())->upcoming()->with('client:id,name,company')->get()
        );
    }

    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        return response()->json($appointment->load('client:id,name,company'));
    }

    /** Le RDV est attribué au commercial qui suit le client. */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $client = Client::findOrFail($request->validated('client_id'));
        $appointment = $client->appointments()->create($request->validated() + ['user_id' => $client->user_id]);

        return response()->json($appointment, 201);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment): JsonResponse
    {
        $appointment->update($request->validated());

        return response()->json($appointment);
    }

    public function destroy(Appointment $appointment): Response
    {
        Gate::authorize('delete', $appointment);
        $appointment->delete();

        return response()->noContent();
    }
}
