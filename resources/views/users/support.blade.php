@extends('layouts.app')
@section('title','Bantuan akses')
@section('content')
<a href="{{ route('users.index') }}">Daftar pengguna</a><header class="my-4"><h1>Bantuan akses</h1><p class="text-secondary">Tindak lanjuti permintaan pengguna melalui alamat email yang dicantumkan.</p></header>
<section class="card p-4">
@forelse($requests as $ticket)
<article class="@if(!$loop->first) border-top pt-4 mt-4 @endif"><div class="d-flex justify-content-between flex-wrap gap-2"><h2 class="h5">{{ $ticket->name }}</h2><span class="small text-secondary">{{ \Illuminate\Support\Carbon::parse($ticket->created_at)->locale('id')->translatedFormat('d M Y, H.i') }}</span></div>
<a href="mailto:{{ $ticket->email }}">{{ $ticket->email }}</a><p class="my-3" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $ticket->message }}</p>
@if($ticket->resolved_at)<span class="badge text-bg-success">Selesai</span>@else<form method="post" action="{{ route('users.support.resolve',$ticket->id) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Tandai selesai</button></form>@endif</article>
@empty<p class="text-secondary mb-0">Belum ada permintaan bantuan masuk.</p>@endforelse
{{ $requests->links('pagination::bootstrap-5') }}</section>
@endsection
