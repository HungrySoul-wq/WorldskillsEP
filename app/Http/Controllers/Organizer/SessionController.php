<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreSessionRequest;
use App\Models\ConferenceSession;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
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

    private function findEventSession(
        Event $event,
        int $sessionId
    ): ConferenceSession {
        return ConferenceSession::query()
            ->whereKey($sessionId)
            ->whereHas('room.channel', function ($query) use ($event) {
                $query->where('event_id', $event->id);
            })
            ->firstOrFail();
    }

    private function normalizeDateTime(string $value): string
    {
        return Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    private function hasRoomConflict(
        Room $room,
        string $start,
        string $end,
        ?int $ignoreSessionId = null
    ): bool {
        $query = $room->sessions()
            ->where('start', '<', $end)
            ->where('end', '>', $start);

        if ($ignoreSessionId !== null) {
            $query->whereKeyNot($ignoreSessionId);
        }

        return $query->exists();
    }

    public function create(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $rooms = $event->rooms()
            ->with('channel')
            ->orderBy('id')
            ->get();

        return view('organizer.sessions.create', compact(
            'organizer',
            'event',
            'rooms'
        ));
    }

    public function store(
        StoreSessionRequest $request,
        int $eventId
    ): RedirectResponse {
        $event = $this->findOwnedEvent($eventId);
        $data = $request->validated();

        $room = $event->rooms()->findOrFail($data['room_id']);

        $start = $this->normalizeDateTime($data['start']);
        $end = $this->normalizeDateTime($data['end']);

        if ($this->hasRoomConflict($room, $start, $end)) {
            return back()
                ->withInput()
                ->with('error', 'Room already booked during this time');
        }

        $room->sessions()->create([
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'speaker' => trim($data['speaker']),
            'start' => $start,
            'end' => $end,
            'type' => strtolower($data['type'] ?? 'talk'),
            'cost' => $data['cost'] ?? null,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Session successfully created');
    }

    public function edit(int $eventId, int $sessionId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);
        $session = $this->findEventSession($event, $sessionId);

        $rooms = $event->rooms()
            ->with('channel')
            ->orderBy('id')
            ->get();

        return view('organizer.sessions.edit', compact(
            'organizer',
            'event',
            'rooms',
            'session'
        ));
    }

    public function update(
        StoreSessionRequest $request,
        int $eventId,
        int $sessionId
    ): RedirectResponse {
        $event = $this->findOwnedEvent($eventId);
        $session = $this->findEventSession($event, $sessionId);
        $data = $request->validated();

        $room = $event->rooms()->findOrFail($data['room_id']);

        $start = $this->normalizeDateTime($data['start']);
        $end = $this->normalizeDateTime($data['end']);

        if ($this->hasRoomConflict(
            $room,
            $start,
            $end,
            $session->id
        )) {
            return back()
                ->withInput()
                ->with('error', 'Room already booked during this time');
        }

        $session->update([
            'room_id' => $room->id,
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'speaker' => trim($data['speaker']),
            'start' => $start,
            'end' => $end,
            'type' => strtolower($data['type'] ?? $session->type),
            'cost' => $data['cost'] ?? null,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Session successfully updated');
    }
}