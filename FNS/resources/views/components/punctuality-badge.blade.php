@props(['punctuality' => null, 'txn' => null])
@php
    $p = $punctuality ?? ($txn?->punctuality ?? null);
@endphp
@if($p)
    @php
        $title = $p['previous_time']
            ? "Collected at {$p['current_time']} (Previous: {$p['previous_time']} on {$p['previous_date']})"
            : "Collected at {$p['current_time']}";
    @endphp
    <span {{ $attributes->merge(['class' => 'badge ' . $p['badge_class']]) }}
          style="font-size:.66rem;font-weight:600"
          title="{{ $title }}">
        {{ $p['label'] }}
    </span>
@endif
