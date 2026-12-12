@extends('auth.shell')
@section('title','Portal Nasabah')
@section('class','portal-main')
@section('content')
<section class="portal-hero">
<div class="hero-copy"><p class="eyebrow"><span></span> Portal Nasabah</p><h1>Kelola gadai Anda<br>dengan <em>tenang.</em></h1>
<p>Ajukan taksiran barang, pantau pinjaman, dan lihat rincian pembayaran dalam satu akun GadaiKuy.</p>
<div class="actions">
@auth <a class="button mint" href="{{ route('dashboard') }}">Buka dashboard</a> @else
<a class="button mint" href="{{ route('register') }}">Daftar sebagai nasabah</a><a class="button light" href="{{ route('customer.login') }}">Masuk ke akun</a>
@endauth
</div></div>
<div class="portal-art" role="img" aria-label="Ilustrasi perlindungan dokumen gadai"></div>
</section>
<section class="service-grid" aria-label="Layanan GadaiKuy">
<article><span class="mini-icon">◇</span><h2>Taksiran online</h2><p>Kirim foto dan detail barang untuk mendapatkan estimasi nilai dari petugas.</p></article>
<article><span class="mini-icon">▤</span><h2>Pengajuan gadai</h2><p>Periksa taksiran akhir, pilih tenor, dan pelajari rincian biaya sebelum menyetujui pencairan.</p></article>
<article><span class="mini-icon">◷</span><h2>Pantau pinjaman</h2><p>Lihat tanggal jatuh tempo, riwayat pembayaran, dan unduh Surat Bukti Gadai Anda.</p></article>
</section>
@endsection
