@extends('organizer.layout')

@section('content')
<div class="border-bottom pb-2 mb-4">
    <h2 class="m-0">{{ $event->name }}</h2>
    <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
</div>

<h4 class="mb-3">Room Capacity</h4>

<canvas id="roomCapacityChart" height="110"></canvas>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    const rows = @json($chartRows);
    const labels = rows.map(r => r.label);
    const attendees = rows.map(r => r.attendees);
    const capacities = rows.map(r => r.capacity);
    const attendeeColors = rows.map(r => r.exceeded ? 'rgba(220, 53, 69, 0.7)' : 'rgba(130, 200, 120, 0.7)');

    const ctx = document.getElementById('roomCapacityChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Attendees',
                    data: attendees,
                    backgroundColor: attendeeColors,
                },
                {
                    label: 'Capacity',
                    data: capacities,
                    backgroundColor: 'rgba(110, 168, 254, 0.7)',
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                x: {
                    title: { display: true, text: 'Sessions' }
                },
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Capacity' }
                }
            }
        }
    });
})();
</script>
@endpush