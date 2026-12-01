@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">{{ $event->name }}</h2>
    <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
</div>

<h4 class="mb-3">Create new room</h4>

<form method="POST" action="{{ route('organizer.rooms.store', $event->id) }}" class="col-md-6 p-0">
    @csrf
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Channel</label>
        <select name="channel_id" class="form-select">
            @foreach($channels as $ch)
                <option value="{{ $ch->id }}" {{ (int) old('channel_id') === (int) $ch->id ? 'selected' : '' }}>
                    {{ $ch->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Capacity</label>
        <input type="number" name="capacity" value="{{ old('capacity') }}" class="form-control @error('capacity') is-invalid @enderror">
        @error('capacity')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary">Save room</button>
    <a href="{{ route('organizer.events.show', $event->id) }}" class="btn btn-link">Cancel</a>
</form>
@endsection