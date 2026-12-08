@extends('layouts.app')
@section('title', 'Add Area')

@section('content')
    <x-page-header title="New Area" icon="bi-geo-alt">
        <a href="{{ route('areas.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Areas
        </a>
    </x-page-header>
    <div class="card" style="max-width:700px">
        <div class="card-body">
            <form action="{{ route('areas.store') }}" method="POST">
                @include('areas._form', ['submit' => 'Create Area'])
            </form>
        </div>
    </div>
@endsection
