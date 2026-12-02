<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreTicketRequest;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TicketController extends Controller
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

        return view('organizer.tickets.create', compact(
            'organizer',
            'event'
        ));
    }

    public function store(
        StoreTicketRequest $request,
        int $eventId
    ): RedirectResponse {
        $event = $this->findOwnedEvent($eventId);
        $data = $request->validated();

        $validityType = $data['special_validity'] ?? 'none';

        $specialValidity = match ($validityType) {
            'amount' => json_encode([
                'type' => 'amount',
                'amount' => (int) $data['max_amount'],
            ]),
            'date' => json_encode([
                'type' => 'date',
                'date' => $data['valid_until'],
            ]),
            default => null,
        };

        $event->tickets()->create([
            'name' => trim($data['name']),
            'cost' => (float) ($data['cost'] ?? 0),
            'special_validity' => $specialValidity,
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Ticket successfully created');
    }
}