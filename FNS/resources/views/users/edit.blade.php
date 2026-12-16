@extends('layouts.app')
@section('title', 'Edit User')

@section('content')
    @php $userEditBack = safe_return_url(route('users.index')); @endphp
    <x-page-header title="Edit User" :subtitle="$user->name" icon="bi-person-badge">
        <a href="{{ $userEditBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('users.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('users.update', $user) }}" method="POST">
                @method('PUT')
                @include('users._form', ['submit' => 'Update User'])
            </form>
        </div>
    </div>
@endsection
