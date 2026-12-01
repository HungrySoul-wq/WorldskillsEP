<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>WorldSkills Event Platform</title>
    <link rel="stylesheet" href="/assets/css/bootstrap.css">
    <link rel="stylesheet" href="/assets/css/custom.css">
    <style>
        .card-box { border: 1px solid #dee2e6; border-radius: 4px; padding: 15px; margin-bottom: 15px; background: #fff; }
        .field-error { color: #dc3545; font-size: 0.875rem; margin-top: 4px; }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark sticky-top px-3">
    <a class="navbar-brand" href="{{ route('organizer.events.index') }}">Event Platform</a>
    <span class="navbar-text text-light">WorldSkills</span>
    @if(isset($organizer))
        <div class="d-flex align-items-center" style="gap: 12px;">
            <span class="text-light small">{{ $organizer->name }}</span>
            <form method="POST" action="{{ route('organizer.logout') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light">Sign out</button>
            </form>
        </div>
    @endif
</nav>

<div class="container-fluid">
    <div class="row">
        @if(isset($organizer))
            <aside class="col-md-3 col-lg-2 bg-light border-end py-3" style="min-height: calc(100vh - 56px);">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('organizer.events.index') }}">Manage Events</a>
                    </li>
                    @if(isset($event))
                        <li class="text-uppercase text-muted small px-3 mt-3">{{ strtoupper($event->name) }}</li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('organizer.events.show', $event->id) }}">Overview</a>
                        </li>
                        <li class="text-uppercase text-muted small px-3 mt-3">REPORTS</li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('organizer.reports.room-capacity', $event->id) }}">Room capacity</a>
                        </li>
                    @endif
                </ul>
            </aside>
            <main class="col-md-9 col-lg-10 py-4 px-4">
                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        @else
            <main class="col-12 py-4 px-4">
                @yield('content')
            </main>
        @endif
    </div>
</div>

@stack('scripts')
</body>
</html>