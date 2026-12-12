@extends('auth.shell')
@section('title','Daftar Nasabah')
@section('content')
<section class="form-card"><p class="eyebrow dark"><span></span> Portal Nasabah</p><h1>Buat akun nasabah</h1><p class="intro">Gunakan nama sesuai identitas dan alamat email aktif Anda.</p>
<form method="post" action="{{ route('register.store') }}">@csrf
<label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
<label for="email">Alamat email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email">
<label for="password">Kata sandi</label><input id="password" type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="hint"><small id="hint">Minimal 10 karakter, gunakan huruf dan angka.</small>
<label for="confirm">Konfirmasi kata sandi</label><input id="confirm" type="password" name="password_confirmation" required autocomplete="new-password">
<button class="button primary">Daftar akun</button>
</form><div class="card-end">Sudah memiliki akun? <a href="{{ route('customer.login') }}">Masuk ke akun</a></div></section>
@endsection
