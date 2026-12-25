@php
    $s         = app_setting();
    $accent    = $s->theme_accent      ?? '#0f766e';
    $sideFrom  = $s->theme_sidebar_from ?? '#0b4f49';
    $sideTo    = $s->theme_sidebar_to   ?? '#0f766e';
    $sideTxt   = $s->theme_sidebar_text ?? '#ffffff';
    $topBg     = $s->theme_topbar_bg    ?? '#ffffff';
    $topTxt    = $s->theme_topbar_text  ?? '#1f2937';
    $bodyColor = $s->theme_body_color   ?? '#1f2937';
    $pageBg    = $s->theme_page_bg      ?? '#f3f5f7';
    $fontKey   = $s->theme_font_family  ?? 'system';
    $sizeKey   = $s->theme_font_size    ?? 'md';

    $fontMap = [
        'system'  => "'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif",
        'inter'   => "'Inter', sans-serif",
        'poppins' => "'Poppins', sans-serif",
        'nunito'  => "'Nunito', sans-serif",
        'roboto'  => "'Roboto', sans-serif",
        'lato'    => "'Lato', sans-serif",
    ];
    $fontFamily = $fontMap[$fontKey] ?? $fontMap['system'];
    $sizeMap    = ['sm' => '13px', 'md' => '14.5px', 'lg' => '16px'];
    $fontSize   = $sizeMap[$sizeKey] ?? '14.5px';
    $gfontMap   = [
        'system'  => 'Inter:wght@400;500;600;700;800',
        'inter'   => 'Inter:wght@400;500;600;700;800',
        'poppins' => 'Poppins:wght@400;500;600;700',
        'nunito'  => 'Nunito:wght@400;500;600;700',
        'roboto'  => 'Roboto:wght@400;500;700',
        'lato'    => 'Lato:wght@400;700',
    ];
    $gfont = $gfontMap[$fontKey] ?? $gfontMap['system'];
@endphp
@if($gfont)
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family={{ $gfont }}&display=swap" rel="stylesheet">
@endif
<style>
    :root {
        --brand:      {{ $accent }};
        --sidebar-w:  260px;
        --ink:        {{ $bodyColor }};
        --ink-heading:#0f172a;
        --muted:      #64748b;
        --bg:         {{ $pageBg === '#f3f5f7' ? '#f8fafc' : $pageBg }};
        --indigo:     #4f46e5;
        --tint-indigo:#eef2ff;  --ink-indigo:#4338ca;  --line-indigo:#c7d2fe;
        --radius:     .875rem;
        --radius-sm:  .55rem;
        --shadow-sm:  0 1px 3px rgba(15,23,42,.05);
        --shadow-md:  0 4px 16px rgba(15,23,42,.08);
        --shadow-lg:  0 10px 30px rgba(15,23,42,.10);

        /* Soft semantic tint tokens — Rose (Given/Pending), Emerald (Collected/Received), Indigo (Primary) */
        --tint-green:  #ecfdf5;  --ink-green:  #059669;  --line-green:  #a7f3d0;
        --tint-red:    #fff1f2;  --ink-red:    #e11d48;  --line-red:    #fecdd3;
        --tint-amber:  #fffbeb;  --ink-amber:  #b45309;  --line-amber:  #fde68a;
        --tint-blue:   #eef2ff;  --ink-blue:   #4338ca;  --line-blue:   #c7d2fe;
        --tint-violet: #f5f3ff;  --ink-violet: #6d28d9;  --line-violet: #ddd6fe;
        --tint-slate:  #f8fafc;  --ink-slate:  #334155;  --line-slate:  #e2e8f0;
        --tint-brand:  color-mix(in srgb, var(--brand) 8%, white);
        --line-brand:  color-mix(in srgb, var(--brand) 28%, white);
    }

    html { font-size: {{ $fontSize }}; -webkit-text-size-adjust: 100%; overflow-x: clip; }
    * { -webkit-tap-highlight-color: transparent; }
    [x-cloak] { display: none !important; }
    body {
        background: var(--bg);
        color: var(--ink);
        font-family: {{ $fontFamily }};
        font-size: 1rem;
        line-height: 1.6;
        overflow-x: clip;
    }
    a, button, input, select, textarea { touch-action: manipulation; }
    a { text-decoration: none; }
    .app-shell { min-height: 100vh; min-height: 100dvh; overflow-x: clip; }

    /* ─── Sidebar ──────────────────────────────────────────── */
    .sidebar {
        position: fixed; top: 0; left: 0; bottom: 0; width: var(--sidebar-w);
        background: linear-gradient(160deg, {{ $sideFrom }}, {{ $sideTo }});
        color: {{ $sideTxt }};
        z-index: 1050; display: flex; flex-direction: column;
        transition: transform .25s ease;
        box-shadow: 2px 0 16px rgba(0,0,0,.14);
    }
    .sidebar .brand {
        padding: 1.1rem 1.25rem;
        font-size: 1.1rem; font-weight: 700;
        display: flex; align-items: center; gap: .6rem;
        border-bottom: 1px solid rgba(255,255,255,.1);
        flex-shrink: 0; color: {{ $sideTxt }};
    }
    .sidebar .brand i { font-size: 1.35rem; }
    .sidebar .nav-scroll { overflow-y: auto; flex: 1; padding: .5rem 0; }
    .sidebar .nav-scroll::-webkit-scrollbar { width: 4px; }
    .sidebar .nav-scroll::-webkit-scrollbar-track { background: transparent; }
    .sidebar .nav-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.2); border-radius: 4px; }
    .sidebar .nav-section {
        font-size: .63rem; text-transform: uppercase; letter-spacing: .12em;
        color: {{ $sideTxt }}; opacity: .48;
        padding: .9rem 1.25rem .3rem; font-weight: 700;
    }
    .sidebar .nav-link {
        color: {{ $sideTxt }}; opacity: .82;
        padding: .55rem 1.25rem;
        display: flex; align-items: center; gap: .7rem;
        border-left: 3px solid transparent;
        font-size: .875rem;
        transition: background .12s, opacity .12s;
    }
    .sidebar .nav-link i { font-size: 1rem; width: 18px; text-align: center; flex-shrink: 0; }
    .sidebar .nav-link:hover { background: rgba(255,255,255,.1); opacity: 1; color: {{ $sideTxt }}; }
    .sidebar .nav-link.active {
        background: rgba(255,255,255,.16);
        opacity: 1; color: {{ $sideTxt }};
        border-left-color: {{ $sideTxt }};
        font-weight: 600;
    }
    .sidebar-footer { padding: .875rem 1rem; border-top: 1px solid rgba(255,255,255,.1); flex-shrink: 0; }
    .sidebar-summary-pill {
        display: flex; align-items: center; justify-content: space-between; gap: .4rem;
        margin: .65rem .9rem .35rem; padding: .42rem .7rem;
        border-radius: .6rem; background: rgba(255,255,255,.12);
        font-size: .72rem; font-weight: 600; color: {{ $sideTxt }};
    }
    .sidebar-quick-search {
        padding: .35rem .9rem .55rem;
    }
    .sidebar-quick-search .form-control {
        background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.18);
        color: {{ $sideTxt }}; font-size: .78rem; padding: .35rem .65rem;
        border-radius: .5rem;
    }
    .sidebar-quick-search .form-control::placeholder { color: rgba(255,255,255,.68); }
    .sidebar-quick-search .form-control:focus {
        background: rgba(255,255,255,.22); border-color: rgba(255,255,255,.45);
        box-shadow: none; color: {{ $sideTxt }};
    }

    /* ─── Main area ────────────────────────────────────────── */
    .main-area { margin-left: var(--sidebar-w); min-width: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; }

    .topbar {
        background: color-mix(in srgb, {{ $topBg }} 94%, transparent);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(0,0,0,.07);
        padding: max(.6rem, env(safe-area-inset-top, 0px)) 1.25rem .6rem;
        position: sticky; top: 0; z-index: 1020;
        display: flex; align-items: center; gap: .75rem;
        box-shadow: 0 1px 6px rgba(0,0,0,.05);
    }
    .topbar .page-title { font-weight: 600; font-size: .975rem; margin: 0; color: {{ $topTxt }}; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .topbar .btn-light { background: rgba(0,0,0,.05); border-color: transparent; color: {{ $topTxt }}; }
    .topbar .btn-light:hover { background: rgba(0,0,0,.09); }
    .topbar .dropdown-toggle { color: {{ $topTxt }}; }
    .topbar .avatar { background: var(--brand); }

    .backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 1040; }
    .backdrop.show { display: block; }

    /* ─── Cards ─────────────────────────────────────────────── */
    .card {
        border: 1px solid rgba(226, 232, 240, .88);
        border-radius: var(--radius);
        box-shadow: var(--shadow-sm);
        background: #fff;
        transition: border-color .16s ease, box-shadow .16s ease;
    }
    .card-hover:hover { border-color: #cbd5e1; box-shadow: var(--shadow-md); }
    .card-header {
        background: transparent;
        border-bottom: 1px solid rgba(226, 232, 240, .75);
        padding: .875rem 1.25rem;
        font-weight: 600;
        color: var(--ink-heading);
    }

    /* ─── Brand & Semantic Fintech Utilities ─────────────────── */
    .btn-brand { background: var(--brand); border-color: var(--brand); color: #fff; font-weight: 600; }
    .btn-brand:hover { filter: brightness(.92); color: #fff; border-color: transparent; }
    .btn-brand:focus-visible { box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 30%, transparent); }
    .text-brand  { color: var(--brand) !important; }
    .text-indigo { color: var(--indigo) !important; }
    .text-slate-900 { color: #0f172a !important; }
    .text-slate-500 { color: #64748b !important; }
    .text-credit { color: #059669; font-weight: 600; }
    .text-debit  { color: #e11d48; font-weight: 600; }
    .tabular-nums,
    .summary-tile__value,
    .metric-tile__value,
    .text-credit,
    .text-debit,
    .loan-remaining,
    .mobile-kpi-pill__val,
    .khata-total-val,
    .hero-stat__value,
    .passbook-entry__amt,
    .passbook-entry__bal,
    td.text-end {
        font-variant-numeric: tabular-nums;
    }

    /* ─── Tables (Viewport-level sticky, zero nested scroll traps) ── */
    .table > :not(caption) > * > * { padding: .55rem .8rem; vertical-align: middle; }
    .table thead th {
        font-size: .68rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .07em;
        color: var(--muted); background: #f8f9fa;
        border-bottom: 2px solid rgba(0,0,0,.07);
        white-space: nowrap;
        padding-top: .65rem; padding-bottom: .65rem;
    }
    .table-hover > tbody > tr { transition: background .1s; }
    .table-hover > tbody > tr:hover > * { background-color: #f5f9ff; }
    .table > tbody > tr:last-child > * { border-bottom-width: 0; }

    /* ─── Icon action buttons ────────────────────────────────── */
    .btn-icon {
        width: 32px; height: 32px; padding: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: .875rem; cursor: pointer;
        transition: all .15s ease; border: 1px solid transparent;
        text-decoration: none; line-height: 1;
    }
    .btn-icon + .btn-icon { margin-left: 4px; }
    .btn-icon:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(0,0,0,.14); }
    .btn-icon-view   { background: #eff6ff; color: #2563eb; border-color: #dbeafe; }
    .btn-icon-edit   { background: #fefce8; color: #ca8a04; border-color: #fef08a; }
    .btn-icon-delete { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
    .btn-icon-view:hover   { background: #2563eb; color: #fff; border-color: transparent; }
    .btn-icon-edit:hover   { background: #ca8a04; color: #fff; border-color: transparent; }
    .btn-icon-delete:hover { background: #dc2626; color: #fff; border-color: transparent; }

    /* ─── Avatars ─────────────────────────────────────────────── */
    .avatar {
        width: 38px; height: 38px; border-radius: 50%;
        background: var(--brand); color: #fff;
        display: inline-flex; align-items: center; justify-content: center;
        font-weight: 600; font-size: .9rem; flex-shrink: 0;
    }
    .avatar-sm { width: 30px; height: 30px; font-size: .75rem; }

    /* ─── Area badge ──────────────────────────────────────────── */
    .area-badge {
        display: inline-flex; align-items: center; justify-content: center;
        padding: .25rem .6rem; border-radius: .4rem;
        background: var(--brand); color: #fff;
        font-size: .72rem; font-weight: 700; letter-spacing: .04em;
        min-width: 2.2rem;
    }

    /* ─── Drag handle ─────────────────────────────────────────── */
    .drag-handle { cursor: grab; color: #d1d5db; transition: color .12s; }
    .drag-handle:hover { color: #9ca3af; }
    tr.dragging { opacity: .45; }

    /* ─── Customer mobile card list ───────────────────────────── */
    .customer-card-item { color: inherit; transition: background .12s; }
    .customer-card-item:hover { background: #f8fafb; }
    .customer-card-item:last-child { border-bottom: none !important; }
    .min-w-0 { min-width: 0; }

    /* ─── Filter bar ──────────────────────────────────────────── */
    .filter-bar {
        background: #fff; border-radius: var(--radius); padding: .875rem 1rem;
        box-shadow: var(--shadow-sm); border: 1px solid rgba(0,0,0,.07);
        margin-bottom: 1rem;
    }
    .form-control, .form-select {
        border-radius: .5rem; border-color: #e2e8f0; font-size: .875rem;
    }
    .form-control:focus, .form-select:focus {
        border-color: var(--brand);
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 15%, transparent);
    }
    .form-label { font-weight: 500; font-size: .875rem; }

    /* ─── Settings layout picker ──────────────────────────────── */
    .layout-option-label { transition: border-color .15s, background .15s; cursor: pointer; }
    .layout-option-label:hover { background: #f0fdfa; border-color: var(--brand) !important; }
    .layout-option.selected .layout-option-label {
        border-color: var(--brand) !important; background: #f0fdfa;
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--brand) 20%, transparent);
    }

    /* ─── Color swatch picker (theme section) ─────────────────── */
    .color-picker-group { display: flex; align-items: center; gap: .5rem; }
    .color-picker-group input[type="color"] {
        width: 38px; height: 36px; border-radius: .4rem; border: 1px solid #e2e8f0;
        padding: 2px 3px; cursor: pointer; background: none;
    }
    .color-picker-group .hex-input {
        font-family: 'Courier New', monospace; font-size: .8rem;
        width: 82px; border-radius: .4rem; border: 1px solid #e2e8f0;
        padding: .3rem .5rem;
    }
    .theme-preset-btn {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .3rem .75rem; border-radius: 2rem; font-size: .8rem; font-weight: 500;
        border: 1.5px solid; cursor: pointer; background: transparent;
        transition: all .15s;
    }
    .theme-preset-btn:hover { opacity: .8; }
    .theme-preset-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }

    /* ─── Alert ───────────────────────────────────────────────── */
    .alert { border-radius: .75rem; border: none; }

    /* ─── Soft-tinted Pill Action Buttons (Lucide UI) ─────────── */
    .btn-pill {
        display: inline-flex; align-items: center; justify-content: center; gap: .3rem;
        height: 34px; min-width: 34px; padding: 0 .65rem;
        border-radius: 9999px; font-size: .76rem; font-weight: 600;
        border: 1px solid transparent; cursor: pointer; text-decoration: none;
        transition: transform .12s ease, background .15s ease, color .15s ease, box-shadow .15s ease;
        line-height: 1;
    }
    .btn-pill--icon { padding: 0; width: 34px; height: 34px; }
    .btn-pill:hover { transform: translateY(-1px); box-shadow: 0 3px 10px rgba(15, 23, 42, .08); }
    .btn-pill:active { transform: scale(.95); }
    .btn-pill--blue  { background: #eff6ff; color: #2563eb; border-color: #dbeafe; }
    .btn-pill--blue:hover  { background: #2563eb; color: #fff; }
    .btn-pill--amber { background: #fffbeb; color: #d97706; border-color: #fde68a; }
    .btn-pill--amber:hover { background: #d97706; color: #fff; }
    .btn-pill--red   { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
    .btn-pill--red:hover   { background: #dc2626; color: #fff; }
    .btn-pill--green { background: #f0fdf4; color: #16a34a; border-color: #bbf7d0; }
    .btn-pill--green:hover { background: #16a34a; color: #fff; }
    .btn-pill--slate { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .btn-pill--slate:hover { background: #475569; color: #fff; }
    .btn-pill--brand { background: var(--tint-brand); color: var(--brand); border-color: var(--line-brand); }
    .btn-pill--brand:hover { background: var(--brand); color: #fff; }

    /* ─── Map Overlay Search, Floating Locate & Pulsing GPS Dot ─ */
    .map-container-wrap {
        position: relative;
        width: 100%;
    }
    .map-overlay-search {
        position: absolute;
        top: 10px;
        left: 54px;
        right: 54px;
        z-index: 800;
        max-width: 380px;
        pointer-events: auto;
    }
    @media (max-width: 575.98px) {
        .map-overlay-search {
            left: 56px;
            right: 66px;
            max-width: none;
        }
        .map-overlay-search .form-control,
        .map-overlay-search .btn {
            min-height: 38px !important;
            height: 38px !important;
            font-size: .8rem !important;
        }
        .map-overlay-search .btn {
            padding-left: .65rem !important;
            padding-right: .65rem !important;
        }
    }
    .map-overlay-search .input-group {
        background: rgba(255, 255, 255, .96);
        border-radius: 9999px;
        box-shadow: 0 4px 14px rgba(15, 23, 42, .16);
        overflow: hidden;
        border: 1px solid rgba(15, 23, 42, .08);
    }
    .map-overlay-search .form-control {
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        min-height: 38px !important;
        height: 38px;
        font-size: .84rem !important;
    }
    .map-overlay-results {
        margin-top: 4px;
        border-radius: .75rem;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .18);
        max-height: 210px;
        overflow-y: auto;
    }
    .map-floating-locate {
        position: absolute;
        right: 12px;
        bottom: 24px;
        z-index: 800;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #fff;
        color: #0f766e;
        border: 1px solid rgba(15, 23, 42, .12);
        box-shadow: 0 4px 14px rgba(15, 23, 42, .2);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform .12s, background .15s, color .15s;
    }
    .map-floating-locate:hover { background: var(--brand); color: #fff; }
    .map-floating-locate:active { transform: scale(.93); }
    .gps-live-dot {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #2563eb;
        border: 3px solid #fff;
        box-shadow: 0 0 0 0 rgba(37, 99, 235, .55);
        animation: gpsPulse 1.8s infinite;
    }
    @keyframes gpsPulse {
        0%   { box-shadow: 0 0 0 0 rgba(37, 99, 235, .55); }
        70%  { box-shadow: 0 0 0 14px rgba(37, 99, 235, 0); }
        100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
    }

    /* ─── Bottom nav & Dual-layout helpers ──────────────────── */
    .bottom-nav { display: none; }
    .only-mobile-block { display: none !important; }
    .only-mobile-flex  { display: none !important; }
    .only-mobile-grid  { display: none !important; }
    .only-desktop-block { display: block; }
    .only-desktop-grid  { display: grid; }
    .only-desktop-table { display: table; width: 100%; }

    /* ─── Responsive maps & Route Report 60/40 split ────────── */
    .responsive-route-map { height: 55vh; min-height: 320px; border-radius: 10px; z-index: 1; }
    @media (min-width: 768px) {
        .responsive-route-map { height: 650px; }
    }
    .route-split-grid { display: flex; flex-direction: column; gap: 1rem; }
    @media (min-width: 1024px) {
        .route-split-grid {
            display: grid;
            grid-template-columns: 3fr 2fr;
            gap: 1rem;
            align-items: start;
        }
        .route-timeline-scroll { max-height: 590px; overflow-y: auto; }
    }

    /* ─── Compact 3-column mobile KPI pill bar ───────────────── */
    .mobile-kpi-pills {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .45rem;
        margin-bottom: .75rem;
    }
    .mobile-kpi-pill {
        background: #fff;
        border: 1px solid rgba(15, 23, 42, .08);
        border-radius: .75rem;
        padding: .55rem .5rem;
        text-align: center;
        box-shadow: var(--shadow-sm);
        min-width: 0;
    }
    .mobile-kpi-pill__val {
        font-size: .92rem; font-weight: 700; line-height: 1.15;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .mobile-kpi-pill__lbl {
        font-size: .62rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .04em; color: var(--muted); margin-top: .15rem;
    }

    /* ─── One-Tap Customer Action Bar ───────────────────────── */
    .cust-action-bar {
        display: flex; align-items: center; gap: .4rem; flex-wrap: wrap;
    }
    .cust-action-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .3rem;
        border-radius: .55rem; font-weight: 600; text-decoration: none;
        transition: transform .1s, filter .15s;
    }
    .cust-action-btn:active { transform: scale(.96); }

    /* ─── PWA Install Banner ────────────────────────────────── */
    .pwa-install-banner {
        display: none;
        align-items: center; gap: .75rem;
        background: linear-gradient(135deg, #0b4f49, var(--brand));
        color: #fff; border-radius: .875rem; padding: .65rem .9rem;
        margin-bottom: .9rem; box-shadow: var(--shadow-md);
    }
    .pwa-install-banner.show { display: flex; }

    /* Prevent 992px-1023px tablet collision between d-lg-inline-flex drawerToggle and mobileBackBtn */
    @media (min-width: 992px) and (max-width: 1023.98px) {
        #mobileBackBtn { display: none !important; }
    }

    /* ─── Mobile (< 1024px) ─────────────────────────────────── */
    @media (max-width: 1023.98px) {
        .only-mobile-block:not(.d-none) { display: block !important; }
        .only-mobile-flex:not(.d-none)  { display: flex !important; }
        .only-mobile-grid:not(.d-none)  { display: grid !important; }
        .only-desktop-block       { display: none !important; }
        .only-desktop-grid        { display: none !important; }
        .only-desktop-table       { display: none !important; }

        .sidebar { transform: translateX(-100%); width: min(272px, 82vw); }
        .sidebar.open { transform: translateX(0); }
        .main-area { margin-left: 0; width: 100%; max-width: 100%; overflow-x: clip; }
        .content-area { padding-bottom: calc(6.25rem + env(safe-area-inset-bottom, 0px)) !important; }
        .btn-pill--icon { width: 40px; height: 40px; }
        .btn-pill { min-height: 40px; }
        .topbar { padding: max(.5rem, env(safe-area-inset-top, 0px)) .75rem .5rem; gap: .45rem; }
        .topbar .btn-tap { min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; padding: 0; }

        /* Prevent iOS auto-zoom on form inputs & enforce >= 44px tap targets */
        input:not([type="checkbox"]):not([type="radio"]):not([type="color"]),
        select,
        textarea,
        .form-control,
        .form-select,
        .btn-brand,
        .btn-soft,
        .cust-action-btn {
            font-size: 16px !important;
            min-height: 44px;
        }
        .form-control-sm,
        .form-select-sm {
            font-size: 16px !important;
            min-height: 44px;
        }
        .cust-action-btn { padding: .4rem .7rem; font-size: .84rem !important; }
        .leaflet-control-zoom a {
            width: 44px !important; height: 44px !important; line-height: 44px !important; font-size: 18px !important;
        }

        /* Bottom navigation bar */
        .bottom-nav {
            display: flex; position: fixed; bottom: 0; left: 0; right: 0;
            height: calc(64px + env(safe-area-inset-bottom, 0px));
            padding-bottom: env(safe-area-inset-bottom, 0px);
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-top: 1px solid rgba(15, 23, 42, .08); z-index: 1030;
            justify-content: space-around; align-items: center;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, .07);
        }
        .bottom-nav > a:not(.nav-fab),
        .bottom-nav > button:not(.nav-fab) {
            color: var(--muted); font-size: .65rem; font-weight: 500; text-align: center;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 2px; flex: 1; height: 100%; min-height: 44px; padding: .25rem .15rem;
            background: transparent; border: 0;
            transition: color .14s, transform .1s;
        }
        .bottom-nav > a:not(.nav-fab):active { transform: scale(.94); }
        .bottom-nav > a.active { color: var(--brand); font-weight: 700; }
        .bottom-nav > a.active i { transform: translateY(-1px); }
        .bottom-nav > a i { font-size: 1.22rem; line-height: 1; transition: transform .14s; }
        .bottom-nav .nav-fab {
            width: 54px; height: 54px;
            background: var(--brand); color: #fff;
            border: 3px solid #fff;
            border-radius: 50%; font-size: 1.5rem;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 18px color-mix(in srgb, var(--brand) 40%, rgba(0,0,0,.22));
            margin-top: -20px; flex-shrink: 0;
            transition: transform .12s, filter .15s;
        }
        .bottom-nav .nav-fab:active { transform: scale(.94); }
        .bottom-nav .nav-fab:hover { filter: brightness(.92); color: #fff; }
        .topbar .page-title { font-size: .95rem; }

        /* Slide-up bottom sheet modal on mobile */
        .modal-bottom-sheet .modal-dialog {
            position: fixed; bottom: 0; left: 0; right: 0;
            margin: 0 !important; max-width: 100%; width: 100%;
            transform: translateY(100%);
            transition: transform .25s ease-out;
        }
        .modal-bottom-sheet.show .modal-dialog { transform: translateY(0); }
        .modal-bottom-sheet .modal-content {
            border-radius: 1.25rem 1.25rem 0 0 !important;
            border: 0;
            padding-bottom: env(safe-area-inset-bottom, 0px);
            max-height: 90dvh;
            overflow-y: auto;
        }
    }
    /* Desktop sidebar collapse */
    .app-shell.sidebar-collapsed .sidebar { transform: translateX(-100%); }
    .app-shell.sidebar-collapsed .main-area { margin-left: 0; }
    .main-area { transition: margin-left .25s ease; }

    /* ─── Khatabook filter bar (shared across pages) ─────────── */
    .khata-filter-area {
        background: #fafbfc;
        border-radius: var(--radius);
        padding: .6rem 1rem;
        border: 1px solid rgba(0,0,0,.07);
        box-shadow: var(--shadow-sm);
    }
    .khata-search-row {
        display: flex;
        gap: .4rem;
        margin-bottom: .4rem;
    }
    .khata-filter-row {
        display: flex;
        gap: .4rem;
        margin-bottom: .4rem;
        align-items: center;
        flex-wrap: wrap;
    }
    .khata-filter-row .form-select,
    .khata-filter-row .form-control { font-size: .75rem; }
    .khata-filter-row:last-child { margin-bottom: 0; }
    .khata-flag-row {
        display: flex;
        align-items: center;
        gap: .75rem;
        flex-wrap: wrap;
    }
    .khata-flag-check {
        display: flex;
        align-items: center;
        gap: .3rem;
        font-size: .75rem;
        cursor: pointer;
        color: #4b5563;
        user-select: none;
    }
    .khata-flag-check input { cursor: pointer; }

    /* ─── Khatabook list items (shared across pages) ──────────── */
    .khata-list-wrap {
        background: #fff;
        border-radius: var(--radius);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .khata-item {
        display: flex;
        align-items: center;
        padding: .75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background .12s;
        gap: .75rem;
    }
    .khata-item:hover { background: #f5f9ff; }
    .khata-item:last-child { border-bottom: none; }

    /* ─── Modern pagination ───────────────────────────────────── */
    .khata-pagination {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .4rem;
    }
    .khata-page-info {
        font-size: .73rem; color: var(--muted); font-weight: 500;
    }
    .khata-page-info-sep { opacity: .55; }
    .khata-page-nav { display: flex; align-items: center; gap: .2rem; flex-wrap: wrap; }
    .khata-page-btn {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 30px; height: 30px; padding: 0 .45rem;
        border-radius: .5rem; font-size: .78rem; font-weight: 500;
        color: #4b5563; background: transparent; border: 1px solid transparent;
        text-decoration: none; transition: all .15s; cursor: pointer; line-height: 1;
        gap: .25rem;
    }
    .khata-page-btn:hover:not(.khata-page-btn--active):not(.khata-page-btn--disabled):not(.khata-page-btn--dots) {
        background: #f3f4f6; color: var(--brand); border-color: #e5e7eb;
    }
    .khata-page-btn--active {
        background: var(--brand); color: #fff !important; border-color: var(--brand);
        box-shadow: 0 2px 6px color-mix(in srgb, var(--brand) 35%, transparent);
    }
    .khata-page-btn--disabled { color: #d1d5db !important; cursor: default; }
    .khata-page-btn--dots { cursor: default; color: #9ca3af; font-size: .72rem; min-width: 22px; }
    @media (max-width: 480px) {
        .khata-page-btn { min-width: 26px; height: 26px; font-size: .72rem; }
        .khata-page-info { font-size: .68rem; }
    }

    /* ─── Pagination bar: rows-per-page (show / less) + links ──── */
    .khata-pagination-bar {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: .6rem; margin-top: 1rem;
    }
    .khata-pagination-bar .khata-pagination { margin-left: auto; }
    .khata-perpage {
        display: inline-flex; align-items: center; gap: .3rem;
        font-size: .73rem; color: var(--muted); flex-wrap: wrap;
    }
    .khata-perpage__label {
        display: inline-flex; align-items: center; gap: .3rem;
        font-weight: 600; color: #4b5563;
    }
    .khata-perpage__opt {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 32px; height: 28px; padding: 0 .5rem;
        border: 1px solid #e5e7eb; border-radius: .5rem;
        color: #4b5563; font-weight: 600; background: #fff;
        text-decoration: none; transition: all .15s; line-height: 1;
    }
    .khata-perpage__opt:hover { border-color: var(--brand); color: var(--brand); }
    .khata-perpage__opt.is-active {
        background: var(--brand); border-color: var(--brand); color: #fff;
        box-shadow: 0 2px 6px color-mix(in srgb, var(--brand) 30%, transparent);
    }
    .khata-perpage__total { margin-left: .3rem; opacity: .8; white-space: nowrap; }
    @media (max-width: 575.98px) {
        .khata-pagination-bar { flex-direction: column; align-items: stretch; gap: .55rem; }
        .khata-pagination-bar .khata-pagination,
        .khata-perpage { justify-content: center; }
        .khata-pagination-bar .khata-pagination { margin-left: 0; }
        .khata-perpage__total { width: 100%; text-align: center; margin-left: 0; }
    }

    /* ─── Sticky data table (no inner height trap; sticks cleanly under topbar) ── */
    .table-sticky {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
    }
    .table-sticky > .table { margin-bottom: 0; }
    @media (min-width: 768px) {
        .table-sticky-page {
            overflow: visible !important;
        }
        .table-sticky-page thead th {
            position: sticky;
            top: 56px;
            z-index: 10;
            background: #f8fafc;
            box-shadow: 0 1px 0 rgba(0,0,0,.08);
        }
    }
    .cust-profile-sticky {
        position: static;
    }
    @media (min-width: 992px) {
        .cust-profile-sticky {
            position: sticky;
            top: 72px;
            max-height: calc(100dvh - 88px);
            overflow-y: auto;
        }
    }
    .compact-filter-popover {
        position: relative;
    }
    .compact-filter-panel {
        background: #fff;
        border: 1px solid rgba(0,0,0,.1);
        border-radius: .85rem;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .14);
        padding: .9rem;
        z-index: 1035;
    }
    @media (min-width: 768px) {
        .compact-filter-panel {
            position: absolute;
            right: 0;
            top: calc(100% + .4rem);
            width: min(560px, 90vw);
        }
    }
    @media (max-width: 767.98px) {
        .compact-filter-panel {
            position: fixed;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            bottom: 0;
            border-radius: 1.25rem 1.25rem 0 0;
            padding: 1rem 1rem calc(1.25rem + env(safe-area-inset-bottom, 0px));
            max-height: 82dvh;
            overflow-y: auto;
            z-index: 1065;
        }
        .compact-filter-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            z-index: 1060;
        }
    }
    /* Fixed first column only inside horizontal-scroll tables */
    .table-sticky tbody > tr > td:first-child,
    .table-sticky tbody > tr > th:first-child {
        background: #fff;
    }
    .table-sticky .table-hover > tbody > tr:hover > td:first-child,
    .table-sticky .table-hover > tbody > tr:hover > th:first-child {
        background: #f5f9ff;
    }

    /* ─── Party avatar popover ────────────────────────────────── */
    .party-avatar-pop { position: relative; }
    .party-detail-popover .popover-header {
        background: #f8fafc; font-size: .82rem; font-weight: 600;
        padding: .45rem .75rem; border-bottom: 1px solid #f1f5f9;
    }
    .party-detail-popover .popover-body {
        padding: .55rem .75rem; min-width: 170px;
    }
    .party-detail-popover { box-shadow: 0 6px 24px rgba(0,0,0,.12); border-color: #e5e7eb; }

    /* ─── Transaction insight badges ─────────────────────────── */
    .txn-insight { display: inline-flex; align-items: center; gap: .25rem; flex-wrap: wrap; }
    .txn-signal {
        display: inline-flex; align-items: center; gap: .2rem;
        font-size: .68rem; font-weight: 600;
        padding: 2px 6px; border-radius: 20px;
        white-space: nowrap;
    }
    .txn-signal-pending  { background: #fef3c7; color: #92400e; }
    .txn-signal-overdue  { background: #fee2e2; color: #991b1b; }
    .txn-signal-settled  { background: #dcfce7; color: #166534; }
    .txn-signal-credit   { background: #fee2e2; color: #991b1b; }
    .txn-signal-negative { background: #dbeafe; color: #1d4ed8; }

    /* ─── Compact filter chips ────────────────────────────────── */
    .khata-filter-chip {
        display: inline-flex; align-items: center; gap: .3rem;
        padding: .2rem .55rem; border-radius: 20px;
        border: 1px solid #e2e8f0; background: #fff;
        font-size: .72rem; font-weight: 500; color: #374151;
        cursor: pointer; transition: border-color .12s, background .12s;
        white-space: nowrap;
    }
    .khata-filter-chip:hover { border-color: var(--brand); background: #f0fdfa; }
    .khata-filter-chip.active { border-color: var(--brand); background: color-mix(in srgb, var(--brand) 10%, white); color: var(--brand); }
    .khata-filter-inline {
        display: flex; gap: .35rem; flex-wrap: wrap; align-items: center;
    }
    .khata-filter-inline .form-select,
    .khata-filter-inline .form-control {
        font-size: .72rem; padding: .2rem .55rem; height: auto;
        border-radius: 20px; border: 1px solid #e2e8f0;
        background: #fff; min-height: 0; width: auto; max-width: 130px;
        appearance: auto;
    }
    .khata-filter-inline .form-select { padding-right: 1.6rem; }

    /* ─── Hover card (party-avatar & customer list) ──────────── */
    #custHoverCard, #partyHoverCard {
        position: fixed; z-index: 9999;
        background: #fff; border: 1px solid #e2e8f0;
        border-radius: .875rem; padding: 0;
        box-shadow: 0 8px 32px rgba(0,0,0,.16);
        min-width: 210px; max-width: 250px;
        pointer-events: none;
        animation: chcIn .12s ease;
    }
    @keyframes chcIn { from { opacity:0; transform:scale(.96) translateY(-4px); } to { opacity:1; transform:scale(1) translateY(0); } }
    .chc-header {
        display: flex; align-items: center; gap: .6rem;
        padding: .65rem .875rem; border-bottom: 1px solid #f1f5f9;
    }
    .chc-avatar-dot {
        width: 32px; height: 32px; border-radius: 50%; flex-shrink: 0;
        color: #fff; font-size: .8rem; font-weight: 700;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .chc-name { font-weight: 700; font-size: .8rem; color: #1f2937; line-height: 1.2; }
    .chc-code { font-size: .67rem; color: #9ca3af; margin-top: .1rem; }
    .chc-rows { padding: .35rem .75rem; }
    .chc-row {
        display: flex; align-items: center; gap: .45rem;
        padding: .25rem 0; border-bottom: 1px solid #f9fafb; font-size: .74rem;
    }
    .chc-row:last-child { border-bottom: none; }
    .chc-row i { color: var(--brand); font-size: .75rem; width: 13px; flex-shrink: 0; }
    .chc-row > span:nth-child(2) { color: #6b7280; flex: 1; }
    .chc-val { font-weight: 600; color: #1f2937; text-align: right; }
    .chc-balance {
        display: flex; align-items: center; justify-content: space-between;
        padding: .45rem .875rem .65rem;
        border-top: 1px solid #f1f5f9;
    }
    .chc-bal-label { font-size: .67rem; color: #9ca3af; text-transform: uppercase; letter-spacing: .06em; font-weight: 700; }
    .chc-bal-val { font-size: .82rem; font-weight: 700; }

    /* ════════════════════════════════════════════════════════════════════
       MFNS DESIGN SYSTEM — shared components (verify-page aesthetic)
       ════════════════════════════════════════════════════════════════════ */

    /* ─── Page header ─────────────────────────────────────────── */
    .page-header {
        display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;
        margin-bottom: 1.1rem;
    }
    .page-header__titles { min-width: 0; }
    .page-header__title {
        font-size: 1.15rem; font-weight: 700; line-height: 1.2;
        margin: 0; color: var(--ink); display: flex; align-items: center; gap: .5rem;
    }
    .page-header__title i { color: var(--brand); font-size: 1.1em; }
    .page-header__subtitle { font-size: .8rem; color: var(--muted); margin: .15rem 0 0; }
    .page-header__actions { margin-left: auto; display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    @media (max-width: 575.98px) {
        .page-header__actions { margin-left: 0; width: 100%; }
    }

    /* ─── Summary tiles (count / KPI widgets) ─────────────────── */
    .summary-grid {
        display: grid; gap: .85rem;
        grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
    }
    .summary-grid--sm .summary-tile { padding: .6rem .75rem; }
    .summary-grid--sm .summary-tile__value { font-size: 1.05rem; padding-right: 1.45rem; }
    .summary-grid--sm .summary-tile__label { font-size: .62rem; }
    .summary-grid--sm .summary-tile__hint  { font-size: .65rem; }
    .summary-grid--sm .summary-tile__icon  { font-size: 1.1rem; top: .6rem; right: .7rem; }
    .summary-tile {
        position: relative; overflow: hidden;
        background: var(--tint-slate);
        border: 1px solid var(--line-slate);
        border-radius: var(--radius);
        padding: 1rem 1.05rem;
        display: flex; flex-direction: column; gap: .15rem;
        box-shadow: var(--shadow-sm);
        transition: transform .16s ease, box-shadow .16s ease;
    }
    .summary-tile:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
    .summary-tile__icon {
        position: absolute; top: .85rem; right: .85rem;
        font-size: 1.25rem; opacity: .32; line-height: 1;
        pointer-events: none;
    }
    .summary-tile__value {
        font-size: clamp(.95rem, .85vw + .45rem, 1.25rem);
        font-weight: 700; line-height: 1.15; color: var(--ink-slate);
        padding-right: 1.75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .summary-tile__label {
        font-size: .68rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .06em; color: var(--muted); margin-top: .1rem;
    }
    .summary-tile__hint { font-size: .72rem; color: var(--muted); margin-top: .2rem; }
    .summary-tile--success { background: var(--tint-green);  border-color: var(--line-green);  }
    .summary-tile--success .summary-tile__value, .summary-tile--success .summary-tile__icon { color: var(--ink-green); }
    .summary-tile--danger  { background: var(--tint-red);    border-color: var(--line-red);    }
    .summary-tile--danger  .summary-tile__value, .summary-tile--danger  .summary-tile__icon { color: var(--ink-red); }
    .summary-tile--warning { background: var(--tint-amber);  border-color: var(--line-amber);  }
    .summary-tile--warning .summary-tile__value, .summary-tile--warning .summary-tile__icon { color: var(--ink-amber); }
    .summary-tile--blue    { background: var(--tint-blue);   border-color: var(--line-blue);   }
    .summary-tile--blue    .summary-tile__value, .summary-tile--blue    .summary-tile__icon { color: var(--ink-blue); }
    .summary-tile--violet  { background: var(--tint-violet); border-color: var(--line-violet); }
    .summary-tile--violet  .summary-tile__value, .summary-tile--violet  .summary-tile__icon { color: var(--ink-violet); }
    .summary-tile--brand   { background: var(--tint-brand);  border-color: var(--line-brand);  }
    .summary-tile--brand   .summary-tile__value, .summary-tile--brand   .summary-tile__icon { color: var(--brand); }
    .summary-tile--muted   { background: var(--tint-slate);  border-color: var(--line-slate);  }

    /* ─── Money summary (Debit / Credit / Net trio) ───────────── */
    .metric-card {
        background: #fff; border: 1px solid rgba(0,0,0,.07);
        border-radius: var(--radius); box-shadow: var(--shadow-sm);
        overflow: hidden;
    }
    .metric-card__head {
        display: flex; align-items: center; gap: .5rem;
        padding: .7rem 1.1rem; border-bottom: 1px solid rgba(0,0,0,.06);
        font-weight: 600; font-size: .9rem;
    }
    .metric-card__head i { color: var(--brand); }
    .metric-card__head .metric-card__sub { color: var(--muted); font-size: .76rem; font-weight: 400; margin-left: .15rem; }
    .metric-card__body { padding: 1rem 1.1rem; }
    .metric-grid {
        display: grid; gap: .75rem;
        grid-template-columns: repeat(3, 1fr);
    }
    @media (max-width: 575.98px) { .metric-grid { grid-template-columns: 1fr; } }
    .metric-tile {
        text-align: center; border-radius: var(--radius-sm);
        padding: .75rem .5rem; background: var(--tint-slate);
        border: 1px solid var(--line-slate);
    }
    .metric-tile__label {
        text-transform: uppercase; font-size: .64rem; letter-spacing: .07em;
        font-weight: 600; color: var(--muted);
    }
    .metric-tile__value { font-size: 1.3rem; font-weight: 700; margin-top: .15rem; line-height: 1.15; }
    .metric-tile--debit  { background: var(--tint-red);   border-color: var(--line-red);   }
    .metric-tile--debit  .metric-tile__value { color: var(--ink-red); }
    .metric-tile--credit { background: var(--tint-green); border-color: var(--line-green); }
    .metric-tile--credit .metric-tile__value { color: var(--ink-green); }
    .metric-tile--net    { background: var(--tint-slate); border-color: var(--line-slate); }
    .metric-foot {
        display: flex; justify-content: space-between; align-items: center;
        margin-top: .9rem; padding-top: .7rem; border-top: 1px solid rgba(0,0,0,.07);
    }
    .metric-foot__label { font-weight: 600; color: var(--muted); text-transform: uppercase; font-size: .68rem; letter-spacing: .06em; }
    .metric-foot__vals { display: flex; gap: 1.5rem; }

    /* ─── Toolbar / filter panel (unified) ────────────────────── */
    .toolbar {
        background: #fff; border: 1px solid rgba(0,0,0,.07);
        border-radius: var(--radius); box-shadow: var(--shadow-sm);
        padding: .8rem 1rem; margin-bottom: 1rem;
        display: flex; flex-direction: column; gap: .6rem;
    }
    .toolbar__row { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
    .toolbar__search { display: flex; gap: .4rem; flex: 1 1 240px; min-width: 200px; }
    .toolbar__search .input-group-text { background: #fff; border-right: 0; border-radius: var(--radius-sm) 0 0 var(--radius-sm); }
    .toolbar__search .form-control { border-left: 0; border-radius: 0 var(--radius-sm) var(--radius-sm) 0; padding-left: 0; }
    .toolbar .form-select, .toolbar .form-control { font-size: .8rem; }
    .toolbar__spacer { margin-left: auto; }

    /* ─── Soft badges & status pills ──────────────────────────── */
    .badge-soft {
        display: inline-flex; align-items: center; gap: .3rem;
        font-size: .72rem; font-weight: 600; line-height: 1;
        padding: .32rem .6rem; border-radius: 2rem; border: 1px solid transparent;
        white-space: nowrap;
    }
    .badge-soft--success { background: var(--tint-green);  color: var(--ink-green);  border-color: var(--line-green);  }
    .badge-soft--danger  { background: var(--tint-red);    color: var(--ink-red);    border-color: var(--line-red);    }
    .badge-soft--warning { background: var(--tint-amber);  color: var(--ink-amber);  border-color: var(--line-amber);  }
    .badge-soft--blue    { background: var(--tint-blue);   color: var(--ink-blue);   border-color: var(--line-blue);   }
    .badge-soft--violet  { background: var(--tint-violet); color: var(--ink-violet); border-color: var(--line-violet); }
    .badge-soft--muted   { background: var(--tint-slate);  color: var(--ink-slate);  border-color: var(--line-slate);  }
    .badge-soft--brand   { background: var(--tint-brand);  color: var(--brand);      border-color: var(--line-brand);  }
    /* clickable filter variant */
    .badge-soft.is-clickable { cursor: pointer; transition: transform .12s, box-shadow .12s, filter .12s; }
    .badge-soft.is-clickable:hover { transform: translateY(-1px); box-shadow: var(--shadow-sm); }
    .badge-soft.active { box-shadow: 0 0 0 2px color-mix(in srgb, currentColor 35%, transparent); }

    .status-pill { /* alias of badge-soft for table status cells */ }

    /* ─── Soft / secondary button ─────────────────────────────── */
    .btn-soft {
        background: var(--tint-slate); border: 1px solid var(--line-slate);
        color: #475569; font-weight: 500;
    }
    .btn-soft:hover { background: #eef2f7; color: #334155; border-color: #cbd5e1; }

    /* ─── Card hover lift (interactive cards) ─────────────────── */
    .card-lift { transition: transform .16s ease, box-shadow .16s ease; }
    .card-lift:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }

    /* ─── Customer rating pill + detail popover ───────────────── */
    .rating-pill { display: inline-flex; align-items: center; gap: .35rem; }
    .rating-pill .rating-stars { letter-spacing: .5px; }
    .rating-pill--md { font-size: .95rem; padding: .35rem .6rem; }
    .rating-pill--md .rating-stars { font-size: 1.05rem; }
    .rating-detail-popover { max-width: 280px; }
    .rating-detail-popover .popover-body { padding: .6rem .75rem; }
    .rating-pop-head { font-size: .9rem; margin-bottom: .4rem; }
    .rating-pop-stats { list-style: none; margin: 0 0 .4rem; padding: 0; }
    .rating-pop-stats li { display: flex; justify-content: space-between; gap: 1rem; font-size: .8rem; padding: .12rem 0; border-bottom: 1px dashed var(--line-slate); }
    .rating-pop-stats li:last-child { border-bottom: 0; }
    .rating-pop-reasons { font-size: .75rem; color: #64748b; border-top: 1px solid var(--line-slate); padding-top: .4rem; }
    .rating-pop-reasons > div { display: flex; align-items: flex-start; }
    /* bare stars (no pill box) for dense grids */
    .rating-pill--bare { background: transparent; border: 0; padding: 0; }
    .rating-ink-success { color: var(--ink-green); }
    .rating-ink-blue    { color: var(--ink-blue); }
    .rating-ink-warning { color: var(--ink-amber); }
    .rating-ink-danger  { color: var(--ink-red); }
    .rating-ink-muted   { color: var(--ink-slate); }
    /* remaining-balance emphasis in loan tables */
    .loan-remaining { font-weight: 600; }
    .loan-remaining.is-zero { color: var(--ink-green); }

    /* ─── Responsive: tablet (≤ 768px) ──────────────────────────── */
    @media (max-width: 767.98px) {
        .summary-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: .55rem;
        }
        .summary-tile { padding: .75rem .85rem; }
        .summary-tile__value { font-size: 1.2rem; }
        .summary-tile__label { font-size: .63rem; }

        .page-header { gap: .5rem; margin-bottom: .85rem; }
        .page-header__title { font-size: 1rem; }

        .toolbar { padding: .6rem .75rem; }
        .toolbar__row { gap: .35rem; }
        .toolbar .form-select,
        .toolbar .form-control { font-size: .78rem; }

        .table > :not(caption) > * > * { padding: .5rem .65rem; }
        .table thead th { font-size: .65rem; }

        /* Touch-friendly controls (>= 42-44px on mobile; keep compact popover/table icon pills clean) */
        .form-control-sm,
        .form-select-sm { min-height: 44px; font-size: 16px; }
        .btn-sm:not(.btn-icon):not(.coll-entry-edit):not(.coll-entry-del):not(.coll-entry-save):not(.coll-entry-cancel) {
            min-height: 42px; padding: .4rem .75rem;
            display: inline-flex; align-items: center; justify-content: center; gap: .3rem;
        }
        .khata-search-row .btn,
        .compact-filter-popover > div .btn-sm { min-width: 44px; min-height: 44px; display: inline-flex; align-items: center; justify-content: center; }
        .map-overlay-search .form-control,
        .map-overlay-search .btn { min-height: 42px !important; height: 42px !important; }
        .btn-icon { width: 38px; height: 38px; }

        .card { border-radius: .75rem; }
        .metric-grid { grid-template-columns: 1fr; }

        .khata-filter-area { padding: .65rem .75rem; }
        .khata-filter-inline { gap: .45rem; }
        .khata-filter-inline .form-select,
        .khata-filter-inline .form-control {
            max-width: none !important;
            flex: 1 1 calc(50% - .25rem);
            min-width: 120px;
            min-height: 44px;
            font-size: 16px;
            padding: .35rem .7rem;
        }
    }

    /* ─── Responsive: phone (≤ 480px) ───────────────────────────── */
    @media (max-width: 480px) {
        .summary-grid { gap: .45rem; }
        .summary-tile { padding: .65rem .75rem; }
        .summary-tile__value { font-size: 1rem; }

        .page-header { flex-direction: column; align-items: flex-start; gap: .6rem; }
        .page-header__actions { margin-left: 0; width: 100%; gap: .4rem; }

        /* Stack filter inputs cleanly: full-width search + 2-per-row selects */
        .toolbar__row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .4rem;
        }
        .toolbar__search { grid-column: 1 / -1; min-width: 0; }
        .toolbar__search .input-group { flex-wrap: nowrap; width: 100%; }
        .toolbar__search .input-group .form-control {
            width: 1% !important;
            flex: 1 1 auto !important;
            min-width: 0;
        }
        .toolbar__search .input-group .input-group-text {
            flex: 0 0 auto;
            width: auto !important;
        }
        .toolbar__row > .form-select,
        .toolbar__row > .form-control {
            max-width: 100% !important;
            width: 100%;
        }
        .toolbar__row > span.text-muted { display: none; }
        .toolbar__row > .btn-brand,
        .toolbar__row > a.btn-soft {
            grid-column: span 1;
        }

        .badge-soft { font-size: .67rem; padding: .25rem .5rem; }

        /* Compact pagination on phone */
        .khata-pagination { flex-direction: column; align-items: flex-start; gap: .5rem; }
        .khata-page-nav { flex-wrap: wrap; }
    }

    /* ─── Table horizontal scroll on mobile ─────────────────────── */
    @media (max-width: 767.98px) {
        .table-responsive { -webkit-overflow-scrolling: touch; }
        .table-responsive .dropdown-menu { z-index: 1060; }
    }

    /* ─── Dialogs / modals responsive ───────────────────────────── */
    @media (max-width: 575.98px) {
        .modal-dialog { margin: .5rem; }
        .modal-content { border-radius: .75rem; }
        .modal-header, .modal-body, .modal-footer { padding: .875rem 1rem; }
    }

    /* ─── Desktop Slide-Over Drawer (transforms from Bottom Sheet) ─ */
    @media (min-width: 768px) {
        .modal-drawer .modal-dialog {
            position: fixed; top: 0; right: 0; bottom: 0;
            margin: 0 !important;
            width: 100%; max-width: 460px; height: 100dvh;
            transform: translateX(100%);
            transition: transform .25s cubic-bezier(.16, 1, .3, 1);
        }
        .modal-drawer.show .modal-dialog { transform: translateX(0); }
        .modal-drawer .modal-content {
            height: 100%; border-radius: 1rem 0 0 1rem !important;
            border: 0; box-shadow: -12px 0 36px rgba(15, 23, 42, .14);
            display: flex; flex-direction: column;
        }
        .modal-drawer .modal-body { overflow-y: auto; flex: 1; }
    }
    .sheet-drag-handle {
        width: 38px; height: 4px; border-radius: 9999px;
        background: #cbd5e1; margin: .5rem auto 0;
    }

    /* ─── Segmented Toggle Pills & Currency Prefix ──────────────── */
    .seg-pills {
        display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .35rem; background: #f1f5f9; padding: .28rem;
        border-radius: .75rem; border: 1px solid #e2e8f0;
    }
    .seg-pills--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .seg-pill-btn {
        border: 0; background: transparent; border-radius: .55rem;
        padding: .5rem .65rem; font-size: .82rem; font-weight: 600;
        color: #64748b; cursor: pointer; min-height: 40px;
        display: inline-flex; align-items: center; justify-content: center; gap: .35rem;
        transition: all .15s ease;
    }
    .seg-pill-btn.is-in { background: #ecfdf5; color: #059669; box-shadow: 0 1px 3px rgba(5,150,105,.16); }
    .seg-pill-btn.is-out { background: #fff1f2; color: #e11d48; box-shadow: 0 1px 3px rgba(225,29,72,.16); }
    .seg-pill-btn.is-adj { background: #fffbeb; color: #b45309; box-shadow: 0 1px 3px rgba(180,83,9,.16); }

    /* ─── Dashboard Hero KPI Strip & Collection Progress Card ───── */
    .hero-grid {
        display: grid; gap: .85rem;
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    @media (max-width: 1199.98px) { .hero-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) { .hero-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; } }

    .hero-stat {
        background: #fff;
        border: 1px solid rgba(226, 232, 240, .9);
        border-radius: .95rem;
        padding: 1rem 1.05rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
        display: flex; flex-direction: column; gap: .45rem;
        text-decoration: none; color: inherit;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
        min-width: 0;
    }
    .hero-stat:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: #cbd5e1; color: inherit; }
    .hero-stat__top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
    .hero-stat__label {
        font-size: .72rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: .05em; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .hero-stat__icon {
        width: 34px; height: 34px; border-radius: .65rem; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .hero-stat__icon--emerald { background: #ecfdf5; color: #059669; }
    .hero-stat__icon--indigo  { background: #eef2ff; color: #4f46e5; }
    .hero-stat__icon--rose    { background: #fff1f2; color: #e11d48; }
    .hero-stat__icon--slate   { background: #f1f5f9; color: #334155; }
    .hero-stat__value {
        font-size: clamp(1.05rem, 1vw + .55rem, 1.42rem);
        font-weight: 800; line-height: 1.15; color: #0f172a;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .hero-stat__foot { display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; font-size: .72rem; color: #64748b; }
    .hero-trend {
        display: inline-flex; align-items: center; gap: .2rem;
        padding: .12rem .45rem; border-radius: 9999px; font-size: .68rem; font-weight: 600;
    }
    .hero-trend--up   { background: #ecfdf5; color: #059669; }
    .hero-trend--down { background: #fff1f2; color: #e11d48; }
    .hero-trend--flat { background: #f1f5f9; color: #475569; }

    .collection-progress-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid rgba(226, 232, 240, .95);
        border-radius: .95rem;
        padding: .95rem 1.15rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .05);
    }
    .progress-track {
        height: 10px; border-radius: 9999px; background: #e2e8f0; overflow: hidden;
    }
    .progress-fill {
        height: 100%; border-radius: 9999px;
        background: linear-gradient(90deg, #4f46e5 0%, #059669 100%);
        transition: width .7s cubic-bezier(.16, 1, .3, 1);
    }

    /* ─── Customer Passbook Timeline & Sticky Net Pill ─────────── */
    .net-bal-pill {
        display: inline-flex; align-items: center; gap: .4rem;
        padding: .45rem .9rem; border-radius: 9999px; font-weight: 700; font-size: .88rem;
        border: 1px solid transparent;
    }
    .net-bal-pill--get     { background: #ecfdf5; color: #059669; border-color: #a7f3d0; }
    .net-bal-pill--give    { background: #fff1f2; color: #e11d48; border-color: #fecdd3; }
    .net-bal-pill--settled { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }

    .passbook-timeline {
        display: flex;
        flex-direction: column;
        gap: .5rem;
    }
    .passbook-entry {
        position: relative;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #cbd5e1;
        border-radius: .75rem;
        padding: .6rem .75rem;
        transition: border-color .15s, box-shadow .15s;
    }
    .passbook-entry:hover { box-shadow: var(--shadow-sm); border-color: #cbd5e1; }
    .passbook-entry--in  { border-left-color: #059669; }
    .passbook-entry--out { border-left-color: #e11d48; }
    .passbook-entry--adj { border-left-color: #d97706; }
    .mob-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-top: .35rem;
        padding-top: .35rem;
        border-top: 1px solid #f1f5f9;
        flex-wrap: wrap;
    }
    .mob-card-meta {
        display: flex;
        align-items: center;
        gap: .3rem;
        flex-wrap: wrap;
        min-width: 0;
        flex: 1 1 auto;
    }
    .mob-card-actions {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        flex-shrink: 0;
        margin-left: auto;
    }

    /* ─── Floating Toast Notifications ────────────────────────── */
    .fns-toast-container {
        position: fixed; z-index: 1095;
        top: 4.15rem; right: 1rem;
        display: flex; flex-direction: column; gap: .5rem;
        max-width: min(360px, calc(100vw - 2rem));
        pointer-events: none;
    }
    @media (max-width: 767.98px) {
        .fns-toast-container {
            top: max(.75rem, env(safe-area-inset-top, .75rem));
            left: 50%; right: auto;
            transform: translateX(-50%);
            align-items: center;
        }
    }
    .fns-toast {
        pointer-events: auto;
        display: flex; align-items: center; gap: .55rem;
        padding: .65rem .95rem;
        border-radius: 9999px;
        background: #0f172a; color: #fff;
        font-size: .82rem; font-weight: 600;
        box-shadow: 0 10px 28px rgba(15, 23, 42, .25);
        animation: fnsToastIn .22s ease-out;
    }
    .fns-toast--success { background: #065f46; border: 1px solid #10b981; }
    .fns-toast--danger  { background: #881337; border: 1px solid #f43f5e; }
    .fns-toast--info    { background: #312e81; border: 1px solid #6366f1; }
    @keyframes fnsToastIn { from { opacity: 0; transform: translateY(-10px) scale(.96); } to { opacity: 1; transform: translateY(0) scale(1); } }

    /* ─── Illustrated Empty State ─────────────────────────────── */
    .empty-state-box__icon {
        width: 58px; height: 58px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
    }
    .empty-state-box__icon--indigo  { background: #eef2ff; color: #4f46e5; }
    .empty-state-box__icon--emerald { background: #ecfdf5; color: #059669; }
    .empty-state-box__icon--rose    { background: #fff1f2; color: #e11d48; }
    .empty-state-box__icon--slate   { background: #f1f5f9; color: #475569; }

    /* ─── Quick Preset Pills, Period Summary & Desktop Table Layout ─ */
    .preset-pills {
        display: inline-flex; align-items: center; gap: .35rem; flex-wrap: wrap;
    }
    .preset-pill {
        display: inline-flex; align-items: center; gap: .3rem;
        padding: .32rem .7rem; border-radius: 9999px;
        font-size: .74rem; font-weight: 600; text-decoration: none;
        background: #fff; color: #475569; border: 1px solid #e2e8f0;
        transition: all .15s ease; white-space: nowrap;
    }
    .preset-pill:hover { border-color: var(--brand); color: var(--brand); background: var(--tint-slate); }
    .preset-pill.is-active {
        background: #eef2ff; color: #4f46e5; border-color: #c7d2fe;
        box-shadow: 0 1px 2px rgba(79,70,229,.12);
    }
    .period-summary-pill {
        display: inline-flex; align-items: center; gap: .45rem;
        padding: .34rem .75rem; border-radius: 9999px;
        font-size: .74rem; font-weight: 600; color: #334155;
        background: #f1f5f9; border: 1px solid #e2e8f0; white-space: nowrap;
    }
    @media (min-width: 768px) {
        .desktop-fixed-table { table-layout: fixed; width: 100%; }
    }
    .insights-card {
        background: #fff; border: 1px solid rgba(226, 232, 240, .9);
        border-radius: .9rem; padding: .95rem 1.05rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, .04); height: 100%;
    }
    .stacked-bar {
        display: flex; height: 11px; border-radius: 9999px;
        overflow: hidden; background: #e2e8f0; gap: 2px;
    }
    .stacked-seg--cash   { background: #059669; }
    .stacked-seg--upi    { background: #4f46e5; }
    .stacked-seg--other  { background: #0ea5e9; }
    .stacked-seg--credit { background: #e11d48; }
    .mini-progress {
        height: 4px; border-radius: 9999px; background: #e2e8f0;
        overflow: hidden; margin-top: .35rem;
    }
    .mini-progress__fill {
        height: 100%; border-radius: 9999px;
        background: linear-gradient(90deg, #4f46e5, #059669);
    }
    @media (max-width: 767.98px) {
        .khata-item { padding: .55rem .75rem; gap: .55rem; }
        .btn-pill--icon:not(.btn-pill--mob-sm) { min-width: 44px; min-height: 44px; padding: 0; justify-content: center; }
        .btn-pill--mob-sm { width: 32px !important; height: 32px !important; min-width: 32px !important; min-height: 32px !important; padding: 0 !important; justify-content: center; }
    }

    /* ─── Dashboard Due Loans & Recent Transactions Rows ────────── */
    .dash-due-row,
    .dash-txn-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: .55rem .85rem;
        padding: .72rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fff;
        transition: background .12s ease;
    }
    .dash-due-row:hover,
    .dash-txn-row:hover { background: #f8fafc; }
    .dash-due-row:last-child,
    .dash-txn-row:last-child { border-bottom: none; }

    .dash-due-actions {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: .4rem;
        flex-wrap: wrap;
        padding-left: 2.75rem;
    }
    .dash-txn-meta {
        display: none;
    }
    .btn-pill--compact-icon {
        width: 28px;
        min-width: 28px;
        height: 28px;
        padding: 0;
        justify-content: center;
    }
    @media (min-width: 576px) {
        .dash-due-row {
            grid-template-columns: minmax(0, 1fr) auto auto;
            gap: .85rem;
        }
        .dash-due-actions {
            grid-column: auto;
            padding-left: 0;
            flex-wrap: nowrap;
            justify-content: flex-end;
        }
        .dash-txn-row {
            grid-template-columns: minmax(0, 1fr) 156px 96px;
            gap: .75rem;
        }
        .dash-txn-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: .22rem;
            min-width: 0;
        }
    }
    @media (max-width: 575.98px) {
        .dash-due-actions .btn-pill {
            min-height: 36px;
            font-size: .74rem;
        }
        .btn-pill--compact-icon {
            width: 36px;
            height: 36px;
        }
    }

    /* ─── Customer Split-Pane Detail Panel Alignment ─────────── */
    .cust-panel-net-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .75rem 1.25rem;
        padding: .85rem 1.25rem;
        background: #fff;
        border-bottom: 1px solid #e2e8f0;
        flex-shrink: 0;
    }
    .cust-panel-net-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: .45rem;
    }
    .cust-panel-grid {
        display: grid;
        grid-template-columns: minmax(145px, 1.3fr) 82px 82px 96px;
        gap: .65rem;
        align-items: center;
        padding: .7rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        background: #fff;
    }
    .cust-panel-grid--head {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding-top: .5rem;
        padding-bottom: .5rem;
        flex-shrink: 0;
    }
    .cust-panel-grid--row:hover { background: #f8fafc; }
    .cust-panel-col-ref { display: none; min-width: 0; }
    .cust-panel-inline-ref { display: flex; }

    @media (min-width: 1200px) {
        .cust-panel-grid {
            grid-template-columns: minmax(160px, 1.25fr) minmax(130px, 1fr) minmax(78px, auto) minmax(84px, auto) 98px;
        }
        .cust-panel-col-ref { display: block; }
        .cust-panel-inline-ref { display: none !important; }
    }
</style>
