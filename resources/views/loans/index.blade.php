@extends('layouts.app')
@section('title','Transaksi gadai')
@section('content')
@include('loans._list', ['kind'=>'loan','heading'=>'Transaksi gadai','description'=>'Lihat rincian pinjaman, jatuh tempo, dan Surat Bukti Gadai.',
'columns'=>['Nomor transaksi','Barang jaminan','Pokok pinjaman','Jatuh tempo','Status'],'states'=>['active'=>'Aktif','settled'=>'Lunas','auction_review'=>'Menunggu evaluasi lelang','auction'=>'Lelang','sold'=>'Terjual'],'empty'=>'Belum ada transaksi gadai. Transaksi akan muncul setelah pencairan.'])
@endsection
