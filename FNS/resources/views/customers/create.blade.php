@extends('layouts.app')
@section('title', 'Add Customer')

@section('content')
    @php $custCreateBack = safe_return_url(route('customers.index')); @endphp
    <x-page-header title="New Customer" icon="bi-person-plus">
        <a href="{{ $custCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('customers.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back to Customers
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('customers.store') }}" method="POST">
                @include('customers._form', ['submit' => 'Create Customer'])
            </form>
        </div>
    </div>
@endsection
