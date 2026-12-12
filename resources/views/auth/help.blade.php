@extends('auth.shell')
@section('title','Hubungi Administrator')
@section('content')
<section class="form-card"><p class="eyebrow dark"><span></span> Bantuan akses</p><h1>Hubungi administrator</h1><p class="intro">Sampaikan kendala akses Anda. Administrator dapat menindaklanjuti melalui email yang Anda cantumkan.</p>
<form method="post" action="{{ route('help.submit') }}">@csrf
<label for="name">Nama lengkap</label><input id="name" name="name" required maxlength="100" value="{{ old('name', auth()->user()?->name) }}" autocomplete="name">
<label for="email">Email untuk dihubungi</label><input id="email" name="email" type="email" required maxlength="254" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email">
<label for="message">Kendala yang dialami</label><textarea id="message" name="message" required minlength="10" maxlength="1500" rows="4" aria-describedby="no-secret">{{ old('message') }}</textarea><small id="no-secret">Jaga kerahasiaan kata sandi dan nomor identitas Anda.</small>
<button class="button primary">Kirim permintaan bantuan</button></form><div class="card-end"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></div></section>
@endsection
