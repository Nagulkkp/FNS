<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; {{ app_setting('company_name', config('app.name')) }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @include('layouts.partials.styles')
</head>
<body>
<div class="app-shell">
    {{-- Sidebar (desktop) / Drawer (mobile) --}}
    @include('layouts.partials.sidebar')

    <div class="backdrop" id="drawerBackdrop"></div>

    <div class="main-area">
        @include('layouts.partials.topbar')

        <main class="content-area pb-5">
            {{-- #app-content is swapped by the PJAX layer (layouts/partials/pjax). --}}
            {{-- Page @push('styles') render here so they swap together with markup. --}}
            <div class="container-fluid px-3 px-lg-4 py-3" id="app-content">
                @stack('styles')
                @include('components.flash')
                @yield('content')
            </div>
        </main>
    </div>

    {{-- Mobile bottom navigation --}}
    @include('layouts.partials.bottom-nav')

    {{-- Global party detail hover card (used by party-avatar component) --}}
    <div id="partyHoverCard" style="display:none">
        <div class="chc-header">
            <span class="chc-avatar-dot phc-av"></span>
            <div>
                <div class="chc-name phc-name"></div>
                <div class="chc-code phc-code"></div>
            </div>
        </div>
        <div class="chc-rows">
            <div class="chc-row phc-phone-row"><i class="bi bi-telephone"></i><span>Phone</span><span class="chc-val phc-phone">—</span></div>
            <div class="chc-row phc-area-row"><i class="bi bi-geo-alt"></i><span>Area</span><span class="chc-val phc-area">—</span></div>
            <div class="chc-row phc-status-row"><i class="bi bi-circle-fill" style="font-size:.45rem"></i><span>Status</span><span class="chc-val phc-status">—</span></div>
        </div>
        <div class="chc-balance phc-balance-row">
            <span class="chc-bal-label">Balance</span>
            <span class="chc-bal-val phc-balance"></span>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

{{-- Page scripts — re-executed by the PJAX layer after each swap. --}}
<div id="app-page-scripts">@stack('scripts')</div>

@include('layouts.partials.pjax')
</body>
</html>
