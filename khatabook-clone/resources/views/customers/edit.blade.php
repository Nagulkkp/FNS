@extends('layouts.app')
@section('title', 'Edit Customer')

@section('content')
    <x-page-header title="Edit Customer" :subtitle="$customer->name" icon="bi-person-gear">
        <a href="{{ route('customers.show', $customer) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Customer
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('customers.update', $customer) }}" method="POST">
                @method('PUT')
                @include('customers._form', ['submit' => 'Update Customer'])
            </form>
        </div>
    </div>
@endsection
