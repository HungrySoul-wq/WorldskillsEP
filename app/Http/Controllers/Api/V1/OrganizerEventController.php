<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ChannelResource;
use App\Http\Resources\Api\V1\TicketResource;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\JsonResponse;

class OrganizerEventController extends Controller
{
    public function show(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = Organizer::query()
            ->where('slug', $organizerSlug)
            ->first();

        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::query()
            ->with(['channels.rooms.sessions', 'tickets'])
            ->where('organizer_id', $organizer->getKey())
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        return response()->json([
            'id' => (int) $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => ChannelResource::collection($event->channels),
            'tickets' => TicketResource::collection($event->tickets),
        ]);
    }
}