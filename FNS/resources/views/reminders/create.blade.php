@extends('layouts.app')
@section('title', 'New Reminder')

@section('content')
    @php $remCreateBack = safe_return_url(route('reminders.index')); @endphp
    <x-page-header title="Create Payment Reminder" icon="bi-bell">
        <a href="{{ $remCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('reminders.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card">
        <div class="card-body">
            <form action="{{ route('reminders.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select @error('customer_id') is-invalid @enderror" required>
                            <option value="">Select customer</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $presetCustomer)==$c->id)>{{ $c->name }} ({{ money($c->current_balance) }})</option>
                            @endforeach
                        </select>
                        @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Reminder Date <span class="text-danger">*</span></label>
                        <input type="date" name="reminder_date" value="{{ old('reminder_date', now()->toDateString()) }}" class="form-control @error('reminder_date') is-invalid @enderror" required>
                        @error('reminder_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Message <span class="text-danger">*</span></label>
                        <textarea name="message" rows="3" class="form-control @error('message') is-invalid @enderror" required>{{ old('message', 'This is a friendly reminder to clear your pending dues.') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-brand">Create Reminder</button>
                    <a href="{{ route('reminders.index') }}" class="btn btn-soft">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
