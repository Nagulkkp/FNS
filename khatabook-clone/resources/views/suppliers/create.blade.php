@extends('layouts.app')
@section('title', 'Add Supplier')

@section('content')
    <x-page-header title="New Supplier" icon="bi-truck">
        <a href="{{ route('suppliers.index') }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Suppliers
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
