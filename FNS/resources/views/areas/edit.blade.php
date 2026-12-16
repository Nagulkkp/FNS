@extends('layouts.app')
@section('title', 'Edit Area')

@section('content')
    @php $areaEditBack = safe_return_url(route('areas.index')); @endphp
    <x-page-header title="Edit Area" :subtitle="$area->code" icon="bi-geo-alt">
        <a href="{{ $areaEditBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('areas.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card" style="max-width:700px">
        <div class="card-body">
            <form action="{{ route('areas.update', $area) }}" method="POST">
                @csrf @method('PUT')
                @include('areas._form', ['submit' => 'Update Area'])
            </form>
        </div>
    </div>
@endsection
