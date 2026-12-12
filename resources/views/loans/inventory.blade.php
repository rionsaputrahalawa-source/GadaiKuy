@extends('layouts.app')
@section('title','Inventaris barang')
@section('content')
@include('loans._list',['kind'=>'inventory','heading'=>'Inventaris barang','description'=>'Temukan lokasi penyimpanan dan periksa kesiapan serah terima barang jaminan.',
'columns'=>['Nomor transaksi','Barang jaminan','Lokasi dan rak','Tanggal masuk','Status'],'states'=>['stored'=>'Tersimpan','ready'=>'Siap diserahkan','returned'=>'Diserahkan','sold'=>'Terjual'],'empty'=>'Belum ada barang dalam inventaris.'])
@endsection
