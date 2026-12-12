@php
$stage = $auction->status ?? null;
$buttons = match($stage) {
    null, 'rejected' => ['submitted'=>'Ajukan evaluasi lelang'],
    'submitted' => ['pending'=>'Kirim ke admin'],
    'pending' => auth()->user()->role === 'admin' ? ['approved'=>'Setujui lelang','rejected'=>'Tolak lelang'] : [],
    'approved' => ['in_progress'=>'Mulai proses lelang'],
    'in_progress' => ['sold'=>'Catat penjualan'],
    'sold' => ['completed'=>'Selesaikan lelang'],
    default => []
};
@endphp
<section class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5">Evaluasi lelang</h2>
<p>Status · <strong>{{ $stage === 'pending' ? 'Menunggu persetujuan admin' : ($stage ? $label($stage) : 'Menunggu evaluasi lelang') }}</strong></p>
@if($auction && $auction->sale_amount !== null)
<dl class="row">
@foreach(['Hasil penjualan'=>$auction->sale_amount,'Pokok terbayar'=>$auction->principal_amount,'Bunga terbayar'=>$auction->interest_amount,'Denda terbayar'=>$auction->fine_amount,'Kelebihan milik nasabah'=>$auction->surplus,'Kekurangan yang perlu diselesaikan'=>$auction->shortfall] as $caption=>$value)
<dt class="col-7 fw-normal text-secondary">{{ $caption }}</dt><dd class="col-5 text-end">{{ $rp($value) }}</dd>@endforeach
</dl>@endif
@if($staff && $buttons && ($stage !== 'rejected' || ($open && $debt['days_late']>7)) && !$pending)
<form class="row g-3" method="post" action="{{ route('loans.auction',$record->id) }}">@csrf
<div class="col-12"><label for="auction-notes" class="form-label">{{ $stage === 'sold' ? 'Bukti penyelesaian hak nasabah atau tindak lanjut kekurangan' : 'Catatan dan dasar tindakan' }}</label>
<textarea class="form-control" id="auction-notes" name="notes" rows="2" minlength="5" maxlength="2000" required></textarea></div>
@if($stage === 'in_progress')
<div class="col-md-6"><label for="sale-price" class="form-label">Hasil penjualan resmi (Rp)</label><input class="form-control" id="sale-price" type="number" name="price" min="1" required></div>
<div class="col-md-6"><label for="sale-ref" class="form-label">Nomor risalah lelang</label><input class="form-control" id="sale-ref" name="reference" maxlength="150" required></div>
@endif
<div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" value="1" name="confirmed" required> Tahap ini telah diperiksa sesuai perjanjian dan prosedur lelang yang berlaku.</label></div>
<div class="col-12 d-flex flex-wrap gap-2">@foreach($buttons as $action=>$caption)<button class="btn {{ $action === 'rejected' ? 'btn-outline-secondary' : 'btn-dark' }}" name="action" value="{{ $action }}">{{ $caption }}</button>@endforeach</div>
</form>
@endif
@if($events->isNotEmpty())<details class="mt-3"><summary>Riwayat tahapan</summary><ul class="mt-3 mb-0">@foreach($events as $event)<li class="mb-2">{{ $date($event->created_at) }} · {{ $event->status === 'pending' ? 'Menunggu persetujuan admin' : $label($event->status) }}@if($staff)<span class="text-secondary"> · {{ $event->notes }}</span>@endif</li>@endforeach</ul></details>@endif
</div></section>
