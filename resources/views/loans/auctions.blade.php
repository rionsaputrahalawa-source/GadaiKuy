@extends('layouts.app')
@section('title','Evaluasi lelang')
@section('content')
@include('loans._list',['kind'=>'auction','heading'=>'Evaluasi lelang','description'=>'Tinjau barang yang melewati tujuh hari keterlambatan dan riwayat proses lelang.',
'columns'=>['Nomor transaksi','Barang jaminan','Jatuh tempo','Hasil penjualan','Tahap'],'states'=>['auction_review'=>'Menunggu evaluasi','submitted'=>'Diajukan petugas','pending'=>'Menunggu persetujuan admin','approved'=>'Disetujui','rejected'=>'Ditolak','in_progress'=>'Dalam proses','sold'=>'Terjual','completed'=>'Selesai'],'empty'=>'Belum ada transaksi yang perlu dievaluasi atau sedang dilelang.'])
@endsection
