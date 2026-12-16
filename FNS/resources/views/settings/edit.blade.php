@extends('layouts.app')
@section('title', 'Settings')

@section('content')
@php $settingsBack = safe_return_url(route('dashboard')); @endphp
<x-page-header title="Settings" subtitle="Company info, theme, privacy and integrations" icon="bi-gear">
    <a href="{{ $settingsBack }}" class="btn btn-soft btn-sm" data-smart-back data-fallback-url="{{ route('dashboard') }}">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</x-page-header>
<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf @method('PUT')

    {{-- ── Privacy & Display ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-eye-slash text-brand"></i> Privacy &amp; Display
        </div>
        <div class="card-body">
            <div class="row g-3">

                {{-- Privacy Mode Toggle --}}
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-between p-3 rounded-3"
                         style="background:#f8fafc;border:1px solid #e2e8f0">
                        <div>
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-incognito text-brand me-1"></i> Privacy Mode
                            </div>
                            <div class="text-muted small">
                                When enabled, all customer names are replaced with random dummy names (e.g. <em>Alexander Brown</em>, <em>Sarah Davis</em>…).
                                Useful when sharing your screen. Each customer always gets the same dummy name.
                            </div>
                        </div>
                        <div class="ms-3 flex-shrink-0">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       id="privacyModeToggle" name="privacy_mode" value="1"
                                       @checked(old('privacy_mode', $setting->privacy_mode ?? false))
                                       style="width:3rem;height:1.5rem;cursor:pointer">
                                <label class="form-check-label fw-semibold ms-1" for="privacyModeToggle"
                                       style="cursor:pointer;line-height:1.5rem">
                                    {{ ($setting->privacy_mode ?? false) ? 'ON' : 'OFF' }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Display Name Override --}}
                <div class="col-md-6">
                    <label class="form-label">Custom Label <span class="text-muted small">(optional)</span></label>
                    <input type="text" name="display_name" value="{{ old('display_name', $setting->display_name) }}"
                           class="form-control @error('display_name') is-invalid @enderror"
                           placeholder="e.g. Customer, Party, Client…">
                    @error('display_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">
                        Replaces every customer name with this single label across all views.
                        Leave blank to show real names (or dummy names if Privacy Mode is on).
                    </div>
                </div>

                <div class="col-md-6 d-flex align-items-start pt-md-4">
                    <div class="alert alert-info mb-0 py-2 px-3 small w-100">
                        <i class="bi bi-info-circle me-1"></i>
                        To hide a <strong>specific</strong> customer from all views and totals — go to the
                        <strong>Customers</strong> list and click the
                        <i class="bi bi-eye-slash"></i> icon on that customer's row.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Company Information ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-building text-brand"></i> Company Information
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" value="{{ old('company_name', $setting->company_name) }}"
                           class="form-control @error('company_name') is-invalid @enderror" required>
                    @error('company_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="company_phone" value="{{ old('company_phone', $setting->company_phone) }}"
                           class="form-control @error('company_phone') is-invalid @enderror">
                    @error('company_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="company_email" value="{{ old('company_email', $setting->company_email) }}"
                           class="form-control @error('company_email') is-invalid @enderror">
                    @error('company_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Currency</label>
                    <select name="currency" class="form-select">
                        @foreach(['INR','USD','EUR','GBP','AED'] as $cur)
                            <option value="{{ $cur }}" @selected(old('currency', $setting->currency)===$cur)>{{ $cur }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Timezone</label>
                    <input type="text" name="timezone" value="{{ old('timezone', $setting->timezone) }}"
                           class="form-control @error('timezone') is-invalid @enderror">
                    @error('timezone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Address</label>
                    <textarea name="company_address" rows="2" class="form-control">{{ old('company_address', $setting->company_address) }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Logo</label>
                    <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                    @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if($setting->logo)
                        <img src="{{ asset('storage/'.$setting->logo) }}" alt="logo" class="mt-2 rounded" style="height:48px">
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ── Google Maps ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-map text-danger"></i> Google Maps Integration
        </div>
        <div class="card-body">
            <label class="form-label">Google Maps API Key</label>
            <input type="text" name="google_maps_api_key"
                   value="{{ old('google_maps_api_key', $setting->google_maps_api_key) }}"
                   class="form-control @error('google_maps_api_key') is-invalid @enderror"
                   placeholder="AIza…">
            <div class="form-text">Used for the map picker on customer forms. Leave blank to use plain lat/lng inputs.</div>
            @error('google_maps_api_key') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>

    {{-- ── Mobile Layout ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-phone text-brand"></i> Mobile Layout
        </div>
        <div class="card-body">
            <p class="small text-muted mb-3">Choose how the customer list appears on mobile screens.</p>
            <div class="d-flex gap-4 flex-wrap">
                <div class="layout-option @if(old('mobile_layout', $setting->mobile_layout ?? 'app') === 'app') selected @endif" onclick="selectLayout('app')">
                    <input type="radio" name="mobile_layout" id="layoutApp" value="app"
                        @checked(old('mobile_layout', $setting->mobile_layout ?? 'app') === 'app') class="d-none">
                    <label for="layoutApp" class="d-block text-center cursor-pointer p-3 rounded-3 border layout-option-label" style="min-width:120px">
                        <i class="bi bi-phone fs-2 d-block mb-1 text-brand"></i>
                        <span class="fw-semibold small">App View</span>
                        <div class="text-muted" style="font-size:.72rem">Card list, no scroll</div>
                    </label>
                </div>
                <div class="layout-option @if(old('mobile_layout', $setting->mobile_layout ?? 'app') === 'web') selected @endif" onclick="selectLayout('web')">
                    <input type="radio" name="mobile_layout" id="layoutWeb" value="web"
                        @checked(old('mobile_layout', $setting->mobile_layout ?? 'app') === 'web') class="d-none">
                    <label for="layoutWeb" class="d-block text-center cursor-pointer p-3 rounded-3 border layout-option-label" style="min-width:120px">
                        <i class="bi bi-table fs-2 d-block mb-1 text-brand"></i>
                        <span class="fw-semibold small">Web View</span>
                        <div class="text-muted" style="font-size:.72rem">Table with scroll</div>
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Theme & Appearance ── --}}
    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2">
            <i class="bi bi-palette2 text-brand"></i> Theme &amp; Appearance
        </div>
        <div class="card-body">

            {{-- Presets --}}
            <div class="mb-4">
                <label class="form-label fw-semibold mb-2">Quick Presets</label>
                <div class="d-flex gap-2 flex-wrap">
                    @foreach([
                        'teal'   => ['#0f766e', 'Teal'],
                        'blue'   => ['#1d4ed8', 'Blue'],
                        'violet' => ['#7c3aed', 'Violet'],
                        'green'  => ['#15803d', 'Green'],
                        'orange' => ['#c2410c', 'Orange'],
                        'dark'   => ['#1f2937', 'Dark'],
                    ] as $pk => [$pc, $pl])
                    <button type="button" class="theme-preset-btn" data-preset="{{ $pk }}"
                            style="color:{{ $pc }};border-color:{{ $pc }}">
                        <span class="theme-preset-dot" style="background:{{ $pc }}"></span>
                        {{ $pl }}
                    </button>
                    @endforeach
                </div>
            </div>

            {{-- Color pickers --}}
            <div class="mb-4">
                <label class="form-label fw-semibold mb-2">Colors</label>
                <div class="row g-3">
                    @foreach([
                        ['theme_accent',       'Accent / Brand',     '#0f766e', 'Buttons & active states'],
                        ['theme_sidebar_from', 'Sidebar Top',        '#0b4f49', 'Gradient start color'],
                        ['theme_sidebar_to',   'Sidebar Bottom',     '#0f766e', 'Gradient end color'],
                        ['theme_sidebar_text', 'Sidebar Text',       '#ffffff', 'Nav links & icons'],
                        ['theme_topbar_bg',    'Header Background',  '#ffffff', 'Top bar fill'],
                        ['theme_topbar_text',  'Header Text',        '#1f2937', 'Title & icon color'],
                        ['theme_body_color',   'Body Text',          '#1f2937', 'Main content text'],
                        ['theme_page_bg',      'Page Background',    '#f3f5f7', 'Canvas color'],
                    ] as [$cid, $clabel, $cdefault, $chelp])
                    <div class="col-6 col-sm-4 col-md-3">
                        <label class="form-label small fw-semibold d-block mb-1">{{ $clabel }}</label>
                        <div class="color-picker-group">
                            <input type="color"
                                   id="cp_{{ $cid }}"
                                   name="{{ $cid }}"
                                   value="{{ old($cid, $setting->{$cid} ?? $cdefault) }}"
                                   class="theme-color-picker"
                                   data-hex="hx_{{ $cid }}">
                            <input type="text"
                                   id="hx_{{ $cid }}"
                                   value="{{ old($cid, $setting->{$cid} ?? $cdefault) }}"
                                   class="hex-input"
                                   data-picker="cp_{{ $cid }}"
                                   maxlength="7"
                                   placeholder="#000000">
                        </div>
                        <div class="text-muted mt-1" style="font-size:.7rem">{{ $chelp }}</div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Typography --}}
            <div>
                <label class="form-label fw-semibold mb-2">Typography</label>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Font Family</label>
                        <select name="theme_font_family" class="form-select" id="fontFamilySelect">
                            @foreach([
                                'system'  => 'System Default (Segoe UI)',
                                'inter'   => 'Inter',
                                'poppins' => 'Poppins',
                                'nunito'  => 'Nunito',
                                'roboto'  => 'Roboto',
                                'lato'    => 'Lato',
                            ] as $fk => $fl)
                            <option value="{{ $fk }}"
                                    @selected(old('theme_font_family', $setting->theme_font_family ?? 'system') === $fk)>
                                {{ $fl }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Font Size</label>
                        <div class="d-flex gap-2 pt-1">
                            @foreach(['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large'] as $sk => $sl)
                            <div class="form-check form-check-inline mb-0">
                                <input class="form-check-input" type="radio"
                                       name="theme_font_size" id="fs_{{ $sk }}" value="{{ $sk }}"
                                       @checked(old('theme_font_size', $setting->theme_font_size ?? 'md') === $sk)>
                                <label class="form-check-label small" for="fs_{{ $sk }}">{{ $sl }}</label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-brand px-4">
            <i class="bi bi-check-lg me-1"></i> Save Settings
        </button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    // Preset colour maps
    const presets = {
        teal:   { theme_accent:'#0f766e', theme_sidebar_from:'#0b4f49', theme_sidebar_to:'#0f766e',  theme_sidebar_text:'#ffffff', theme_topbar_bg:'#ffffff', theme_topbar_text:'#1f2937', theme_body_color:'#1f2937', theme_page_bg:'#f3f5f7' },
        blue:   { theme_accent:'#1d4ed8', theme_sidebar_from:'#1e3a8a', theme_sidebar_to:'#1d4ed8',  theme_sidebar_text:'#ffffff', theme_topbar_bg:'#ffffff', theme_topbar_text:'#1f2937', theme_body_color:'#1f2937', theme_page_bg:'#f0f4ff' },
        violet: { theme_accent:'#7c3aed', theme_sidebar_from:'#4c1d95', theme_sidebar_to:'#7c3aed',  theme_sidebar_text:'#ffffff', theme_topbar_bg:'#ffffff', theme_topbar_text:'#1f2937', theme_body_color:'#1f2937', theme_page_bg:'#f5f3ff' },
        green:  { theme_accent:'#15803d', theme_sidebar_from:'#14532d', theme_sidebar_to:'#15803d',  theme_sidebar_text:'#ffffff', theme_topbar_bg:'#ffffff', theme_topbar_text:'#1f2937', theme_body_color:'#1f2937', theme_page_bg:'#f0fdf4' },
        orange: { theme_accent:'#c2410c', theme_sidebar_from:'#7c2d12', theme_sidebar_to:'#c2410c',  theme_sidebar_text:'#ffffff', theme_topbar_bg:'#ffffff', theme_topbar_text:'#1f2937', theme_body_color:'#1f2937', theme_page_bg:'#fff7ed' },
        dark:   { theme_accent:'#14b8a6', theme_sidebar_from:'#111827', theme_sidebar_to:'#1f2937',  theme_sidebar_text:'#e5e7eb', theme_topbar_bg:'#1f2937', theme_topbar_text:'#f9fafb', theme_body_color:'#f9fafb', theme_page_bg:'#0f172a' },
    };

    // Apply preset values to all colour pickers + hex inputs
    document.querySelectorAll('.theme-preset-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const p = presets[btn.dataset.preset];
            if (!p) return;
            Object.entries(p).forEach(([key, val]) => {
                const picker = document.getElementById('cp_' + key);
                const hex    = document.getElementById('hx_' + key);
                if (picker) picker.value = val;
                if (hex)    hex.value    = val;
            });
        });
    });

    // Sync colour picker → hex text
    document.querySelectorAll('.theme-color-picker').forEach(picker => {
        picker.addEventListener('input', () => {
            const hex = document.getElementById(picker.dataset.hex);
            if (hex) hex.value = picker.value;
        });
    });

    // Sync hex text → colour picker
    document.querySelectorAll('.hex-input').forEach(hex => {
        hex.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(hex.value)) {
                const picker = document.getElementById(hex.dataset.picker);
                if (picker) picker.value = hex.value;
            }
        });
    });

    // Privacy mode toggle label
    const privacyToggle = document.getElementById('privacyModeToggle');
    if (privacyToggle) {
        privacyToggle.addEventListener('change', function () {
            this.nextElementSibling.textContent = this.checked ? 'ON' : 'OFF';
        });
    }

    // Mobile layout radio helper
    window.selectLayout = function (value) {
        document.getElementById(value === 'app' ? 'layoutApp' : 'layoutWeb').checked = true;
        document.querySelectorAll('.layout-option').forEach(el => el.classList.remove('selected'));
        event.currentTarget.classList.add('selected');
    };
})();
</script>
@endpush
@endsection
