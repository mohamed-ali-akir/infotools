<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Models\Appointment;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AppointmentController extends Controller
{
    /** Rendez-vous à venir du commercial connecté. */
    public function index(Request $request): JsonResponse
    {
        $appointments = $request->user()->appointments()
            ->with('client:id,name,company')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        return response()->json($appointments);
    }

    public function show(Appointment $appointment): JsonResponse
    {
        Gate::authorize('view', $appointment);

        return response()->json($appointment->load('client:id,name,company'));
    }

    public function store(StoreAppointmentRequest $request, AuditLogger $audit): JsonResponse
    {
        $appointment = $request->user()->appointments()->create($request->validated());
        $audit->log('appointment.created', $request->user()->id, $appointment);

        return response()->json($appointment, 201);
    }

    public function update(UpdateAppointmentRequest $request, Appointment $appointment, AuditLogger $audit): JsonResponse
    {
        $appointment->update($request->validated());
        $audit->log('appointment.updated', $request->user()->id, $appointment, ['fields' => array_keys($request->validated())]);

        return response()->json($appointment);
    }
}
