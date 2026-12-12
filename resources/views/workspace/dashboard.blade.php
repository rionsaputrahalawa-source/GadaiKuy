@extends('layouts.app')
@section('title', 'Dasbor')
@section('content')
@php
    $user = auth()->user();
    $statuses = ['submitted'=>'Menunggu taksiran','estimated'=>'Taksiran tersedia','inspection'=>'Pemeriksaan fisik','offered'=>'Penawaran tersedia','agreed'=>'Siap dicairkan','disbursed'=>'Dicairkan','rejected'=>'Ditolak','cancelled'=>'Dibatalkan'];
    $money = static fn($amount) => 'Rp'.number_format((int)$amount,0,',','.');
@endphp
<div class="ws-title-row">
    <div><h1>{{ $user->role === 'nasabah' ? 'Ringkasan pinjaman' : 'Ringkasan operasional' }}</h1><p>{{ $user->role === 'nasabah' ? 'Pantau pengajuan, jaminan, dan kewajiban Anda.' : 'Aktivitas gadai dan transaksi hingga '.$today->locale('id')->translatedFormat('j F Y').'.' }}</p></div>
    <a class="btn btn-primary" href="{{ route('applications.create', ['type'=>$user->role === 'nasabah' ? 'online' : 'direct']) }}"><svg class="ws-inline-icon"><use href="#i-plus"/></svg>Buat pengajuan</a>
</div>
<section aria-label="Statistik utama" class="ws-stats">
    @foreach($stats as $stat)
    <article class="ws-stat"><div class="ws-stat-top"><span>{{ $stat['label'] }}</span><span class="ws-stat-icon"><svg><use href="#i-{{ $stat['icon'] }}"/></svg></span></div><strong>{{ $stat['value'] }}</strong><small>{{ $stat['detail'] }}</small></article>
    @endforeach
</section>
@if(isset($months))
<div class="ws-panels">
    <section class="ws-panel">
        <div class="ws-panel-head"><div><h2>Aktivitas transaksi</h2><p>Enam bulan terakhir</p></div><a href="{{ route('reports.index') }}">Lihat laporan</a></div>
        <div class="ws-panel-body">
            <div class="ws-segments" aria-label="Tampilan grafik"><button type="button" aria-pressed="true" data-chart="count">Jumlah transaksi</button><button type="button" aria-pressed="false" data-chart="amount">Pencairan bersih</button></div>
            @foreach(['count'=>'Jumlah transaksi','amount'=>'Pencairan bersih'] as $key=>$label)
            @php($maximum = max(1, max(array_column($months, $key))))
            <div class="ws-chart" data-chart-panel="{{ $key }}" @if($key !== 'count') hidden @endif role="img" aria-label="{{ $label }}. {{ collect($months)->map(fn($m) => $m['name'].' '.($key==='amount'?$money($m[$key]):$m[$key]))->implode(', ') }}">
                <div class="ws-chart-bars" aria-hidden="true">@foreach($months as $month)<div class="ws-chart-col" title="{{ $month['name'] }} · {{ $key === 'amount' ? $money($month[$key]) : $month[$key] }}"><i style="height:{{ round(100*$month[$key]/$maximum,2) }}%"></i></div>@endforeach</div>
                <div class="ws-chart-axis">@foreach($months as $month)<span>{{ $month['name'] }}</span>@endforeach</div>
                <p class="ws-chart-total">Total periode ini <strong>{{ $key==='amount' ? $money(array_sum(array_column($months,$key))) : array_sum(array_column($months,$key)).' transaksi' }}</strong></p>
            </div>
            @endforeach
        </div>
    </section>
    <section class="ws-panel"><div class="ws-panel-head"><h2>Ikhtisar operasional</h2></div><div class="ws-panel-body"><ul class="ws-link-list">@foreach($summary as [$label,$number,$destination])<li><a href="{{ route($destination) }}">{{ $label }}<b>{{ $number }}</b></a></li>@endforeach</ul></div></section>
</div>
@endif
<div class="ws-panels">
    <section class="ws-panel"><div class="ws-panel-head"><div><h2>Pengajuan terbaru</h2><p>{{ $user->role === 'nasabah' ? 'Taksiran dan pengajuan Anda' : 'Taksiran online dan gadai langsung' }}</p></div><a href="{{ route('applications.index') }}">Lihat semua</a></div>
        @if($applications->isEmpty())@include('workspace.empty',['icon'=>'application','heading'=>'Belum ada pengajuan','explanation'=>'Pengajuan baru akan muncul di sini.'])
        @else
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Barang</th><th>{{ $user->role==='nasabah' ? 'Nomor' : 'Nasabah' }}</th><th>Status</th></tr></thead><tbody>
            @foreach($applications as $item)<tr><td><a class="fw-semibold" href="{{ route('applications.show',$item->id) }}">{{ $item->item_name }}</a></td><td>{{ $user->role === 'nasabah' ? $item->reference : $item->customer_name }}</td><td><span class="ws-tag {{ in_array($item->status,['inspection','submitted','offered']) ? 'warn' : (in_array($item->status,['rejected','cancelled']) ? 'neutral' : '') }}">{{ $statuses[$item->status] ?? $item->status }}</span></td></tr>@endforeach
        </tbody></table></div>@endif
    </section>
    <section class="ws-panel"><div class="ws-panel-head"><div><h2>Jadwal jatuh tempo</h2><p>Kontrak aktif berdasarkan tanggal</p></div><a href="{{ route('loans.index') }}">Transaksi</a></div>
        @if($upcoming->isEmpty())@include('workspace.empty',['icon'=>'calendar','heading'=>'Belum ada kontrak aktif','explanation'=>'Jadwal tersedia setelah pencairan.'])
        @else<div class="ws-panel-body">
            @foreach($upcoming as $loan)
            <a class="ws-item" href="{{ route('loans.show',$loan->id) }}"><span class="ws-panel-icon"><svg><use href="#i-box"/></svg></span><div><strong>{{ $loan->item_name }}</strong><small>{{ $loan->number }}</small></div><div class="ws-trailing"><strong>{{ \Carbon\Carbon::parse($loan->due_on)->locale('id')->translatedFormat('d M Y') }}</strong><small>{{ $loan->due_on < $today->toDateString() ? 'Terlambat' : 'Jatuh tempo' }}</small></div></a>
            @endforeach
        </div>@endif
    </section>
</div>
@if($user->role==='petugas')
<section class="ws-panel"><div class="ws-panel-head"><h2>Tindak lanjut petugas</h2></div><div class="ws-panel-body"><ul class="ws-link-list">@foreach($summary as [$label,$number,$destination])<li><a href="{{ route($destination) }}">{{ $label }}<b>{{ $number }}</b></a></li>@endforeach</ul></div></section>
@endif
@if($user->role==='nasabah')
<div class="ws-panels">
<section class="ws-panel"><div class="ws-panel-head"><h2>Riwayat perpanjangan</h2></div>
@if($extensions->isEmpty())@include('workspace.empty',['icon'=>'history','heading'=>'Belum ada perpanjangan'])@else<div class="ws-panel-body">@foreach($extensions as $extension)<a class="ws-item" href="{{ route('loans.show',$extension->loan_id) }}"><span class="ws-panel-icon"><svg><use href="#i-calendar"/></svg></span><div><strong>{{ $extension->number }}</strong><small>{{ $extension->tenor_days }} hari · {{ $money($extension->total) }}</small></div><div class="ws-trailing"><small>{{ \Carbon\Carbon::parse($extension->confirmed_at)->locale('id')->translatedFormat('j M Y') }}</small></div></a>@endforeach</div>@endif</section>
<section class="ws-panel"><div class="ws-panel-head"><h2>Notifikasi</h2><a href="{{ route('notices.index') }}">Lihat semua</a></div>
@if($customerNotices->isEmpty())@include('workspace.empty',['icon'=>'bell','heading'=>'Belum ada notifikasi'])@else<div class="ws-panel-body">@foreach($customerNotices as $notice)<div class="ws-item"><span class="ws-panel-icon"><svg><use href="#i-bell"/></svg></span><div><strong>{{ $notice->data['title'] }}</strong><small>{{ $notice->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</small></div></div>@endforeach</div>@endif</section>
</div>
@endif
@endsection
