@php
    $viewer = auth()->user();
    $isStaff = $viewer->role !== 'nasabah';
    $isAdmin = $viewer->role === 'admin';
    $roleName = ['admin'=>'Administrator','petugas'=>'Petugas gadai','nasabah'=>'Nasabah'][$viewer->role];
    $unreadCount = $viewer->unreadNotifications()->count();
    $initials = collect(preg_split('/\s+/', trim($viewer->name)))->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word,0,1)))->implode('');
    $groups = [
        'Ruang kerja' => [
            ['Dasbor','dashboard','dashboard','dashboard'],
            ['Pengajuan','application','applications.index','applications.*'],
            ['Transaksi','receipt','loans.index','loans.index|loans.show|loans.prepare'],
            ['Pembayaran','wallet','loans.payments','loans.payments'],
            ['Inventaris','box','loans.inventory','loans.inventory',$isStaff],
            ['Lelang','gavel','loans.auctions','loans.auctions',$isStaff],
            ['Nasabah','people','customers.index','customers.*',$isStaff],
        ],
        'Administrasi' => [
            ['Laporan','chart','reports.index','reports.*',$isAdmin],
            ['Pengguna','users','users.index','users.*',$isAdmin],
            ['Pengaturan','settings','settings.index','settings.*',$isAdmin],
            ['Log aktivitas','history','audit.index','audit.*',$isAdmin],
        ],
        'Akun saya' => [
            ['Notifikasi','bell','notices.index','notices.*'],
            ['Profil saya','user','profile','profile*'],
        ],
    ];
    $pageTitle = trim($__env->yieldContent('title', 'Dasbor'));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102b31"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} · GadaiKuy</title>
    <link rel="icon" href="{{ asset('assets/mark.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/workspace.css') }}">
    @stack('styles')
</head>
<body class="ws-body">
@include('layouts.icons')
<a class="ws-skip" href="#main">Langsung ke konten</a>
<div class="ws-shell">
    <button type="button" tabindex="-1" class="ws-scrim" data-menu-close aria-label="Tutup menu"></button>
    <aside class="ws-sidebar" id="workspace-sidebar" aria-label="Navigasi ruang kerja">
        <div class="ws-brand-row"><a class="ws-brand" href="{{ route('dashboard') }}"><img src="{{ asset('assets/mark.svg') }}" alt="" width="35" height="35">Gadai<span>Kuy</span></a><button type="button" class="ws-menu-close ws-icon-button" data-menu-close aria-label="Tutup menu"><svg><use href="#i-close"/></svg></button></div>
        <nav class="ws-navigation" aria-label="Navigasi utama">
            @foreach($groups as $name => $links)
                @if(collect($links)->contains(fn($link) => $link[4] ?? true))
                    <div class="ws-nav-section"><p>{{ $name }}</p>
                    @foreach($links as $link)
                        @if($link[4] ?? true)
                            @php($current = request()->routeIs(...explode('|', $link[3])))
                            <a href="{{ route($link[2]) }}" class="ws-nav-link {{ $current ? 'current' : '' }}" @if($current) aria-current="page" @endif><svg class="ws-icon"><use href="#i-{{ $link[1] }}"/></svg><span>{{ $link[0] }}</span>@if($link[2] === 'notices.index' && $unreadCount)<span class="ws-count">{{ $unreadCount }}</span>@endif</a>
                        @endif
                    @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        <div class="ws-sidefoot"><a href="{{ route('profile') }}" class="ws-profile-link"><span class="ws-avatar">{{ $initials }}</span><span><strong>{{ $viewer->name }}</strong><small>{{ $roleName }}</small></span></a><form action="{{ route('logout') }}" method="post">@csrf<button type="submit" class="ws-icon-button" title="Keluar" aria-label="Keluar"><svg><use href="#i-logout"/></svg></button></form></div>
    </aside>
    <div class="ws-content">
        <header class="ws-topbar">
            <div class="ws-breadcrumb"><button type="button" id="ws-open" class="ws-icon-button" aria-controls="workspace-sidebar" aria-expanded="false" aria-label="Buka menu"><svg><use href="#i-menu"/></svg></button><span>Ruang kerja</span><svg><use href="#i-chevron"/></svg><strong>{{ $pageTitle }}</strong></div>
            <div class="ws-header-actions"><span class="ws-date"><svg class="ws-icon"><use href="#i-calendar"/></svg>{{ now()->locale('id')->translatedFormat('d M Y') }}</span><a href="{{ route('notices.index') }}" aria-label="Notifikasi{{ $unreadCount ? ', '.$unreadCount.' belum dibaca' : '' }}" class="ws-icon-button"><svg><use href="#i-bell"/></svg>@if($unreadCount)<i></i>@endif</a></div>
        </header>
        <main id="main" class="ws-main" tabindex="-1">
            @if(session('status') || session('success'))<div class="alert alert-success" role="status">{{ session('status') ?: session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Periksa kembali isian Anda.</strong><ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/workspace.js') }}" defer></script>
@stack('scripts')
</body></html>
