@extends('layouts.app')
@section('title','Pembayaran')
@section('content')
@include('loans._list',['kind'=>'payment','heading'=>'Pembayaran','description'=>'Pantau permintaan pelunasan, perpanjangan, dan hasil verifikasi pembayaran.',
'columns'=>['Nomor transaksi','Barang jaminan','Jenis pembayaran','Nominal','Diajukan','Status'],'states'=>['pending'=>'Menunggu verifikasi','confirmed'=>'Dikonfirmasi','rejected'=>'Ditolak'],'empty'=>'Belum ada riwayat pembayaran. Pilih transaksi aktif untuk mengajukan pembayaran.'])
<a class="btn btn-outline-secondary mt-3" href="{{ route('loans.index') }}">Pilih transaksi</a>
@endsection
