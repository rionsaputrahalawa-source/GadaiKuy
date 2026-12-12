@extends('layouts.app')
@section('title','Notifikasi')
@section('content')
<div class="ws-title-row"><div><h1>Notifikasi</h1><p>Pembaruan pengajuan, pemberitahuan pembayaran, dan pengingat jatuh tempo.</p></div>
@if(auth()->user()->unreadNotifications()->exists())<form action="{{ route('notices.read-all') }}" method="post">@csrf<button class="btn btn-outline-primary" type="submit"><svg class="ws-icon"><use href="#i-check"/></svg>Baca semua</button></form>@endif</div>
<section class="ws-panel" aria-label="Daftar notifikasi">
@if($notices->isEmpty())
    @include('workspace.empty',['icon'=>'bell','heading'=>'Belum ada notifikasi','explanation'=>'Pembaruan untuk akun Anda akan tampil di sini.'])
@else
<div class="ws-panel-body pt-1">
@foreach($notices as $notice)
    <article class="ws-notice {{ !$notice->read_at ? 'is-new' : '' }}"><span class="ws-panel-icon"><svg><use href="#i-bell"/></svg></span>
        <div><h2>{{ $notice->data['title'] ?? 'Pemberitahuan' }}</h2><p>{{ $notice->data['message'] ?? '' }}</p><small>{{ $notice->created_at->locale('id')->translatedFormat('j F Y, H.i') }} · {{ $notice->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</small></div>
        @if(!$notice->read_at || isset($notice->data['url']))<form action="{{ route('notices.read',$notice->id) }}" method="post">@csrf<button type="submit" class="btn btn-outline-secondary btn-sm">{{ !empty($notice->data['url']) ? 'Lihat detail' : 'Tandai dibaca' }}</button></form>@endif
    </article>
@endforeach
{{ $notices->links() }}
</div>
@endif
</section>
@endsection
