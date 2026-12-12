@extends('layouts.app')
@section('title','Verifikasi nasabah')
@section('content')
<a href="{{ route('customers.index') }}">Daftar nasabah</a><header class="my-4"><h1>{{ $user->name }}</h1><p class="text-secondary">Pemeriksaan identitas nasabah</p></header>
<div class="card p-4" style="max-width:48rem"><dl class="row">
<dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $user->email }}</dd>
<dt class="col-sm-4">Telepon</dt><dd class="col-sm-8">{{ $user->phone ?: 'Belum diisi' }}</dd>
<dt class="col-sm-4">Alamat</dt><dd class="col-sm-8">{{ $user->address ?: 'Belum diisi' }}</dd>
<dt class="col-sm-4">Status akun</dt><dd class="col-sm-8">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
<dt class="col-sm-4">Status identitas</dt><dd class="col-sm-8">{{ $user->verified_at ? 'Terverifikasi pada '.$user->verified_at->locale('id')->translatedFormat('d F Y') : 'Belum terverifikasi' }}</dd>
</dl>
@if($user->identity_path)<div><a class="btn btn-outline-secondary" href="{{ route('users.identity', $user) }}" target="_blank" rel="noopener">Buka dokumen identitas</a></div>
@if(!$user->verified_at && $user->is_active)<form class="border-top mt-4 pt-4" method="post" action="{{ route('customers.verify', $user) }}">@csrf
<input type="hidden" name="version" value="{{ hash('sha256', $user->identity_path.'|'.$user->name) }}">
<div class="form-check"><input required class="form-check-input" id="confirmed" type="checkbox" name="confirmed" value="1"><label for="confirmed" class="form-check-label">Saya telah mencocokkan data nasabah dengan dokumen identitas asli.</label></div><button class="btn btn-primary mt-3">Verifikasi identitas</button></form>@endif
@else<p class="alert alert-light mb-0">Nasabah belum mengunggah dokumen identitas.</p>@endif</div>
@endsection
