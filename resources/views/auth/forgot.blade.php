@extends('auth.shell')
@section('title','Pemulihan Akun')
@section('content')
<section class="form-card"><p class="eyebrow dark"><span></span> Keamanan akun</p><h1>Lupa kata sandi?</h1><p class="intro">Masukkan alamat email akun Anda untuk menerima tautan pemulihan kata sandi.</p>
<form method="post" action="{{ route('password.email') }}">@csrf
<label for="email">Alamat email terdaftar</label><input id="email" type="email" name="email" required value="{{ old('email') }}" autocomplete="email" placeholder="nama@contoh.id">
<button class="button primary">Kirim tautan pemulihan</button>
</form><div class="card-end"><a href="{{ route('login') }}">Masuk petugas</a><span aria-hidden="true"> · </span><a href="{{ route('customer.login') }}">Masuk nasabah</a></div></section>
@endsection
