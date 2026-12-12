<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0f172a"><meta name="referrer" content="same-origin">
<title>@yield('title') · GadaiKuy</title>
<link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
<header class="public-nav">
<a class="public-logo" href="{{ route('portal') }}" aria-label="GadaiKuy, beranda nasabah">
<span class="public-mark"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m12 2.5 8 3.3v5.5c0 5-3.4 8.7-8 10.2-4.6-1.5-8-5.2-8-10.2V5.8z" stroke="currentColor" stroke-width="1.8"/><path d="m8.5 12 2.4 2.2 4.5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
<span>Gadai<span class="accent">Kuy</span></span>
</a>
<nav aria-label="Navigasi portal">
    @if(!request()->routeIs('help'))
        <a href="{{ route('help') }}">Bantuan</a>
    @endif

    @auth
        <a href="{{ route('dashboard') }}">Dashboard</a>
    @else
        <a href="{{ route('login') }}">Portal Petugas</a>
        <a href="{{ route('login') }}">Portal Admin</a>
    @endauth
</nav>
</header>
<main class="@yield('class','auth-main')">
@if(session('status')) <div class="notice success" role="status">{{ session('status') }}</div> @endif
@if($errors->any()) <div class="notice errors" role="alert"><strong>Periksa kembali isian Anda.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
@yield('content')
</main>
<footer class="public-footer"><span>© {{ now()->year }} GadaiKuy</span><span>Aman, Cepat, dan Terpercaya</span></footer>
@stack('scripts')
</body></html>
