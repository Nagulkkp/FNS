@props([
    'name',
    'size' => 20,
    'stroke' => 2,
    'filled' => false,
])
@php
    static $knownIcons = [
        'home' => 1, 'users' => 1, 'plus' => 1, 'map-pin' => 1, 'navigation' => 1,
        'layout-grid' => 1, 'pencil' => 1, 'pause' => 1, 'play' => 1, 'trash-2' => 1,
        'message-circle' => 1, 'phone' => 1, 'locate-fixed' => 1, 'search' => 1,
        'arrow-left' => 1, 'menu' => 1, 'chevron-left' => 1, 'chevron-right' => 1,
        'check-circle-2' => 1, 'indian-rupee' => 1, 'sliders-horizontal' => 1,
        'bar-chart-2' => 1, 'eye' => 1, 'compass' => 1, 'calendar' => 1,
        'wallet' => 1, 'receipt' => 1, 'truck' => 1, 'arrow-down-left' => 1,
        'arrow-up-right' => 1, 'arrow-left-right' => 1, 'inbox' => 1,
    ];
    $s = (int) $size;
    $sw = $stroke;
    $sym = isset($knownIcons[$name]) ? $name : 'inbox';
    $useSprite = ! $filled && (float) $sw === 2.0;
    $fillAttr = $filled ? 'currentColor' : 'none';
    $duotoneFill = $filled ? 'color-mix(in srgb, currentColor 18%, transparent)' : 'none';
@endphp
@if($useSprite)<svg {{ $attributes->merge(['class' => 'lucide lucide-' . $name]) }} width="{{ $s }}" height="{{ $s }}" viewBox="0 0 24 24" aria-hidden="true"><use href="#lucide-{{ $sym }}"/></svg>@else<svg {{ $attributes->merge(['class' => 'lucide lucide-' . $name]) }}
     xmlns="http://www.w3.org/2000/svg"
     width="{{ $s }}"
     height="{{ $s }}"
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="{{ $sw }}"
     stroke-linecap="round"
     stroke-linejoin="round"
     aria-hidden="true">
@switch($name)
    @case('home')
        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" fill="{{ $duotoneFill }}"/>
        <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" fill="{{ $duotoneFill }}"/>
        @break
    @case('users')
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" fill="{{ $duotoneFill }}"/>
        <circle cx="9" cy="7" r="4" fill="{{ $duotoneFill }}"/>
        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        @break
    @case('plus')
        <path d="M5 12h14"/>
        <path d="M12 5v14"/>
        @break
    @case('map-pin')
        <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0" fill="{{ $duotoneFill }}"/>
        <circle cx="12" cy="10" r="3"/>
        @break
    @case('navigation')
        <polygon points="3 11 22 2 13 21 11 13 3 11" fill="{{ $duotoneFill }}"/>
        @break
    @case('layout-grid')
        <rect width="7" height="7" x="3" y="3" rx="1.5" fill="{{ $duotoneFill }}"/>
        <rect width="7" height="7" x="14" y="3" rx="1.5" fill="{{ $duotoneFill }}"/>
        <rect width="7" height="7" x="14" y="14" rx="1.5" fill="{{ $duotoneFill }}"/>
        <rect width="7" height="7" x="3" y="14" rx="1.5" fill="{{ $duotoneFill }}"/>
        @break
    @case('pencil')
        <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/>
        <path d="m15 5 4 4"/>
        @break
    @case('pause')
        <rect x="14" y="4" width="4" height="16" rx="1"/>
        <rect x="6" y="4" width="4" height="16" rx="1"/>
        @break
    @case('play')
        <polygon points="6 3 20 12 6 21 6 3"/>
        @break
    @case('trash-2')
        <path d="M3 6h18"/>
        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/>
        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>
        <line x1="10" x2="10" y1="11" y2="17"/>
        <line x1="14" x2="14" y1="11" y2="17"/>
        @break
    @case('message-circle')
        <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z" fill="{{ $duotoneFill }}"/>
        @break
    @case('phone')
        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
        @break
    @case('locate-fixed')
        <line x1="2" x2="5" y1="12" y2="12"/>
        <line x1="19" x2="22" y1="12" y2="12"/>
        <line x1="12" x2="12" y1="2" y2="5"/>
        <line x1="12" x2="12" y1="19" y2="22"/>
        <circle cx="12" cy="12" r="7"/>
        <circle cx="12" cy="12" r="3"/>
        @break
    @case('search')
        <circle cx="11" cy="11" r="8"/>
        <path d="m21 21-4.3-4.3"/>
        @break
    @case('arrow-left')
        <path d="m12 19-7-7 7-7"/>
        <path d="M19 12H5"/>
        @break
    @case('menu')
        <line x1="4" x2="20" y1="12" y2="12"/>
        <line x1="4" x2="20" y1="6" y2="6"/>
        <line x1="4" x2="20" y1="18" y2="18"/>
        @break
    @case('chevron-left')
        <path d="m15 18-6-6 6-6"/>
        @break
    @case('chevron-right')
        <path d="m9 18 6-6-6-6"/>
        @break
    @case('check-circle-2')
        <circle cx="12" cy="12" r="10"/>
        <path d="m9 12 2 2 4-4"/>
        @break
    @case('indian-rupee')
        <path d="M6 3h12"/>
        <path d="M6 8h12"/>
        <path d="m6 13 8.5 8"/>
        <path d="M6 13h3"/>
        <path d="M9 13c6.667 0 6.667-10 0-10"/>
        @break
    @case('sliders-horizontal')
        <line x1="21" x2="14" y1="4" y2="4"/>
        <line x1="10" x2="3" y1="4" y2="4"/>
        <line x1="21" x2="12" y1="12" y2="12"/>
        <line x1="8" x2="3" y1="12" y2="12"/>
        <line x1="21" x2="16" y1="20" y2="20"/>
        <line x1="12" x2="3" y1="20" y2="20"/>
        <line x1="14" x2="14" y1="2" y2="6"/>
        <line x1="8" x2="8" y1="10" y2="14"/>
        <line x1="16" x2="16" y1="18" y2="22"/>
        @break
    @case('bar-chart-2')
        <line x1="18" x2="18" y1="20" y2="10"/>
        <line x1="12" x2="12" y1="20" y2="4"/>
        <line x1="6" x2="6" y1="20" y2="14"/>
        @break
    @case('eye')
        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
        <circle cx="12" cy="12" r="3"/>
        @break
    @case('compass')
        <circle cx="12" cy="12" r="10"/>
        <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="{{ $duotoneFill }}"/>
        @break
    @case('calendar')
        <path d="M8 2v4"/>
        <path d="M16 2v4"/>
        <rect width="18" height="18" x="3" y="4" rx="2"/>
        <path d="M3 10h18"/>
        @break
    @case('wallet')
        <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
        <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
        @break
    @case('receipt')
        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" fill="{{ $duotoneFill }}"/>
        <path d="M8 7h8"/>
        <path d="M8 11h8"/>
        <path d="M8 15h5"/>
        @break
    @case('truck')
        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
        <path d="M15 18H9"/>
        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
        <circle cx="17" cy="18" r="2"/>
        <circle cx="7" cy="18" r="2"/>
        @break
    @case('arrow-down-left')
        <path d="M17 7 7 17"/>
        <path d="M17 17H7V7"/>
        @break
    @case('arrow-up-right')
        <path d="M7 7h10v10"/>
        <path d="M7 17 17 7"/>
        @break
    @case('arrow-left-right')
        <path d="M8 3 4 7l4 4"/>
        <path d="M4 7h16"/>
        <path d="m16 21 4-4-4-4"/>
        <path d="M20 17H4"/>
        @break
    @case('inbox')
    @default
        <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/>
        <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
        @break
@endswitch
</svg>
@endif
