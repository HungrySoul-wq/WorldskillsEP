<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $event = $this->ticket->event;
        $organizer = $event->organizer;

        return [
            'event' => [
                'id' => (int) $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'date' => $event->date,
                'organizer' => [
                    'id' => (int) $organizer->id,
                    'name' => $organizer->name,
                    'slug' => $organizer->slug,
                ],
            ],
            'session_ids' => $this->sessions
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values(),
        ];
    }
}