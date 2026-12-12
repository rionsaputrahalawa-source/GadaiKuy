<section class="card border-0 shadow-sm mb-4"><div class="card-body p-4"><h2 class="h5">Penyimpanan barang</h2>
<p class="mb-0">{{ $label($item->status) }} · Masuk {{ $date($item->stored_at) }}
@if($item->released_at)· Keluar {{ $date($item->released_at) }}@endif</p>
@if($staff)<p class="text-secondary mt-2">{{ $item->location }} · {{ $item->shelf }}</p>
@if(in_array($item->status,['stored','ready'],true))
<details class="border rounded p-3 mt-3"><summary class="fw-semibold">Ubah lokasi penyimpanan</summary>
<form method="post" action="{{ route('loans.store',$record->id) }}" class="row g-3 mt-1">@csrf<input type="hidden" name="action" value="move">
<div class="col-md-6"><label for="inv-location" class="form-label">Lokasi</label><input class="form-control" id="inv-location" name="location" maxlength="120" value="{{ $item->location }}" required></div>
<div class="col-md-6"><label for="inv-shelf" class="form-label">Rak atau lemari</label><input class="form-control" id="inv-shelf" name="shelf" maxlength="80" value="{{ $item->shelf }}" required></div>
<div class="col-12"><button class="btn btn-dark">Simpan lokasi</button></div></form></details>@endif
@if($item->status === 'ready' && $record->status === 'settled')
<form method="post" action="{{ route('loans.store',$record->id) }}" class="mt-3">@csrf<input type="hidden" name="action" value="release">
<label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirmed" value="1" required> Identitas nasabah telah diperiksa dan barang telah diserahkan.</label>
<button type="submit" class="btn btn-dark">Catat serah terima</button></form>@endif
@endif</div></section>
