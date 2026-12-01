@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">Manage Events</h2>
</div>

<h4 class="mb-3">Create new event</h4>

<form method="POST" action="{{ route('organizer.events.store') }}" class="col-md-6 p-0">
    @csrf
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Slug</label>
        <input type="text" name="slug" value="{{ old('slug') }}" class="form-control @error('slug') is-invalid @enderror">
        @error('slug')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Date</label>
        <input type="text" name="date" value="{{ old('date') }}" placeholder="yyyy-mm-dd" class="form-control @error('date') is-invalid @enderror">
        @error('date')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <button type="submit" class="btn btn-primary">Save event</button>
    <a href="{{ route('organizer.events.index') }}" class="btn btn-link">Cancel</a>
</form>
@endsection