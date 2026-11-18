<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Rendez-vous au format API.
 *
 * @mixin Appointment
 */
class AppointmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'client_id' => $this->client_id,
            // ISO 8601 avec le décalage horaire, ex. 2026-11-20T14:00:00+01:00
            'starts_at' => $this->starts_at->toIso8601String(),
            'subject' => $this->subject,
            'notes' => $this->notes,
            // whenLoaded : le client n'est inclus que s'il a été chargé avec ->with('client')
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'company' => $this->client->company,
            ]),
        ];
    }
}
