@extends('layouts.app')
@section('title', 'Pengajuan gadai')
@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div><h1 class="mb-1">Pengajuan gadai</h1><p class="text-secondary mb-0">{{ $staff ? 'Tinjau pengajuan dan hasil pemeriksaan barang nasabah.' : 'Pantau taksiran, penawaran pinjaman, dan status barang Anda.' }}</p></div>
    <a class="btn btn-primary" href="{{ route('applications.create') }}">Buat pengajuan</a>
</div>
<section class="card p-4">
    <form action="{{ route('applications.index') }}" class="row g-3 align-items-end mb-4">
        <div class="col-md"><label class="form-label" for="q">Cari pengajuan</label><input id="q" class="form-control" name="q" value="{{ request('q') }}" placeholder="{{ $staff ? 'Nomor, barang, atau nasabah' : 'Nomor atau nama barang' }}" maxlength="100"></div>
        <div class="col-md-4"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Semua status</option>@foreach($labels as $key=>$label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Terapkan</button></div>
    </form>
    @if($rows->count())
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Barang</th>@if($staff)<th>Nasabah</th>@endif<th>Layanan</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach($rows as $row)
        <tr><td><a class="fw-semibold text-decoration-none" href="{{ route('applications.show', $row->id) }}">{{ $row->item_name }}</a><small class="d-block text-secondary">{{ $row->reference }}</small></td>
        @if($staff)<td>{{ $row->customer }}</td>@endif
        <td>{{ $row->type === 'online' ? 'Taksiran online' : 'Gadai langsung' }}</td>
        <td>{{ \Illuminate\Support\Carbon::parse($row->created_at)->translatedFormat('d M Y') }}</td>
        <td><span class="badge rounded-pill text-bg-light border">{{ $labels[$row->status] ?? $row->status }}</span></td>
        <td><a href="{{ route('applications.show', $row->id) }}" aria-label="Lihat detail pengajuan {{ $row->reference }}">Detail</a></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $rows->links() }}
    @else
    <div class="text-center py-5"><h2 class="h5">Tidak ada pengajuan{{ request()->filled('q') || request()->filled('status') ? ' yang cocok' : '' }}</h2>
        @if(request()->filled('q') || request()->filled('status'))<a href="{{ route('applications.index') }}">Tampilkan semua pengajuan</a>
        @else<p class="text-secondary mb-3">Mulai dengan mencatat barang yang akan ditaksir.</p><a class="btn btn-outline-primary" href="{{ route('applications.create') }}">Buat pengajuan pertama</a>@endif
    </div>
    @endif
</section>
@endsection
