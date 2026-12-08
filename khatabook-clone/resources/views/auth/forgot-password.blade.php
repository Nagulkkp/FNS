@extends('layouts.guest')
@section('title', 'Forgot Password')

@section('content')
    <h5 class="fw-bold mb-2">Forgot password?</h5>
    <p class="text-muted small">Enter your email and we'll send you a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <button class="btn btn-brand w-100">Send reset link</button>
    </form>
    <p class="text-center mt-3 mb-0 small"><a href="{{ route('login') }}">Back to login</a></p>
@endsection
