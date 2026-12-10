@extends('layouts.guest')
@section('title', 'Login')

@section('content')
    <h5 class="fw-bold mb-3">Sign in to your account</h5>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input type="checkbox" name="remember" id="remember" value="1" class="form-check-input" @checked(old('remember'))>
                <label for="remember" class="form-check-label">Remember me</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
        </div>
        @error('remember') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
        <button type="submit" class="btn btn-brand w-100">Login</button>
    </form>
    <p class="text-center mt-3 mb-0 small">Don't have an account? <a href="{{ route('register') }}">Register</a></p>
@endsection
