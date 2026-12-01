@extends('organizer.layout')

@section('content')
<div class="row justify-content-center mt-5">
    <div class="col-md-4">
        <h3 class="mb-3">WorldSkills Event Platform</h3>
        <h5 class="mb-3 text-muted">Please sign in</h5>

        @if(session('login_error'))
            <div class="alert alert-danger">{{ session('login_error') }}</div>
        @endif

        <form method="POST" action="{{ route('organizer.login.submit') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign in</button>
        </form>
    </div>
</div>
@endsection