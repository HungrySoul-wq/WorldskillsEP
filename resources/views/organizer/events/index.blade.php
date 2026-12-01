@extends('organizer.layout')

@section('content')
<div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-4">
    <h2 class="m-0">Manage Events</h2>
    <a href="{{ route('organizer.events.create') }}" class="btn btn-outline-secondary">Create new event</a>
</div>

<div class="row">
    @forelse($events as $item)
        <div class="col-md-4">
            <div class="card-box">
                <h5 class="mb-1">
                    <a href="{{ route('organizer.events.show', $item->id) }}">{{ $item->name }}</a>
                </h5>
                <div class="text-muted small mb-3">{{ \Illuminate\Support\Carbon::parse($item->date)->format('F j, Y') }}</div>
                <div class="border-top pt-2 small">
                    <a href="{{ route('organizer.events.show', $item->id) }}">{{ number_format((int) $item->registrations_count) }} registrations</a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <p class="text-muted">No events found.</p>
        </div>
    @endforelse
</div>
@endsection