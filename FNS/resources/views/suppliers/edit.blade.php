@extends('layouts.app')
@section('title', 'Edit Supplier')

@section('content')
    @php $suppEditBack = safe_return_url(route('suppliers.show', $supplier)); @endphp
    <x-page-header title="Edit Supplier" :subtitle="$supplier->name" icon="bi-truck">
        <a href="{{ $suppEditBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('suppliers.show', $supplier) }}">
            <i class="bi bi-arrow-left me-1"></i> Back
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
