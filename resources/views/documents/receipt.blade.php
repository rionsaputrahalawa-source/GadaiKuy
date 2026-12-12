@php
    $rupiah = fn($n) => 'Rp'.number_format((int) $n, 0, ',', '.');
    $date = fn($d) => \Carbon\CarbonImmutable::parse($d)->locale('id')->translatedFormat('d F Y');
@endphp
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>SBG {{ $loan->number }}</title>
<style>
@page { margin: 38px 42px; } body { font: 11px/1.5 'DejaVu Sans', sans-serif; color: #1c3039; }
.top { border-bottom: 2px solid #237b76; padding-bottom: 13px; }
.brand { font-size: 21px; font-weight: bold; color: #146960; } .brand img { vertical-align:middle; margin-right:6px; }
h1 { font-size: 25px; margin: 19px 0 0; } .ref, .muted { color: #5f737e; }
h2 { font-size: 13px; color: #1f585a; margin: 20px 0 6px; }
table { width:100%; border-collapse:collapse; } td { border-bottom: 1px solid #dce4e7; padding: 6px 5px; }
td:first-child { width: 50%; color: #5a6976; } .total td { font-weight:bold; color: #154f49; background:#eaf4f1; }
.qr { margin-top:18px; border: 1px solid #d7e4e5; padding: 8px; } .qr td { border:0; } .qr td:first-child { width: 88px; }
p { margin: 4px 0; } .small { font-size: 9px; }
</style></head><body>
<div class="top"><span class="brand">@if(file_exists(public_path('assets/mark.svg')))<img src="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(public_path('assets/mark.svg'))) }}" width="28" height="28" alt="">@endif GadaiKuy</span></div>
<h1>Surat Bukti Gadai</h1><div class="ref">{{ $loan->number }}</div>
<h2>Identitas dan barang jaminan</h2>
<table>
<tr><td>Nama nasabah</td><td>{{ $loan->name }}</td></tr>
<tr><td>Email</td><td>{{ $loan->email }}</td></tr>
<tr><td>Barang</td><td>{{ $loan->item_name }} · {{ $loan->category_name }}</td></tr>
<tr><td>Merek dan tipe</td><td>{{ trim($loan->brand.' '.$loan->model) ?: '—' }}</td></tr>
<tr><td>Kondisi</td><td>{{ $loan->condition }}</td></tr>
</table>
<h2>Ketentuan saat pencairan</h2>
<table>
<tr><td>Tanggal transaksi</td><td>{{ $date($loan->originated_on) }}</td></tr>
<tr><td>Jatuh tempo awal</td><td>{{ $date($loan->original_due_on) }}</td></tr>
<tr><td>Nilai taksiran akhir</td><td>{{ $rupiah($loan->appraisal) }}</td></tr>
<tr><td>Pokok pinjaman</td><td>{{ $rupiah($loan->principal) }}</td></tr>
<tr><td>Tenor dan bunga</td><td>{{ $loan->tenor_days }} hari · {{ rtrim(rtrim(number_format($loan->interest_rate_bp / 100, 2, ',', '.'), '0'), ',') }}% ({{ $rupiah($loan->interest_amount) }})</td></tr>
<tr><td>Administrasi (satu kali)</td><td>{{ $rupiah($loan->admin_fee) }}</td></tr>
<tr><td>Uang pencairan bersih</td><td>{{ $rupiah($loan->net_disbursed) }}</td></tr>
<tr class="total"><td>Estimasi pelunasan saat pencairan</td><td>{{ $rupiah($loan->principal + $loan->interest_amount) }}</td></tr>
</table>
<table class="qr"><tr><td><img src="data:image/svg+xml;base64,{{ $code }}" width="83" height="83" alt="QR verifikasi"></td><td><strong>Verifikasi transaksi</strong><p class="muted">Pindai melalui akun petugas untuk memeriksa transaksi dan riwayat pembayaran.</p><p class="muted small">Pembayaran dicatat setelah petugas memverifikasi penerimaan dana.</p></td></tr></table>
<p class="muted small">Denda keterlambatan dihitung sesuai ketentuan transaksi. Bunga tenor awal berlaku penuh untuk pelunasan dipercepat.</p>
</body></html>
