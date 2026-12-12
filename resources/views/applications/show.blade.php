@extends('layouts.app')
@section('title', 'Detail pengajuan')
@section('content')
@php
    $money = static fn ($n) => 'Rp'.number_format((int)$n, 0, ',', '.');
    $pct = static fn ($bps) => rtrim(rtrim(number_format($bps / 100, 2, ',', '.'),'0'),',').'%';
    $maximum = \App\Domain\Pawn::maximumLoan((int) $record->appraisal, $terms['max_ltv_bp']);
@endphp
<a class="d-inline-block mb-3" href="{{ route('applications.index') }}">Semua pengajuan</a>
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-start mb-4"><div><p class="text-secondary mb-1">{{ $record->reference }}</p><h1 class="mb-1">{{ $record->item_name }}</h1><p class="text-secondary mb-0">{{ $category }} · {{ $customer->name }}</p></div><span class="badge text-bg-light border rounded-pill px-3 py-2">{{ $labels[$record->status] }}</span></div>
<div class="row g-4">
<div class="col-xl-6"><section class="card p-4 mb-4">
<h2 class="h5 mb-3">Detail barang</h2><dl class="row mb-0">
@foreach(['Layanan awal'=>($record->type === 'online' ? 'Taksiran online' : 'Gadai langsung'), 'Tanggal pengajuan'=>\Illuminate\Support\Carbon::parse($record->created_at)->translatedFormat('d F Y'), 'Merek / tipe'=>trim(($record->brand ?? '').' '.($record->model ?? '')), 'Tahun pembelian'=>$record->purchase_year, 'Kondisi'=>$record->condition, 'Kelengkapan'=>$record->accessories, 'Catatan'=>$record->notes] as $label=>$value)
@if($value)<dt class="col-sm-5 text-secondary">{{ $label }}</dt><dd class="col-sm-7">{{ $value }}</dd>@endif
@endforeach
</dl>
@if($photos)
<h3 class="h6 mt-3">Foto barang</h3><div class="d-flex flex-wrap gap-2">
@foreach($photos as $index=>$path)
<a href="{{ route('applications.photo', [$record->id,$index]) }}" target="_blank" rel="noopener"><img class="rounded border" src="{{ route('applications.photo', [$record->id,$index]) }}" alt="Foto {{ $record->item_name }} {{ $index+1 }}" width="84" height="84" style="object-fit:cover" loading="lazy"></a>
@endforeach
</div>
@endif
</section>
@if($record->estimate || $record->appraisal)
<section class="card p-4 mb-4"><h2 class="h5 mb-3">Hasil penaksiran</h2><dl class="row mb-0">
@if($record->estimate)<dt class="col-sm-6">Estimasi online</dt><dd class="col-sm-6">{{ $money($record->estimate) }}</dd>
@if(!$record->appraisal)<dt class="col-sm-6">Perkiraan plafon</dt><dd class="col-sm-6">{{ $money(\App\Domain\Pawn::maximumLoan((int) $record->estimate, $terms['max_ltv_bp'])) }}</dd>@endif
@endif
@if($record->appraisal)<dt class="col-sm-6">Taksiran akhir</dt><dd class="col-sm-6">{{ $money($record->appraisal) }}</dd>
<dt class="col-sm-6">Hasil pemeriksaan</dt><dd class="col-sm-6">{{ $record->inspection_notes }}</dd>@endif</dl></section>
@endif
</div>
<div class="col-xl-6">
<section class="card p-4 mb-4">
@if($record->status === 'submitted')
    <h2 class="h5">Estimasi online</h2>
    @if($staff)
    <form method="post" action="{{ route('applications.estimate', $record->id) }}">@csrf
        <label class="form-label" for="estimate">Estimasi nilai barang (Rp)</label><input id="estimate" class="form-control mb-3" type="number" min="1" max="100000000000" name="estimate" value="{{ old('estimate') }}" required>
        <button class="btn btn-primary" type="submit">Kirim estimasi</button>
    </form>
    @else<p class="mb-0">Petugas sedang meninjau data dan foto barang Anda. Hasil estimasi akan muncul di sini.</p>@endif
@elseif($record->status === 'estimated')
    <h2 class="h5">Estimasi awal tersedia</h2><p>Nilai akhir ditentukan setelah petugas memeriksa kondisi dan keaslian barang di gerai.</p>
    @if(!$staff)<form method="post" action="{{ route('applications.convert', $record->id) }}">@csrf
    <label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="confirmed" value="1" required><span class="form-check-label">Saya ingin melanjutkan ke pemeriksaan fisik.</span></label>
    <button class="btn btn-primary">Lanjutkan ke gadai langsung</button></form>
    @else<p class="text-secondary mb-0">Menunggu keputusan nasabah.</p>@endif
@elseif($record->status === 'inspection')
    <h2 class="h5">Pemeriksaan fisik</h2>
    @if($staff)
    @if(!$customer->verified_at)<p class="alert alert-warning"><a href="{{ route('customers.show',$record->user_id) }}">Verifikasi identitas nasabah</a> sebelum menyelesaikan pemeriksaan ini.</p>@endif
    <form method="post" action="{{ route('applications.inspect', $record->id) }}">@csrf
        <label class="form-label" for="appraisal">Nilai taksiran akhir (Rp)</label><input name="appraisal" id="appraisal" type="number" min="1" max="100000000000" value="{{ old('appraisal') }}" class="form-control mb-3" required>
        <label class="form-label" for="inspection_notes">Hasil pemeriksaan fisik dan keaslian</label><textarea name="inspection_notes" id="inspection_notes" class="form-control mb-3" rows="3" maxlength="1500" required>{{ old('inspection_notes') }}</textarea>
        <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="physical_check" value="1" required><span class="form-check-label">Saya telah memeriksa barang dan identitas asli nasabah secara langsung.</span></label>
        <button class="btn btn-primary">Kirim hasil penaksiran</button>
    </form>
    @else<p class="mb-0">Bawa barang, kelengkapannya, dan identitas asli ke gerai. Petugas akan mencatat hasil pemeriksaan dan penawaran pinjaman.</p>@endif
@elseif($record->status === 'offered')
    <h2 class="h5">Penawaran pinjaman</h2><p class="text-secondary">Pinjaman maksimal <strong>{{ $money($maximum) }}</strong> ({{ $pct($terms['max_ltv_bp']) }} dari taksiran akhir).</p>
    <form method="get" action="{{ route('applications.quote', $record->id) }}">
        <label class="form-label" for="principal">Pokok pinjaman (Rp)</label><input type="number" id="principal" name="principal" min="{{ $terms['admin_fee']+1 }}" max="{{ $maximum }}" value="{{ old('principal',$quote['principal'] ?? $maximum) }}" class="form-control mb-3" required>
        <label class="form-label" for="tenor">Tenor pinjaman</label><select id="tenor" name="tenor" class="form-select mb-3" required>
        @foreach($terms['rates'] as $days=>$bps)<option value="{{ $days }}" @selected(old('tenor',$quote['tenor_days'] ?? 30) == $days)>{{ $days }} hari · bunga {{ $pct($bps) }}</option>@endforeach</select>
        <button class="btn btn-outline-primary">{{ $quote ? 'Hitung ulang' : 'Lihat rincian biaya' }}</button>
    </form>
    @if($quote)
    <hr class="my-4"><h3 class="h5">Rincian yang akan disetujui</h3>
    @include('applications.terms', ['snapshot'=>$quote])
    <form action="{{ route('applications.agree',$record->id) }}" method="post">@csrf
        <input type="hidden" name="quote" value="{{ $signed }}">
        @if($staff)<label for="consent_reference" class="form-label">Nomor bukti persetujuan tertulis nasabah</label><input class="form-control mb-3" id="consent_reference" name="consent_reference" value="{{ old('consent_reference') }}" maxlength="150" required>@endif
        <label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="consent" value="1" required><span class="form-check-label">{{ $staff ? 'Nasabah telah memeriksa rincian di atas dan menandatangani persetujuan di gerai.' : 'Saya menyetujui nilai pinjaman, biaya, tenor, dan ketentuan di atas.' }}</span></label>
        <button class="btn btn-primary">{{ $staff ? 'Catat persetujuan nasabah' : 'Setujui penawaran' }}</button>
    </form>
    @endif
@elseif(in_array($record->status, ['agreed','disbursed']))
    <h2 class="h5">Rincian persetujuan</h2>
    @if($record->terms_snapshot)@include('applications.terms',['snapshot'=>json_decode($record->terms_snapshot,true)])@endif
    @if($staff && $record->status === 'agreed')<a class="btn btn-primary" href="{{ route('loans.prepare',$record->id) }}">Proses pencairan</a>
    @elseif($record->status === 'disbursed')<a href="{{ route('loans.index') }}">Lihat transaksi gadai</a>
    @else<p class="text-secondary mb-0">Menunggu petugas memproses pencairan di gerai.</p>@endif
@elseif($record->status === 'rejected')
    <h2 class="h5">Alasan penolakan</h2><p class="mb-0">{{ $record->rejection_reason }}</p>
@else
    <h2 class="h5">Pengajuan dibatalkan</h2><p class="mb-0">Anda dapat membuat pengajuan baru dari menu pengajuan.</p>
@endif
</section>
@if($staff && in_array($record->status,['submitted','inspection']))
<details class="card p-4 mb-4"><summary>Tolak pengajuan</summary><form method="post" action="{{ route('applications.reject',$record->id) }}" class="mt-3">@csrf
    <label class="form-label" for="rejection_reason">Alasan penolakan untuk nasabah</label><textarea name="rejection_reason" id="rejection_reason" class="form-control mb-3" maxlength="500" required>{{ old('rejection_reason') }}</textarea><button class="btn btn-outline-danger">Tolak pengajuan ini</button>
</form></details>
@elseif(!$staff && in_array($record->status,['submitted','estimated','inspection','offered']))
<details class="card p-4 mb-4"><summary>Batalkan pengajuan</summary><form method="post" action="{{ route('applications.cancel',$record->id) }}" class="mt-3">@csrf
    <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirmed" value="1" required><span class="form-check-label">Saya ingin membatalkan pengajuan ini.</span></label><button class="btn btn-outline-danger">Konfirmasi pembatalan</button>
</form></details>
@endif
</div></div>
@endsection
