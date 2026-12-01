@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">{{ $event->name }}</h2>
    <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
</div>

<h4 class="mb-3">Create new ticket</h4>

<form method="POST" action="{{ route('organizer.tickets.store', $event->id) }}" class="col-md-6 p-0">
    @csrf
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Cost</label>
        <input type="number" step="0.01" name="cost" value="{{ old('cost', 0) }}" class="form-control @error('cost') is-invalid @enderror">
        @error('cost')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="mb-3">
        <label class="form-label">Special Validity</label>
        <select name="special_validity" class="form-select">
            <option value="none" {{ old('special_validity') === 'none' ? 'selected' : '' }}>None</option>
            <option value="amount" {{ old('special_validity') === 'amount' ? 'selected' : '' }}>Limited amount</option>
            <option value="date" {{ old('special_validity') === 'date' ? 'selected' : '' }}>Valid until date</option>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Maximum amount of tickets to be sold</label>
        <input type="number" name="max_amount" value="{{ old('max_amount', 0) }}" class="form-control">
    </div>

    <div class="mb-3">
        <label class="form-label">Tickets can be sold until</label>
        <input type="text" name="valid_until" value="{{ old('valid_until') }}" placeholder="yyyy-mm-dd HH:MM" class="form-control">
    </div>

    <button type="submit" class="btn btn-primary">Save ticket</button>
    <a href="{{ route('organizer.events.show', $event->id) }}" class="btn btn-link">Cancel</a>
</form>
@endsection