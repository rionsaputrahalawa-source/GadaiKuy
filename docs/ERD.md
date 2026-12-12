# Relasi data GadaiKuy

```mermaid
erDiagram
    USERS ||--o{ APPLICATIONS : mengajukan
    USERS o|--o{ APPLICATIONS : memeriksa
    CATEGORIES ||--o{ APPLICATIONS : mengelompokkan
    APPLICATIONS ||--o| LOANS : dicairkan
    USERS ||--o{ LOANS : meminjam
    USERS ||--o{ LOANS : mencairkan
    LOANS ||--o{ PAYMENTS : dibayar
    USERS ||--o{ PAYMENTS : mengajukan
    USERS o|--o{ PAYMENTS : memverifikasi
    LOANS ||--|| INVENTORY_ITEMS : dijamin
    USERS o|--o{ INVENTORY_ITEMS : menyerahkan
    LOANS ||--o| AUCTIONS : dievaluasi
    AUCTIONS ||--o{ AUCTION_EVENTS : berproses
    USERS ||--o{ AUCTION_EVENTS : mencatat
    USERS ||--o{ NOTIFICATIONS : menerima
    USERS o|--o{ AUDIT_LOGS : bertindak
    USERS o|--o{ SUPPORT_REQUESTS : menyelesaikan
```

| Entitas | Kunci dan penggunaan |
| --- | --- |
| `users` | Email dan ID pegawai unik. Nasabah menyimpan data profil serta referensi berkas identitas privat. Status verifikasi identitas terpisah dari verifikasi email. |
| `categories`, `settings`, `tariffs` | Kategori barang, kebijakan batas pinjaman, biaya, dan denda. Satu baris tarif per tenor. Persentase memakai basis point. |
| `applications` | Satu entri barang dan foto untuk seluruh perjalanan pengajuan, termasuk jika taksiran online dilanjutkan ke pemeriksaan fisik. Referensi unik, hasil pemeriksaan dan penawaran tersimpan pada pengajuan. |
| `loans` | Satu transaksi per pengajuan. Menyimpan pokok, taksiran, tenor awal, bunga, biaya, kebijakan denda, jatuh tempo awal dan terkini. Nomor transaksi dan token QR unik. |
| `payments` | Permintaan dan konfirmasi pembayaran. Jenis membedakan pelunasan, perpanjangan dan penerimaan hasil lelang. Perpanjangan menyimpan tarif dan tanggal jatuh tempo sebelum serta sesudah verifikasi. |
| `inventory_items` | Satu catatan penyimpanan per transaksi, termasuk lokasi, rak, status serta konfirmasi serah terima. |
| `auctions`, `auction_events` | Satu berkas lelang per transaksi. Riwayat merekam pengajuan, persetujuan, penjualan, dan penyelesaian. Hasil lelang, alokasi kewajiban, kelebihan dan kekurangan tersimpan terpisah. |
| `notifications` | Notifikasi Laravel menggunakan relasi polimorfik. Kunci per kejadian dan penerima mencegah pengiriman ganda. |
| `audit_logs` | Aktor, entitas, waktu, dan rincian peristiwa. Perubahan oleh scheduler mempunyai aktor sistem. |
| `support_requests` | Permintaan bantuan akses akun dan status penanganan. |
| `sessions`, `password_reset_tokens`, `cache`, `cache_locks` | Sesi, pemulihan akun, pembatasan percobaan login dan koordinasi scheduler. |

Nominal rupiah disimpan sebagai bilangan bulat. Tarif transaksi mengikuti snapshot saat nasabah menyetujui penawaran. Perubahan tarif oleh admin berlaku bagi penawaran baru. Kunci asing pada riwayat finansial membatasi penghapusan. Pencairan, konfirmasi pembayaran, dan penjualan lelang memerlukan transaksi basis data.
