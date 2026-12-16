@extends('layouts.app')
@section('title', 'Add User')

@section('content')
    @php $userCreateBack = safe_return_url(route('users.index')); @endphp
    <x-page-header title="New User" icon="bi-person-badge">
        <a href="{{ $userCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('users.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('users.store') }}" method="POST">
                @include('users._form', ['submit' => 'Create User'])
            </form>
        </div>
    </div>
@endsection
