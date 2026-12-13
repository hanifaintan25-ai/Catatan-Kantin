<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Catatan Kantin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    $nav = [
        ['dashboard', 'Dashboard', 'dash', 'dashboard'],
        ['transaksi.index', 'Transaksi', 'trx', 'transaksi.*'],
        ['laporan.index', 'Laporan Keuangan', 'rep', 'laporan.*'],
        ['target.index', 'Target Keuntungan', 'target', 'target.*'],
    ];
@endphp
<div class="app">
    <aside class="sidebar">
        <div class="brand">
            <svg width="36" height="36" viewBox="0 0 32 32" aria-hidden="true">
                <ellipse cx="16" cy="26" rx="13.5" ry="3.6" fill="#4FA675"/>
                <path d="M16 6 L25.5 23 H6.5 Z" fill="#F4C542" stroke="#F4C542" stroke-width="2.4" stroke-linejoin="round"/>
                <path d="M16 6 C16 3 19.5 1.6 22 2.6 C21 5 18.5 6 16 6Z" fill="#7FCF9C"/>
            </svg>
            <div>
                <div class="brand-name">Catatan Kantin</div>
                <div class="brand-sub">{{ config('kantin.business_name') }}</div>
            </div>
        </div>
        <nav class="nav" aria-label="Menu utama">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    @include('partials.icon', ['name' => $icon, 'size' => 20])
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="side-foot"><p>Data tersimpan di database server.</p></div>
    </aside>

    <main class="main" id="main">
        @yield('content')
    </main>
</div>

<div id="toast" class="toast {{ session('status') ? 'show' : '' }}" role="status" aria-live="polite">
    @if (session('status'))
        <span>{{ session('status') }}@if (session('status_sub'))<small>{{ session('status_sub') }}</small>@endif</span>
    @endif
</div>

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
