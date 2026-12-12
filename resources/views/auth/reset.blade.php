@extends('auth.shell')
@section('title','Atur Ulang Kata Sandi')
@section('content')
<section class="form-card"><p class="eyebrow dark"><span></span> Keamanan akun</p><h1>Kata sandi baru</h1><p class="intro">Gunakan kata sandi baru untuk mengamankan akun GadaiKuy Anda.</p>
<form method="post" action="{{ route('password.update') }}">@csrf
<input type="hidden" name="token" value="{{ $token }}">
<label for="email">Alamat email</label><input id="email" type="email" name="email" required value="{{ old('email', $email) }}" autocomplete="username">
<label for="password">Kata sandi baru</label><input id="password" type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"><small>Minimal 10 karakter, gunakan huruf dan angka.</small>
<label for="confirm">Konfirmasi kata sandi</label><input id="confirm" type="password" name="password_confirmation" required autocomplete="new-password">
<button class="button primary">Simpan kata sandi</button></form><div class="card-end"><a href="{{ route('password.request') }}">Minta tautan pemulihan baru</a></div></section>
@endsection
