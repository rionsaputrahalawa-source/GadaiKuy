@extends('auth.shell')
@section('title','Masuk Nasabah')
@section('content')
<section class="form-card"><p class="eyebrow dark"><span></span> Portal Nasabah</p><h1>Selamat datang kembali</h1><p class="intro">Masuk untuk melihat pinjaman dan pengajuan Anda.</p>
<form method="post" action="{{ route('customer.login.submit') }}">@csrf
<label for="identity">Alamat email</label><input autofocus required id="identity" type="email" name="identity" value="{{ old('identity') }}" placeholder="nama@contoh.id" autocomplete="username">
<label for="password">Kata sandi</label><input id="password" name="password" type="password" required autocomplete="current-password">
<div class="align-right"><a href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
<button class="button primary">Masuk ke akun</button>
</form><div class="card-end">Belum memiliki akun? <a href="{{ route('register') }}">Daftar nasabah</a></div></section>
@endsection
