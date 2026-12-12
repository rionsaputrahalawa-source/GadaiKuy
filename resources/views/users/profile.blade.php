@extends('layouts.app')
@section('title','Profil saya')
@section('content')
<header class="mb-4"><h1>Profil saya</h1><p class="text-secondary mb-0">Kelola data pribadi dan keamanan akun Anda.</p></header>
<div class="row g-4"><div class="col-xl-7"><section class="card p-4 h-100"><h2 class="h5 mb-4">Data pribadi</h2>
<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data">@csrf @method('put')
<label for="name" class="form-label">Nama lengkap</label><input id="name" name="name" required class="form-control mb-3" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name">
<label for="email" class="form-label">Alamat email</label><input id="email" class="form-control mb-3" value="{{ $user->email }}" readonly>
<label for="phone" class="form-label">Nomor telepon</label><input id="phone" name="phone" type="tel" class="form-control mb-3" value="{{ old('phone', $user->phone) }}" maxlength="25" autocomplete="tel">
<label for="address" class="form-label">Alamat</label><textarea id="address" name="address" class="form-control" maxlength="500" rows="3" autocomplete="street-address">{{ old('address', $user->address) }}</textarea>
@if($user->role === 'nasabah')
<hr class="my-4"><h3 class="h6">Verifikasi identitas</h3>
<p class="small text-secondary">{{ $user->verified_at ? 'Identitas diverifikasi pada '.$user->verified_at->locale('id')->translatedFormat('d F Y').'.' : ($user->identity_path ? 'Dokumen sudah diterima dan menunggu pemeriksaan petugas.' : 'Unggah foto KTP untuk diperiksa petugas sebelum pencairan.') }}</p>
@if($user->identity_path)<a href="{{ route('users.identity', $user) }}" target="_blank" rel="noopener">Lihat dokumen tersimpan</a>@endif
<label for="identity" class="form-label mt-2 d-block">{{ $user->identity_path ? 'Ganti foto identitas' : 'Foto identitas' }}</label><input id="identity" type="file" name="identity" accept="image/jpeg,image/png" class="form-control" aria-describedby="identity-hint">
<div id="identity-hint" class="form-text">JPG atau PNG, maksimal 4 MB. Mengganti nama atau dokumen memerlukan verifikasi ulang.</div>
@endif
<button type="submit" class="btn btn-primary mt-4">Simpan profil</button>
</form></section></div>
<div class="col-xl-5"><section class="card p-4"><h2 class="h5 mb-4">Ubah kata sandi</h2><form method="post" action="{{ route('profile.password') }}">@csrf @method('put')
<label for="current" class="form-label">Kata sandi saat ini</label><input required id="current" name="current_password" type="password" class="form-control mb-3" autocomplete="current-password">
<label for="pass" class="form-label">Kata sandi baru</label><input required minlength="10" maxlength="72" id="pass" name="password" type="password" class="form-control" autocomplete="new-password" aria-describedby="pass-help">
<div class="form-text mb-3" id="pass-help">Minimal 10 karakter, gunakan huruf dan angka.</div>
<label for="confirm" class="form-label">Konfirmasi kata sandi baru</label><input required id="confirm" name="password_confirmation" type="password" class="form-control" autocomplete="new-password">
<button class="btn btn-outline-secondary mt-4">Ubah kata sandi</button></form></section></div></div>
@endsection
