@extends('organizer.layout')

@section('content')
<div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-4">
    <div>
        <h2 class="m-0">{{ $event->name }}</h2>
        <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
    </div>
    <a href="{{ route('organizer.events.edit', $event->id) }}" class="btn btn-outline-secondary">Edit event</a>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="m-0">Tickets</h4>
    <a href="{{ route('organizer.tickets.create', $event->id) }}" class="btn btn-sm btn-outline-secondary">Create new ticket</a>
</div>
<div class="row mb-4">
    @forelse($tickets as $t)
        <div class="col-md-4">
            <div class="card-box">
                <div class="fw-bold">{{ $t['model']->name }}</div>
                <div>{{ number_format((float) $t['model']->cost, 0) }}.-</div>
                @if($t['validity_text'])
                    <div class="text-muted small mt-1">{{ $t['validity_text'] }}</div>
                @endif
            </div>
        </div>
    @empty
        <div class="col-12"><p class="text-muted small">No tickets yet.</p></div>
    @endforelse
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="m-0">Sessions</h4>
    <a href="{{ route('organizer.sessions.create', $event->id) }}" class="btn btn-sm btn-outline-secondary">Create new session</a>
</div>
<table class="table table-bordered table-striped mb-4">
    <thead>
    <tr>
        <th>Time</th>
        <th>Type</th>
        <th>Title</th>
        <th>Speaker</th>
        <th>Channel</th>
    </tr>
    </thead>
    <tbody>
    @forelse($sessions as $s)
        <tr>
            <td>{{ \Illuminate\Support\Carbon::parse($s->start)->format('H:i') }} - {{ \Illuminate\Support\Carbon::parse($s->end)->format('H:i') }}</td>
            <td>{{ ucfirst((string) $s->type) }}</td>
            <td><a href="{{ route('organizer.sessions.edit', [$event->id, $s->id]) }}">{{ $s->title }}</a></td>
            <td>{{ $s->speaker }}</td>
            <td>{{ optional(optional($s->room)->channel)->name }} / {{ optional($s->room)->name }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-muted">No sessions yet.</td></tr>
    @endforelse
    </tbody>
</table>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="m-0">Channels</h4>
    <a href="{{ route('organizer.channels.create', $event->id) }}" class="btn btn-sm btn-outline-secondary">Create new channel</a>
</div>
<div class="row mb-4">
    @forelse($channels as $ch)
        <div class="col-md-4">
            <div class="card-box">
                <div class="fw-bold">{{ $ch['model']->name }}</div>
                <div class="text-muted small">{{ $ch['sessions_count'] }} sessions, {{ $ch['rooms_count'] }} rooms</div>
            </div>
        </div>
    @empty
        <div class="col-12"><p class="text-muted small">No channels yet.</p></div>
    @endforelse
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h4 class="m-0">Rooms</h4>
    <a href="{{ route('organizer.rooms.create', $event->id) }}" class="btn btn-sm btn-outline-secondary">Create new room</a>
</div>
<table class="table table-bordered table-striped">
    <thead>
    <tr>
        <th>Name</th>
        <th>Capacity</th>
    </tr>
    </thead>
    <tbody>
    @forelse($rooms as $r)
        <tr>
            <td>{{ $r->name }}</td>
            <td>{{ number_format((int) $r->capacity) }}</td>
        </tr>
    @empty
        <tr><td colspan="2" class="text-muted">No rooms yet.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection