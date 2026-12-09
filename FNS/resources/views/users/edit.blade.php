@extends('layouts.app')
@section('title', 'Edit User')

@section('content')
    <x-page-header title="Edit User" :subtitle="$user->name" icon="bi-person-badge">
        <a href="{{ route('users.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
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
