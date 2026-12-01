@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">{{ $event->name }}</h2>
    <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
</div>

<h4 class="mb-3">Create new channel</h4>

<form method="POST" action="{{ route('organizer.channels.store', $event->id) }}" class="col-md-6 p-0">
    @csrf
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary">Save channel</button>
    <a href="{{ route('organizer.events.show', $event->id) }}" class="btn btn-link">Cancel</a>
</form>
@endsection