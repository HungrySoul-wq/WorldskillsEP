@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">{{ $event->name }}</h2>
    <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
</div>

<h4 class="mb-3">Create new session</h4>

<form method="POST" action="{{ route('organizer.sessions.store', $event->id) }}" class="col-md-8 p-0">
    @csrf
    <div class="mb-3">
        <label class="form-label">Type</label>
        <select name="type" class="form-select">
            <option value="talk" {{ old('type') === 'talk' ? 'selected' : '' }}>Talk</option>
            <option value="workshop" {{ old('type') === 'workshop' ? 'selected' : '' }}>Workshop</option>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Title</label>
        <input type="text" name="title" value="{{ old('title') }}" class="form-control @error('title') is-invalid @enderror">
        @error('title')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Speaker</label>
        <input type="text" name="speaker" value="{{ old('speaker') }}" class="form-control @error('speaker') is-invalid @enderror">
        @error('speaker')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Room</label>
        <select name="room_id" class="form-select">
            @foreach($rooms as $r)
                <option value="{{ $r->id }}" {{ (int) old('room_id') === (int) $r->id ? 'selected' : '' }}>
                    {{ $r->name }} / {{ optional($r->channel)->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Cost</label>
        <input type="number" step="0.01" name="cost" value="{{ old('cost', 0) }}" class="form-control">
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label">Start</label>
            <input type="text" name="start" value="{{ old('start') }}" placeholder="yyyy-mm-dd HH:MM" class="form-control @error('start') is-invalid @enderror">
            @error('start')<div class="field-error">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label">End</label>
            <input type="text" name="end" value="{{ old('end') }}" placeholder="yyyy-mm-dd HH:MM" class="form-control @error('end') is-invalid @enderror">
            @error('end')<div class="field-error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
        @error('description')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary">Save session</button>
    <a href="{{ route('organizer.events.show', $event->id) }}" class="btn btn-link">Cancel</a>
</form>
@endsection