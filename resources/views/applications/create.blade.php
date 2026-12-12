@extends('layouts.app')
@section('title', 'Buat pengajuan')
@section('content')
<a class="d-inline-block mb-3" href="{{ route('applications.index') }}">Semua pengajuan</a>
<h1 class="mb-1">Buat pengajuan</h1>
<p class="text-secondary mb-4">Cantumkan kondisi dan kelengkapan barang agar petugas dapat melakukan penaksiran.</p>
<form class="card p-4" method="post" action="{{ route('applications.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
    @if($staff)
        <input type="hidden" name="type" value="direct">
        <div class="col-12"><label for="user_id" class="form-label">Nasabah</label><select name="user_id" id="user_id" class="form-select" required>
            <option value="">Pilih nasabah terdaftar</option>@foreach($customers as $person)<option value="{{ $person->id }}" @selected(old('user_id') == $person->id)>{{ $person->name }} · {{ $person->email }}</option>@endforeach
        </select></div>
    @else
        <div class="col-12"><label for="type" class="form-label">Layanan</label><select name="type" id="type" class="form-select">
            <option value="online" @selected(old('type',$type) === 'online')>Taksiran online</option><option value="direct" @selected(old('type',$type) === 'direct')>Gadai langsung di gerai</option>
        </select><div class="form-text">Taksiran online memberi estimasi awal melalui foto. Untuk pencairan, barang tetap diperiksa di gerai.</div></div>
    @endif
    <div class="col-md-6"><label for="category_id" class="form-label">Kategori barang</label><select id="category_id" name="category_id" class="form-select" required>
        <option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
    </select></div>
    <div class="col-md-6"><label for="item_name" class="form-label">Nama barang</label><input name="item_name" id="item_name" class="form-control" value="{{ old('item_name') }}" placeholder="Contoh: Cincin emas 5 gram" maxlength="120" required></div>
    <div class="col-md-4"><label for="brand" class="form-label">Merek</label><input name="brand" id="brand" class="form-control" value="{{ old('brand') }}" maxlength="100"></div>
    <div class="col-md-4"><label for="model" class="form-label">Tipe atau model</label><input name="model" id="model" class="form-control" value="{{ old('model') }}" maxlength="100"></div>
    <div class="col-md-4"><label for="purchase_year" class="form-label">Tahun pembelian</label><input type="number" min="1900" max="{{ now()->year }}" name="purchase_year" id="purchase_year" class="form-control" value="{{ old('purchase_year') }}"></div>
    <div class="col-md-6"><label for="condition" class="form-label">Kondisi barang</label><textarea id="condition" name="condition" class="form-control" rows="2" required maxlength="240" placeholder="Kondisi fisik dan fungsi barang">{{ old('condition') }}</textarea></div>
    <div class="col-md-6"><label for="accessories" class="form-label">Kelengkapan</label><textarea id="accessories" name="accessories" class="form-control" rows="2" maxlength="240" placeholder="Contoh: Kotak dan sertifikat">{{ old('accessories') }}</textarea></div>
    <div class="col-12"><label for="photos" class="form-label">Foto barang</label><input type="file" name="photos[]" id="photos" class="form-control" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="photo-help"><div id="photo-help" class="form-text">Untuk taksiran online, unggah 1–4 foto. Gunakan JPG, PNG, atau WebP dengan ukuran maksimal 4 MB per foto.</div></div>
    <div class="col-12"><label for="notes" class="form-label">Catatan tambahan <span class="text-secondary">(opsional)</span></label><textarea id="notes" name="notes" class="form-control" rows="2" maxlength="1000">{{ old('notes') }}</textarea></div>
    </div>
    <div class="d-flex flex-wrap gap-3 align-items-center mt-4"><button class="btn btn-primary" type="submit">Kirim pengajuan</button><a href="{{ route('applications.index') }}" class="text-secondary">Batal</a></div>
</form>
@endsection
