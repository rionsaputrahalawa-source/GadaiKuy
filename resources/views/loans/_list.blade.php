<header class="page-head mb-4"><div><h1>{{ $heading }}</h1><p class="text-secondary mb-0">{{ $description }}</p></div></header>
<section class="card border-0 shadow-sm">
<div class="card-body">
<form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-lg-5 col-md-6"><label for="loan-search" class="form-label">Cari transaksi</label><input class="form-control" id="loan-search" type="search" name="q" value="{{ request('q') }}" placeholder="Nomor transaksi, barang, atau nasabah"></div>
    <div class="col-lg-3 col-md-4"><label class="form-label" for="loan-status">Status</label><select class="form-select" name="status" id="loan-status"><option value="">Semua status</option>
    @foreach($states as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
    </select></div><div class="col-auto"><button type="submit" class="btn btn-dark">Terapkan</button></div>
    @if(request()->filled('q') || request()->filled('status'))<div class="col-auto"><a class="btn btn-light" href="{{ url()->current() }}">Atur ulang</a></div>@endif
</form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr>
@foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach
</tr></thead><tbody>
@forelse($rows as $row)
@include('loans._row', ['kind'=>$kind, 'row'=>$row])
@empty<tr><td class="text-center text-secondary py-5" colspan="{{ count($columns) }}">{{ request()->filled('q') || request()->filled('status') ? 'Tidak ada hasil yang sesuai dengan filter.' : $empty }}</td></tr>@endforelse
</tbody></table></div>
@if($rows->hasPages())<nav aria-label="Halaman data" class="mt-3">{{ $rows->links() }}</nav>@endif
</div></section>
