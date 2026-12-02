<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreRoomRequest;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RoomController extends Controller
{
    private function currentOrganizer(): Organizer
    {
        /** @var Organizer $organizer */
        $organizer = Auth::guard('organizer')->user();

        return $organizer;
    }

    private function findOwnedEvent(int $eventId): Event
    {
        return $this->currentOrganizer()
            ->events()
            ->findOrFail($eventId);
    }

    public function create(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $channels = $event->channels()
            ->orderBy('id')
            ->get();

        return view('organizer.rooms.create', compact(
            'organizer',
            'event',
            'channels'
        ));
    }

    public function store(
        StoreRoomRequest $request,
        int $eventId
    ): RedirectResponse {
        $event = $this->findOwnedEvent($eventId);
        $data = $request->validated();

        $channel = $event->channels()
            ->findOrFail($data['channel_id']);

        $channel->rooms()->create([
            'name' => trim($data['name']),
            'capacity' => (int) $data['capacity'],
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Room successfully created');
    }
}