@extends('layouts.app')
@section('title','Rincian transaksi')
@section('content')
@php
$rp = fn($n) => 'Rp'.number_format($n,0,',','.');
$date = fn($n) => \Carbon\Carbon::parse($n)->locale('id')->translatedFormat('d F Y');
$label = fn($value) => \App\Domain\Pawn::label($value);
$staff = auth()->user()->role !== 'nasabah';
$pending = $payments->firstWhere('status','pending');
$open = in_array($record->status,['active','auction_review'],true);
@endphp
<header class="page-head mb-4 d-flex flex-wrap align-items-start justify-content-between gap-3"><div><a href="{{ route('loans.index') }}">Semua transaksi</a><h1 class="mt-2">{{ $record->item_name }}</h1><p class="text-secondary mb-0">{{ $record->number }} · {{ $record->name }}</p></div>
<a class="btn btn-outline-secondary" href="{{ route('loans.receipt',$record->id) }}">Unduh Surat Bukti Gadai</a></header>
<div class="row g-3 mb-4">
@foreach(['Pokok pinjaman'=>$rp($record->principal),'Jatuh tempo'=>$date($record->due_on),'Status transaksi'=>$label($record->status)] as $caption=>$value)
<div class="col-md-4"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><div class="text-secondary small mb-2">{{ $caption }}</div><div class="h5 mb-0">{{ $value }}</div></div></div></div>@endforeach
</div>
<div class="row g-4 mb-4">
<section class="col-xl-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 mb-4">Rincian kontrak</h2>
<dl class="row gy-1">
@foreach(['Kategori'=>$record->category,'Kondisi'=>$record->condition,'Tanggal pencairan'=>$date($record->originated_on),'Nilai taksiran'=>$rp($record->appraisal),'Tenor awal'=>$record->tenor_days.' hari','Bunga tenor awal'=>number_format($record->interest_rate_bp/100,2,',','.').'%','Administrasi sekali bayar'=>$rp($record->admin_fee),'Pencairan bersih'=>$rp($record->net_disbursed)] as $caption=>$value)
<dt class="col-6 fw-normal text-secondary">{{ $caption }}</dt><dd class="col-6 text-end">{{ $value }}</dd>@endforeach
</dl></div></div></section>
<section class="col-xl-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 mb-4">{{ $open || $record->status === 'auction' ? 'Tagihan saat ini' : 'Tagihan saat penyelesaian' }}</h2>
<dl class="row gy-1">@foreach(['Pokok pinjaman'=>$debt['principal'],'Bunga tenor awal'=>$debt['interest'],'Denda keterlambatan'=>$debt['fine']] as $caption=>$amount)
<dt class="col-6 fw-normal text-secondary">{{ $caption }}</dt><dd class="col-6 text-end">{{ $rp($amount) }}</dd>@endforeach
<dt class="col-6 border-top pt-3">Total</dt><dd class="col-6 border-top text-end fw-bold pt-3">{{ $rp($debt['total']) }}</dd></dl>
<p class="small text-secondary mb-0">Bunga awal berlaku penuh sampai pelunasan. Tarif denda {{ number_format($record->daily_fine_bp/100,2,',','.') }}% per hari, maksimal {{ $record->fine_cap_days }} hari sepanjang transaksi.</p>
</div></div></section></div>
@if($open && !$pending)
@include('loans._request')
@endif
@if($pending && $staff)
<section class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5">Verifikasi pembayaran</h2>
<p>Permintaan {{ strtolower($label($pending->type)) }} sejumlah <strong>{{ $rp($pending->total) }}</strong>.</p>
<form method="post" action="{{ route('loans.verify',[$record->id,$pending->id]) }}" class="row g-3">@csrf<input type="hidden" name="action" value="confirm">
<div class="col-md-6"><label class="form-label" for="reference">Nomor bukti pembayaran</label><input class="form-control" name="reference" maxlength="100" id="reference" required></div>
<div class="col-md-6"><label class="form-label" for="received">Jumlah diterima (Rp)</label><input type="number" class="form-control" name="received" id="received" min="0" required></div>
<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="confirmed" value="1" required> Dana telah diterima dan bukti pembayaran telah diperiksa.</label></div>
<div class="col-auto"><button type="submit" class="btn btn-dark">Konfirmasi penerimaan dana</button></div></form>
<form method="post" action="{{ route('loans.verify',[$record->id,$pending->id]) }}" class="mt-3">@csrf<input type="hidden" name="action" value="reject"><button class="btn btn-outline-secondary">Tolak permintaan</button></form>
</div></section>
@elseif($pending)
<p class="alert alert-info">Pembayaran {{ $rp($pending->total) }} menunggu verifikasi petugas.</p>
@endif
@if($item) @include('loans._inventory') @endif
@if($auction || ($staff && $open && $debt['days_late'] > 7)) @include('loans._auction') @endif
<section class="card border-0 shadow-sm"><div class="card-body p-4"><h2 class="h5 mb-3">Riwayat pembayaran dan perpanjangan</h2>
@if($payments->isEmpty())<p class="text-secondary mb-0">Belum ada pembayaran untuk transaksi ini.</p>
@else<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Nominal</th><th>Status</th><th>Referensi</th></tr></thead><tbody>
@foreach($payments as $p)<tr><td>{{ $date($p->created_at) }}</td><td>{{ $label($p->type) }}@if($p->tenor_days)<small class="d-block text-secondary">{{ $p->tenor_days }} hari @if($p->due_after)· s.d. {{ $date($p->due_after) }}@endif</small>@endif</td><td>{{ $rp($p->total) }}</td><td>{{ $label($p->status) }}</td><td>{{ $p->reference ?? '—' }}</td></tr>@endforeach
</tbody></table></div>@endif</div></section>
@endsection
