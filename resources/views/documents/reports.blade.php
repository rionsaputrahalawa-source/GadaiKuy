@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div><h1>Laporan</h1><p class="text-secondary mb-0">Telusuri transaksi dan penerimaan sesuai periode yang Anda pilih.</p></div>
    <a class="btn btn-primary" href="{{ route('reports.pdf', compact('type', 'from', 'to')) }}">Unduh PDF</a>
</div>
<section class="card p-4 mb-4">
    <form class="row g-3 align-items-end" method="get" action="{{ route('reports.index') }}">
        <div class="col-md-4"><label class="form-label" for="report-type">Jenis laporan</label>
            <select class="form-select" name="type" id="report-type">@foreach($kinds as $key => $label)<option value="{{ $key }}" @selected($key === $type)>{{ $label }}</option>@endforeach</select>
        </div>
        <div class="col-md-3"><label class="form-label" for="date-from">Tanggal awal</label><input required class="form-control" type="date" id="date-from" name="from" value="{{ $from }}"></div>
        <div class="col-md-3"><label class="form-label" for="date-to">Tanggal akhir</label><input required class="form-control" type="date" id="date-to" name="to" value="{{ $to }}"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Tampilkan</button></div>
    </form>
</section>
<section class="card">
    <header class="p-4"><h2 class="h5 mb-1">{{ $title }}</h2><p class="mb-0 text-secondary">{{ $periodLabel }} · {{ $records->total() }} catatan</p></header>
    <div class="table-responsive"><table class="table mb-0 align-middle"><thead><tr>
        @foreach($columns as $field)<th scope="col" class="{{ in_array($field, $monetary) ? 'text-end' : '' }}">{{ $headings[$field] }}</th>@endforeach
    </tr></thead><tbody>
    @forelse($rows as $row)
        <tr>@foreach($columns as $field)<td class="{{ in_array($field, $monetary) ? 'text-end text-nowrap' : '' }}">{{ $row[$field] }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($columns) }}" class="text-center py-5 text-secondary">Belum ada catatan untuk periode ini.</td></tr>
    @endforelse
    </tbody></table></div>
    @if($records->hasPages())<div class="p-3">{{ $records->links('pagination::bootstrap-5') }}</div>@endif
</section>
@endsection
