@extends('layouts.app')
@section('title','Pengaturan')
@section('content')
<div class="ws-title-row"><div><h1>Pengaturan sistem</h1><p>Kelola tarif pinjaman, kebijakan denda, dan kategori barang.</p></div></div>
<section class="ws-panel mb-4"><div class="ws-panel-head"><div><h2>Tarif dan kebijakan gadai</h2><p>Perubahan berlaku untuk penawaran dan periode baru. Kontrak berjalan menyimpan tarif yang telah disepakati.</p></div></div>
<form class="ws-panel-body" method="post" action="{{ route('settings.update') }}">@csrf @method('put')
    <div class="ws-form-section"><h3>Pinjaman</h3><div class="ws-forms">
        <label>Batas pinjaman dari taksiran (%)<input required type="number" name="max_loan_percent" step=".01" min=".01" max="100" class="form-control" value="{{ old('max_loan_percent',$settings['max_loan_bps']/100) }}"></label>
        <label>Biaya administrasi awal (Rp)<input required type="number" name="admin_fee" min="0" max="1000000000" class="form-control" value="{{ old('admin_fee',$settings['admin_fee']) }}"></label>
    </div></div>
    <div class="ws-form-section"><h3>Bunga per tenor</h3><div class="ws-forms">@foreach($tariffs as $tariff)
        <label>Tenor {{ $tariff->days }} hari (%)<input required type="number" name="rates[{{ $tariff->days }}]" min="0" max="100" step=".01" class="form-control" value="{{ old('rates.'.$tariff->days,$tariff->interest_bps/100) }}"></label>
    @endforeach</div></div>
    <div class="ws-form-section"><h3>Keterlambatan</h3><div class="ws-forms">
        <label>Denda per hari dari pokok (%)<input required type="number" name="fine_daily_percent" class="form-control" min="0" max="100" step=".01" value="{{ old('fine_daily_percent',$settings['fine_daily_bps']/100) }}"></label>
        <label>Batas hari pengenaan denda<input required type="number" name="fine_max_days" class="form-control" min="0" max="7" value="{{ old('fine_max_days',$settings['fine_max_days']) }}"></label>
    </div></div>
    <button class="btn btn-primary" type="submit">Simpan kebijakan</button>
</form></section>
<section class="ws-panel"><div class="ws-panel-head"><div><h2>Kategori barang</h2><p>Kategori aktif tersedia pada pengajuan baru.</p></div></div><div class="ws-panel-body">
    @foreach($categories as $category)
    <form class="ws-category-row" action="{{ route('categories.update',$category->id) }}" method="post">@csrf @method('put')
        <input required name="name" class="form-control" maxlength="80" aria-label="Nama kategori {{ $category->name }}" value="{{ $category->name }}">
        <select class="form-select" name="is_active" aria-label="Status {{ $category->name }}"><option value="1" @selected($category->is_active)>Aktif</option><option value="0" @selected(!$category->is_active)>Nonaktif</option></select>
        <button class="btn btn-outline-secondary" type="submit">Simpan</button>
    </form>
    @endforeach
    <form class="ws-form-section pb-0" action="{{ route('categories.store') }}" method="post">@csrf<input type="hidden" name="is_active" value="1">
        <label for="category-name" class="form-label">Tambah kategori</label><div class="d-flex gap-2"><input class="form-control" id="category-name" name="name" placeholder="Nama kategori baru" required maxlength="80"><button class="btn btn-primary" type="submit">Tambahkan</button></div>
    </form>
</div></section>
@endsection
