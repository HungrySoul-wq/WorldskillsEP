<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EventController extends Controller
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

    public function index(): View
    {
        $organizer = $this->currentOrganizer();

        $events = $organizer->events()
            ->withCount('registrations')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        return view('organizer.events.index', compact(
            'organizer',
            'events'
        ));
    }

    public function create(): View
    {
        $organizer = $this->currentOrganizer();

        return view('organizer.events.create', compact('organizer'));
    }

    public function store(Request $request): RedirectResponse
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
        } elseif ($organizer->events()->where('slug', $slug)->exists()) {
            $errors['slug'] = 'Slug is already used';
        }

        if (
            $date === '' ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !$this->isValidDate($date)
        ) {
            $errors['date'] = 'Date is required (yyyy-mm-dd).';
        }

        if ($errors !== []) {
            return back()->withInput()->withErrors($errors);
        }

        $event = $organizer->events()->create([
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Event successfully created');
    }

    public function show(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $tickets = $event->tickets()
            ->withCount('registrations')
            ->orderBy('id')
            ->get()
            ->map(function ($ticket) {
                return [
                    'model' => $ticket,
                    'validity_text' => $this->parseSpecialValidity(
                        $ticket->special_validity
                    )['description'],
                ];
            });

        $channels = $event->channels()
            ->with(['rooms.sessions'])
            ->orderBy('id')
            ->get()
            ->map(function ($channel) {
                return [
                    'model' => $channel,
                    'rooms_count' => $channel->rooms->count(),
                    'sessions_count' => $channel->rooms->sum(
                        fn ($room) => $room->sessions->count()
                    ),
                ];
            });

        $rooms = $event->rooms()
            ->with('channel')
            ->orderBy('id')
            ->get();

        $sessions = $event->rooms()
            ->with(['sessions' => function ($query) {
                $query->with('room.channel')
                    ->orderBy('start')
                    ->orderBy('id');
            }])
            ->get()
            ->flatMap(fn ($room) => $room->sessions);

        return view('organizer.events.show', compact(
            'organizer',
            'event',
            'tickets',
            'channels',
            'rooms',
            'sessions'
        ));
    }

    public function edit(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        return view('organizer.events.edit', compact(
            'organizer',
            'event'
        ));
    }

    public function update(Request $request, int $eventId): RedirectResponse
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
            $organizer->events()
                ->where('slug', $slug)
                ->whereKeyNot($event->getKey())
                ->exists()
        ) {
            $errors['slug'] = 'Slug is already used';
        }

        if (
            $date === '' ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ||
            !$this->isValidDate($date)
        ) {
            $errors['date'] = 'Date is required (yyyy-mm-dd).';
        }

        if ($errors !== []) {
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

    private function isValidDate(string $value): bool
    {
        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value);

            return $date !== false && $date->format('Y-m-d') === $value;
        } catch (\Throwable) {
            return false;
        }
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
                    $date = Carbon::parse($decoded['date']);

                    return [
                        'description' => 'Available until ' .
                            $date->format('F j, Y'),
                    ];
                } catch (\Throwable) {
                    return [
                        'description' => 'Available until ' . $decoded['date'],
                    ];
                }
            }

            if ($decoded['type'] === 'amount' && isset($decoded['amount'])) {
                return [
                    'description' => (int) $decoded['amount'] .
                        ' tickets available',
                ];
            }
        }

        return ['description' => $raw];
    }
}