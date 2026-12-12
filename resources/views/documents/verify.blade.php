@extends('layouts.app')
@section('title', 'Verifikasi transaksi')
@section('content')
<h1 class="mb-4">Verifikasi transaksi</h1>
<div class="card p-4" style="max-width: 640px">
    <h2 class="h4">{{ $loan->number }}</h2>
    <dl class="row mt-3">
        <dt class="col-sm-5">Nasabah</dt><dd class="col-sm-7">{{ $loan->name }}</dd>
        <dt class="col-sm-5">Barang jaminan</dt><dd class="col-sm-7">{{ $loan->item_name }}</dd>
        <dt class="col-sm-5">Jatuh tempo</dt><dd class="col-sm-7">{{ \Carbon\CarbonImmutable::parse($loan->due_on)->locale('id')->translatedFormat('d F Y') }}</dd>
        <dt class="col-sm-5">Status saat ini</dt><dd class="col-sm-7">{{ $status }}</dd>
    </dl>
    <p class="text-secondary">Periksa bukti pembayaran sebelum mengonfirmasi dana pada rincian transaksi.</p>
    <div><a class="btn btn-primary" href="{{ route('loans.show', $loan->id) }}">Buka rincian transaksi</a></div>
</div>
@endsection
