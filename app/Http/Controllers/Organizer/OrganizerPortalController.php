<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ConferenceSession;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Room;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class OrganizerPortalController extends Controller
{
    private function guard()
    {
        return Auth::guard('organizer');
    }

    private function currentOrganizer(): Organizer
    {
        /** @var Organizer $organizer */
        $organizer = $this->guard()->user();
        return $organizer;
    }

    private function findOwnedEvent(int $eventId): Event
    {
        $organizer = $this->currentOrganizer();

        return Event::where('id', $eventId)
            ->where('organizer_id', $organizer->id)
            ->firstOrFail();
    }

    public function showLogin(): View|RedirectResponse
    {
        if ($this->guard()->check()) {
            return redirect()->route('organizer.events.index');
        }

        return view('organizer.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $email = trim((string) $request->input('email'));
        $password = (string) $request->input('password');

        $organizer = Organizer::where('email', $email)->first();

        $validPassword = false;
        if ($organizer && $organizer->password_hash) {
            $hash = (string) $organizer->password_hash;
            if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$argon2')) {
                $validPassword = Hash::check($password, $hash);
            } else {
                $validPassword = hash_equals($hash, md5($password)) || hash_equals($hash, $password);
            }
        }

        if (!$organizer || !$validPassword) {
            return back()
                ->withInput($request->only('email'))
                ->with('login_error', 'Email or password not correct');
        }

        $this->guard()->login($organizer);
        $request->session()->regenerate();

        return redirect()->route('organizer.events.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('organizer.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function eventsIndex(): View
    {
        $organizer = $this->currentOrganizer();

        $events = Event::where('organizer_id', $organizer->id)
            ->withCount('registrations')
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('organizer.events.index', [
            'organizer' => $organizer,
            'events' => $events,
        ]);
    }

    public function createEvent(): View
    {
        $organizer = $this->currentOrganizer();

        return view('organizer.events.create', [
            'organizer' => $organizer,
        ]);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $organizer = $this->currentOrganizer();

        $name = trim((string) $request->input('name', ''));
        $slug = trim((string) $request->input('slug', ''));
        $date = trim((string) $request->input('date', ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            $errors['slug'] = "Slug must not be empty and only contain a-z, 0-9 and '-'";
        } elseif (
            Event::where('organizer_id', $organizer->id)
                ->where('slug', $slug)
                ->exists()
        ) {
            $errors['slug'] = 'Slug is already used';
        }
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors['date'] = 'Date is required (yyyy-mm-dd).';
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        $event = Event::create([
            'organizer_id' => $organizer->id,
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Event successfully created');
    }

    public function showEvent(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $tickets = EventTicket::where('event_id', $event->id)
            ->withCount('registrations')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (EventTicket $ticket) {
                $parsed = $this->parseSpecialValidity($ticket->special_validity);
                return [
                    'model' => $ticket,
                    'validity_text' => $parsed['description'],
                ];
            });

        $channels = Channel::where('event_id', $event->id)
            ->with(['rooms.sessions'])
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Channel $channel) {
                $roomsCount = $channel->rooms->count();
                $sessionsCount = $channel->rooms->sum(fn(Room $r) => $r->sessions->count());
                return [
                    'model' => $channel,
                    'sessions_count' => $sessionsCount,
                    'rooms_count' => $roomsCount,
                ];
            });

        $rooms = Room::whereIn('channel_id', $event->channels()->pluck('id'))
            ->with('channel')
            ->orderBy('id', 'asc')
            ->get();

        $sessions = ConferenceSession::whereIn('room_id', $rooms->pluck('id'))
            ->with('room.channel')
            ->orderBy('start', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return view('organizer.events.show', [
            'organizer' => $organizer,
            'event' => $event,
            'tickets' => $tickets,
            'channels' => $channels,
            'rooms' => $rooms,
            'sessions' => $sessions,
        ]);
    }

    public function editEvent(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        return view('organizer.events.edit', [
            'organizer' => $organizer,
            'event' => $event,
        ]);
    }

    public function updateEvent(Request $request, int $eventId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $name = trim((string) $request->input('name', ''));
        $slug = trim((string) $request->input('slug', ''));
        $date = trim((string) $request->input('date', ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            $errors['slug'] = "Slug must not be empty and only contain a-z, 0-9 and '-'";
        } elseif (
            Event::where('organizer_id', $organizer->id)
                ->where('slug', $slug)
                ->where('id', '!=', $event->id)
                ->exists()
        ) {
            $errors['slug'] = 'Slug is already used';
        }
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $errors['date'] = 'Date is required (yyyy-mm-dd).';
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        $event->update([
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Event successfully updated');
    }

    public function createTicket(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        return view('organizer.tickets.create', [
            'organizer' => $organizer,
            'event' => $event,
        ]);
    }

    public function storeTicket(Request $request, int $eventId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $name = trim((string) $request->input('name', ''));
        $costRaw = $request->input('cost', 0);
        $validityType = (string) $request->input('special_validity', 'none');
        $maxAmount = $request->input('max_amount');
        $validUntil = trim((string) $request->input('valid_until', ''));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Name is required.';
        }
        if ($costRaw === null || $costRaw === '' || !is_numeric($costRaw)) {
            $errors['cost'] = 'Cost is required.';
        }

        $specialValidity = null;
        if ($validityType === 'amount') {
            $specialValidity = json_encode([
                'type' => 'amount',
                'amount' => (int) $maxAmount,
            ]);
        } elseif ($validityType === 'date' && $validUntil !== '') {
            $specialValidity = json_encode([
                'type' => 'date',
                'date' => $validUntil,
            ]);
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        EventTicket::create([
            'event_id' => $event->id,
            'name' => $name,
            'cost' => (float) $costRaw,
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Ticket successfully created');
    }

    public function createSession(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $rooms = Room::whereIn('channel_id', $event->channels()->pluck('id'))
            ->with('channel')
            ->orderBy('id', 'asc')
            ->get();

        return view('organizer.sessions.create', [
            'organizer' => $organizer,
            'event' => $event,
            'rooms' => $rooms,
        ]);
    }

    public function storeSession(Request $request, int $eventId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $allowedRoomIds = Room::whereIn('channel_id',$event->channels()->pluck('id'))->pluck('id')->toArray();

        $type = trim((string)$request->input('type', 'talk'));
        $title = trim((string)$request->input('title', ''));
        $speaker = trim((string)$request->input('speaker', ''));
        $roomId = (int)$request->input('room_id', 0);
        $costRaw =$request->input('cost');
        $startRaw = trim((string)$request->input('start', ''));
        $endRaw = trim((string)$request->input('end', ''));
        $description = trim((string)$request->input('description', ''));

        $errors = [];
        if ($title === '') {$errors['title'] = 'Title is required.';
        }
        if ($speaker === '') {$errors['speaker'] = 'Speaker is required.';
        }
        if (!in_array($roomId, $allowedRoomIds, true)) {$errors['room_id'] = 'Room is required.';
        }
        if ($startRaw === '') {$errors['start'] = 'Start is required.';
        }
        if ($endRaw === '') {$errors['end'] = 'End is required.';
        }
        if ($description === '') {$errors['description'] = 'Description is required.';
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        $startDt =$this->normalizeDateTime($startRaw);$endDt = $this->normalizeDateTime($endRaw);

        if ($this->hasRoomConflict($roomId, $startDt,$endDt, null)) {
            return back()->withInput()->with('error', 'Room already booked during this time');
        }

        ConferenceSession::create([
            'room_id' => $roomId,
            'title' => $title,
            'description' => $description,
            'speaker' => $speaker,
            'start' => $startDt,
            'end' => $endDt,
            'type' => strtolower($type),
            'cost' => ($costRaw === null || $costRaw === '') ? null : (float) $costRaw,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Session successfully created');
    }

    public function editSession(int $eventId, int$sessionId): View
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $rooms = Room::whereIn('channel_id',$event->channels()->pluck('id'))
            ->with('channel')
            ->orderBy('id', 'asc')
            ->get();

        $session = ConferenceSession::where('id',$sessionId)
            ->whereIn('room_id', $rooms->pluck('id'))
            ->firstOrFail();

        return view('organizer.sessions.edit', [
            'organizer' => $organizer,
            'event' => $event,
            'rooms' => $rooms,
            'session' => $session,
        ]);
    }

    public function updateSession(Request $request, int $eventId, int$sessionId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $allowedRoomIds = Room::whereIn('channel_id',$event->channels()->pluck('id'))->pluck('id')->toArray();

        $session = ConferenceSession::where('id',$sessionId)
            ->whereIn('room_id', $allowedRoomIds)
            ->firstOrFail();

        $type = trim((string) $request->input('type',$session->type));
        $title = trim((string)$request->input('title', ''));
        $speaker = trim((string)$request->input('speaker', ''));
        $roomId = (int)$request->input('room_id', 0);
        $costRaw =$request->input('cost');
        $startRaw = trim((string)$request->input('start', ''));
        $endRaw = trim((string)$request->input('end', ''));
        $description = trim((string)$request->input('description', ''));

        $errors = [];
        if ($title === '') {$errors['title'] = 'Title is required.';
        }
        if ($speaker === '') {$errors['speaker'] = 'Speaker is required.';
        }
        if (!in_array($roomId, $allowedRoomIds, true)) {$errors['room_id'] = 'Room is required.';
        }
        if ($startRaw === '') {$errors['start'] = 'Start is required.';
        }
        if ($endRaw === '') {$errors['end'] = 'End is required.';
        }
        if ($description === '') {$errors['description'] = 'Description is required.';
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        $startDt =$this->normalizeDateTime($startRaw);$endDt = $this->normalizeDateTime($endRaw);

        if ($this->hasRoomConflict($roomId,$startDt, $endDt,$session->id)) {
            return back()->withInput()->with('error', 'Room already booked during this time');
        }

        $session->update([
            'room_id' => $roomId,
            'title' => $title,
            'description' => $description,
            'speaker' => $speaker,
            'start' => $startDt,
            'end' => $endDt,
            'type' => strtolower($type),
            'cost' => ($costRaw === null || $costRaw === '') ? null : (float) $costRaw,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Session successfully updated');
    }

    public function createChannel(int $eventId): View
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        return view('organizer.channels.create', [
            'organizer' => $organizer,
            'event' => $event,
        ]);
    }

    public function storeChannel(Request $request, int$eventId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $name = trim((string)$request->input('name', ''));
        if ($name === '') {
            return back()->withInput()->withErrors(['name' => 'Name is required.']);
        }

        Channel::create([
            'event_id' => $event->id,
            'name' => $name,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Channel successfully created');
    }

    public function createRoom(int $eventId): View
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $channels = Channel::where('event_id',$event->id)->orderBy('id', 'asc')->get();

        return view('organizer.rooms.create', [
            'organizer' => $organizer,
            'event' => $event,
            'channels' => $channels,
        ]);
    }

    public function storeRoom(Request $request, int$eventId): RedirectResponse
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $allowedChannelIds = Channel::where('event_id',$event->id)->pluck('id')->toArray();

        $name = trim((string)$request->input('name', ''));
        $channelId = (int)$request->input('channel_id', 0);
        $capacity =$request->input('capacity');

        $errors = [];
        if ($name === '') {$errors['name'] = 'Name is required.';
        }
        if (!in_array($channelId, $allowedChannelIds, true)) {$errors['channel_id'] = 'Channel is required.';
        }
        if ($capacity === null ||$capacity === '' || !is_numeric($capacity)) {$errors['capacity'] = 'Capacity is required.';
        }

        if (!empty($errors)) {
            return back()->withInput()->withErrors($errors);
        }

        Room::create([
            'channel_id' => $channelId,
            'name' => $name,
            'capacity' => (int) $capacity,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Room successfully created');
    }

    public function roomCapacity(int $eventId): View
    {
        $organizer = $this->currentOrganizer();$event = $this->findOwnedEvent($eventId);

        $totalRegistrations = Registration::whereIn(
            'ticket_id',
            EventTicket::where('event_id', $event->id)->pluck('id')
        )->count();

        $rooms = Room::whereIn('channel_id',$event->channels()->pluck('id'))
            ->with(['sessions' => function ($q) {$q->withCount('registrations')->orderBy('start', 'asc');
            }])
            ->orderBy('id', 'asc')
            ->get();

        $chartRows = [];
        foreach ($rooms as$room) {
            $capacity = (int)$room->capacity;
            foreach ($room->sessions as$session) {
                $isWorkshop = strtolower((string)$session->type) === 'workshop';
                $attendees =$isWorkshop ? (int) $session->registrations_count : (int)$totalRegistrations;

                $chartRows[] = [
                    'label' => (string) $session->title,
                    'attendees' => $attendees,
                    'capacity' => $capacity,
                    'exceeded' => $attendees >$capacity,
                ];
            }
        }

        return view('organizer.reports.room-capacity', [
            'organizer' => $organizer,
            'event' => $event,
            'chartRows' => $chartRows,
        ]);
    }

    private function normalizeDateTime(string $value): string
    {
        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return $value;
        }
    }

    private function hasRoomConflict(int $roomId, string $startDt, string$endDt, ?int $ignoreSessionId): bool
    {
        $query = ConferenceSession::where('room_id',$roomId)
            ->where('start', '<', $endDt)
            ->where('end', '>', $startDt);

        if ($ignoreSessionId !== null) {
            $query->where('id', '!=', $ignoreSessionId);
        }

        return $query->exists();
    }

    private function parseSpecialValidity(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return ['description' => null];
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded) && isset($decoded['type'])) {
            if ($decoded['type'] === 'date' && !empty($decoded['date'])) {
                try {
                    $dt = Carbon::parse($decoded['date']);
                    return ['description' => 'Available until ' . $dt->format('F j, Y')];
                } catch (\Throwable) {
                    return ['description' => 'Available until ' . $decoded['date']];
                }
            }
            if ($decoded['type'] === 'amount' && isset($decoded['amount'])) {
                return ['description' => (int) $decoded['amount'] . ' tickets available'];
            }
        }

        return ['description' => $raw];
    }
}