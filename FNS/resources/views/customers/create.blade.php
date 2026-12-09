@extends('layouts.app')
@section('title', 'Add Customer')

@section('content')
    <x-page-header title="New Customer" icon="bi-person-plus">
        <a href="{{ route('customers.index') }}" class="btn btn-soft btn-sm">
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
