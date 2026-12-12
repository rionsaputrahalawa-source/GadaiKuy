<section class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5 mb-3">Pembayaran gadai</h2>
<details class="border rounded p-3 mb-2"><summary class="fw-semibold">Ajukan pelunasan</summary>
<form method="post" action="{{ route('loans.pay',$record->id) }}" class="mt-3">@csrf
<input type="hidden" name="type" value="settlement"><input type="hidden" name="quote" value="{{ $debt['total'] }}">
<label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="confirmed" value="1" required> Saya menyetujui total pelunasan {{ $rp($debt['total']) }}.</label>
<button class="btn btn-dark" type="submit">Ajukan pelunasan</button></form></details>
<details class="border rounded p-3"><summary class="fw-semibold">Ajukan perpanjangan</summary>
<p class="text-secondary mt-3">Biaya perpanjangan membayar bunga untuk tenor baru. Pokok, bunga awal, dan denda yang sudah timbul tetap diperhitungkan saat pelunasan.</p>
@foreach($terms['rates'] as $days=>$rate)
@php($fee = \App\Domain\Pawn::portion($record->principal,$rate))
<form method="post" action="{{ route('loans.pay',$record->id) }}" class="d-flex flex-wrap gap-3 align-items-center justify-content-between border-top py-3">@csrf
<input type="hidden" name="type" value="extension"><input type="hidden" name="tenor" value="{{ $days }}"><input type="hidden" name="quote" value="{{ $fee }}">
<label class="form-check"><input type="checkbox" class="form-check-input" name="confirmed" value="1" required> Setuju {{ $days }} hari · biaya {{ $rp($fee) }} ({{ number_format($rate/100,2,',','.') }}%)</label>
<button class="btn btn-outline-secondary" type="submit">Ajukan {{ $days }} hari</button></form>
@endforeach</details></div></section>
