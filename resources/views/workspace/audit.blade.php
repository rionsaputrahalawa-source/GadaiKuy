@extends('layouts.app')
@section('title','Log aktivitas')
@section('content')
<div class="ws-title-row"><div><h1>Log aktivitas</h1><p>Telusuri pencatatan perubahan dan tindakan pengguna dalam sistem.</p></div></div>
<section class="ws-panel">
    <div class="ws-panel-head flex-wrap"><h2 class="mb-0">Riwayat aktivitas</h2><form action="{{ route('audit.index') }}" method="get" class="d-flex gap-2"><input class="form-control" type="search" name="q" aria-label="Cari aktivitas atau pengguna" placeholder="Aktivitas atau pengguna" value="{{ $search }}" maxlength="150"><button class="btn btn-outline-secondary" type="submit">Cari</button></form></div>
    @if($logs->isEmpty())@include('workspace.empty',['icon'=>'history','heading'=>$search ? 'Aktivitas tidak ditemukan' : 'Belum ada aktivitas','explanation'=>$search ? 'Coba gunakan kata pencarian lain.' : 'Perubahan sistem akan tercatat di sini.'])
    @else
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Objek</th></tr></thead><tbody>
    @foreach($logs as $log)<tr><td>{{ \Carbon\Carbon::parse($log->created_at)->locale('id')->translatedFormat('j M Y, H.i') }}</td><td>{{ $log->actor ?? 'Sistem' }}</td><td>{{ $log->action }}</td><td>{{ $log->entity_type }}@if($log->entity_id) · #{{ $log->entity_id }}@endif</td></tr>@endforeach
    </tbody></table></div><div class="p-3">{{ $logs->links() }}</div>
    @endif
</section>
@endsection
