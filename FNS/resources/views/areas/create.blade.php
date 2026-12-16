@extends('layouts.app')
@section('title', 'Add Area')

@section('content')
    @php $areaCreateBack = safe_return_url(route('areas.index')); @endphp
    <x-page-header title="New Area" icon="bi-geo-alt">
        <a href="{{ $areaCreateBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('areas.index') }}">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </x-page-header>
    <div class="card" style="max-width:700px">
        <div class="card-body">
            <form action="{{ route('areas.store') }}" method="POST">
                @include('areas._form', ['submit' => 'Create Area'])
            </form>
        </div>
    </div>
@endsection
