@extends('layouts.app')
@section('title', 'Edit Customer')

@section('content')
    @php
        $profileParams = array_filter([
            'customer'  => $customer->id,
            'from'      => request()->query('from'),
            'return_to' => request()->query('return_to'),
        ], fn ($v) => $v !== null && $v !== '');
    @endphp
    <x-page-header title="Edit Customer" :subtitle="$customer->name" icon="bi-person-gear">
        <a href="{{ route('customers.show', $profileParams) }}"
           class="btn btn-soft btn-sm"
           data-smart-back
           data-fallback-url="{{ route('customers.show', $profileParams) }}">
            <i class="bi bi-arrow-left me-1"></i> Back to Customer
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('customers.update', $customer) }}" method="POST">
                @method('PUT')
                @if(request()->filled('from'))
                    <input type="hidden" name="from" value="{{ request()->query('from') }}">
                @endif
                @if(request()->filled('return_to'))
                    <input type="hidden" name="return_to" value="{{ request()->query('return_to') }}">
                @endif
                @include('customers._form', ['submit' => 'Update Customer'])
            </form>
        </div>
    </div>
@endsection
