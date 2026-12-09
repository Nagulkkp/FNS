@extends('layouts.app')
@section('title', 'Edit Supplier')

@section('content')
    <x-page-header title="Edit Supplier" :subtitle="$supplier->name" icon="bi-truck">
        <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-soft btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Supplier
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('suppliers.update', $supplier) }}" method="POST">
                @method('PUT')
                @include('suppliers._form', ['submit' => 'Update Supplier'])
            </form>
        </div>
    </div>
@endsection
