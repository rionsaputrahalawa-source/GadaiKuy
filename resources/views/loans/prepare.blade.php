@extends('layouts.app')
@section('title','Pencairan pinjaman')
@section('content')
@php($rp = fn($n) => 'Rp'.number_format($n,0,',','.'))
<header class="page-head mb-4"><div><h1>Pencairan pinjaman</h1><p class="text-secondary">{{ $app->reference }} · {{ $app->name }}</p></div></header>
<div class="row g-4">
<section class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 mb-4">Ketentuan yang disetujui</h2>
<dl class="row g-2"><dt class="col-6">Barang jaminan</dt><dd class="col-6">{{ $app->item_name }}</dd>
@foreach(['appraisal'=>'Nilai taksiran','principal'=>'Pokok pinjaman','admin_fee'=>'Administrasi','interest_amount'=>'Bunga tenor','net_disbursed'=>'Pencairan bersih','settlement_total'=>'Pelunasan awal'] as $key=>$label)
<dt class="col-6">{{ $label }}</dt><dd class="col-6">{{ $rp($terms[$key]) }}</dd>@endforeach
<dt class="col-6">Tenor</dt><dd class="col-6">{{ $terms['tenor_days'] }} hari</dd></dl></div></div></section>
<section class="col-lg-7"><form class="card border-0 shadow-sm" action="{{ route('loans.disburse',$app->id) }}" method="post">@csrf
<div class="card-body p-4"><h2 class="h5 mb-3">Penyerahan dana dan penyimpanan</h2>
<div class="mb-3"><label for="location" class="form-label">Lokasi penyimpanan</label><input class="form-control" name="location" id="location" maxlength="120" value="{{ old('location') }}" required></div>
<div class="mb-3"><label for="shelf" class="form-label">Nomor rak atau lemari</label><input class="form-control" name="shelf" id="shelf" maxlength="80" value="{{ old('shelf') }}" required></div>
@if(!$app->verified_at)<p class="alert alert-warning">Identitas nasabah perlu diverifikasi oleh petugas sebelum pencairan.</p>@endif
<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirmed" value="1" id="confirmed" required><label class="form-check-label" for="confirmed">Dana bersih {{ $rp($terms['net_disbursed']) }} telah diserahkan dan barang jaminan telah diterima.</label></div>
<button class="btn btn-dark" type="submit" @disabled(!$app->verified_at)>Konfirmasi pencairan</button></div></form></section></div>
@endsection
