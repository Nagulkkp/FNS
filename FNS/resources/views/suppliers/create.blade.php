@extends('layouts.app')
@section('title', 'Add Supplier')

@section('content')
    @php $suppCreateBack = safe_return_url(route('suppliers.index')); @endphp
    <x-page-header title="New Supplier" icon="bi-truck">
        <a href="{{ $suppCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('suppliers.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('suppliers.store') }}" method="POST">
                @include('suppliers._form', ['submit' => 'Create Supplier'])
            </form>
        </div>
    </div>
@endsection
