<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Welcome') &middot; {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root { --brand: #0f766e; }
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        html { overflow-x: hidden; }
        body {
            min-height: 100dvh; display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #0b4f49 0%, #0f766e 55%, #14b8a6 100%);
            padding: max(1rem, env(safe-area-inset-top)) 1rem max(1rem, env(safe-area-inset-bottom));
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            position: relative; overflow-x: hidden; overflow-y: auto; margin: 0;
        }
        /* soft decorative blobs */
        body::before, body::after {
            content: ''; position: fixed; border-radius: 50%; pointer-events: none;
            background: rgba(255,255,255,.06); filter: blur(2px);
        }
        body::before { width: 360px; height: 360px; top: -120px; right: -90px; }
        body::after  { width: 280px; height: 280px; bottom: -110px; left: -80px; }
        .auth-wrap { width: 100%; max-width: 420px; position: relative; z-index: 1; }
        .auth-brand { text-align: center; color: #fff; margin-bottom: 1.5rem; }
        .auth-brand .auth-logo {
            width: 60px; height: 60px; border-radius: 18px;
            background: rgba(255,255,255,.16); backdrop-filter: blur(6px);
            display: inline-flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 20px rgba(0,0,0,.18); margin-bottom: .75rem;
        }
        .auth-brand .auth-logo i { font-size: 1.9rem; color: #fff; }
        .auth-brand h3 { font-weight: 700; letter-spacing: -.01em; }
        .auth-card {
            width: 100%; border: none; border-radius: 1.25rem;
            box-shadow: 0 20px 60px rgba(0,0,0,.28);
            background: rgba(255,255,255,.98);
        }
        .auth-card .card-body { padding: 2rem !important; }
        .form-control {
            border-radius: .65rem; border-color: #e2e8f0; padding: .6rem .8rem; font-size: .95rem;
        }
        .form-control:focus {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 16%, transparent);
        }
        .form-label { font-weight: 500; font-size: .85rem; color: #334155; }
        .btn-brand {
            background: var(--brand); border-color: var(--brand); color: #fff;
            font-weight: 600; border-radius: .65rem; padding: .6rem; transition: filter .15s, transform .1s;
        }
        .btn-brand:hover { filter: brightness(.92); color: #fff; }
        .btn-brand:active { transform: translateY(1px); }
        a { color: var(--brand); text-decoration: none; font-weight: 500; }
        a:hover { text-decoration: underline; }
        .alert { border-radius: .65rem; border: none; }
    </style>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-brand">
        <span class="auth-logo"><i class="bi bi-journal-bookmark-fill"></i></span>
        <h3 class="mt-1 mb-0">{{ config('app.name') }}</h3>
        <small class="opacity-75">Your digital ledger</small>
    </div>
    <div class="card auth-card">
        <div class="card-body">
            @include('components.flash')
            @yield('content')
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
