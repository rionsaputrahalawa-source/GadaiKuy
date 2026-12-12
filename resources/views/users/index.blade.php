@extends('layouts.app')
@section('title',$customersOnly ? 'Nasabah' : 'Pengguna')
@section('content')
<header class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4"><div><h1>{{ $customersOnly ? 'Nasabah' : 'Pengguna' }}</h1><p class="text-secondary mb-0">{{ $customersOnly ? 'Periksa data nasabah dan verifikasi dokumen identitas.' : 'Kelola akun dan akses pengguna GadaiKuy.' }}</p></div>
@if(!$customersOnly)<div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="{{ route('users.support') }}">Bantuan masuk</a><a class="btn btn-primary" href="{{ route('users.create') }}">Tambah pengguna</a></div>@endif</header>
<section class="card p-3 p-md-4"><form method="get" class="row g-2 align-items-end mb-4">
<div class="col-md-6"><label for="search" class="form-label">Cari {{ $customersOnly ? 'nasabah' : 'pengguna' }}</label><input id="search" type="search" class="form-control" name="q" placeholder="Nama, email, atau ID pegawai" value="{{ request('q') }}" maxlength="100"></div>
<div class="col-md-4"><label for="filter" class="form-label">Filter</label><select name="filter" id="filter" class="form-select"><option value="">Semua</option>@foreach(($customersOnly ? ['pending'=>'Belum diverifikasi','verified'=>'Terverifikasi','inactive'=>'Nonaktif'] : ['active'=>'Aktif','inactive'=>'Nonaktif','admin'=>'Administrator','petugas'=>'Petugas','nasabah'=>'Nasabah']) as $value => $label)<option value="{{ $value }}" @selected(request('filter') === $value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-2"><button class="btn btn-outline-secondary">Terapkan</button></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>{{ $customersOnly ? 'Kontak' : 'Peran' }}</th><th>{{ $customersOnly ? 'Identitas' : 'Status' }}</th><th class="text-end">Aksi</th></tr></thead><tbody>
@forelse($users as $row)<tr><td><strong>{{ $row->name }}</strong><small class="d-block text-secondary">{{ $row->email }}</small></td>
<td>{{ $customersOnly ? ($row->phone ?: '—') : ['admin'=>'Administrator','petugas'=>'Petugas','nasabah'=>'Nasabah'][$row->role] }}</td><td>{{ $customersOnly ? ($row->verified_at ? 'Terverifikasi' : ($row->identity_path ? 'Menunggu verifikasi' : 'Belum diunggah')) : ($row->is_active ? 'Aktif' : 'Nonaktif') }}</td>
<td class="text-end">@if($customersOnly)<a href="{{ route('customers.show', $row) }}">Periksa</a>@elseif($row->role !== 'admin')<a href="{{ route('users.edit', $row) }}">Kelola</a>@elseif(auth()->id() === $row->id)<a href="{{ route('profile') }}">Profil</a>@else — @endif</td></tr>
@empty<tr><td colspan="4" class="text-center py-5 text-secondary">Tidak ada pengguna yang sesuai.</td></tr>@endforelse
</tbody></table></div>{{ $users->links('pagination::bootstrap-5') }}</section>
@endsection
