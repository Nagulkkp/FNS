@extends('layouts.app')
@section('title', 'Add User')

@section('content')
    <x-page-header title="New User" icon="bi-person-badge">
        <a href="{{ route('users.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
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
