# GadaiKuy

**Aman, Cepat, dan Terpercaya.** GadaiKuy menghubungkan taksiran online, pemeriksaan fisik, pencairan, pembayaran, penyimpanan jaminan, dan evaluasi lelang. Aplikasi menggunakan Laravel 12, Blade, Bootstrap 5, MySQL/MariaDB, Dompdf, Simple QrCode, dan Laravel Notifications.

## Menjalankan di macOS

Gunakan PHP 8.3 atau 8.4 dan Composer 2. PHP memerlukan ekstensi PDO MySQL, GD, mbstring, DOM, XML, fileinfo, dan OpenSSL. Aktifkan PDO SQLite untuk menjalankan suite pengujian standar. Untuk empat foto per pengajuan, atur `upload_max_filesize=4M` atau lebih dan `post_max_size=20M` atau lebih. Aset antarmuka sudah tersedia di folder `public`.

Contoh instalasi menggunakan Homebrew pada komputer pengembangan:

```sh
brew install php@8.4 composer mariadb
export PATH="$(brew --prefix php@8.4)/bin:$PATH"
brew services start mariadb
php -v
composer --version
```

Buat database kosong dan akun database khusus dari konsol MariaDB dengan akses administrator. Ganti teks kata sandi di bawah dengan nilai pilihan Anda.

```sql
CREATE DATABASE gadaikuy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'gadaikuy'@'127.0.0.1' IDENTIFIED BY 'GANTI_DENGAN_SANDI_DATABASE_ANDA';
GRANT ALL PRIVILEGES ON gadaikuy.* TO 'gadaikuy'@'127.0.0.1';
```

Ekstrak arsip, buka Terminal pada direktori yang berisi `artisan`, lalu jalankan:

```sh
cp .env.example .env
composer install
php artisan key:generate
```

Masukkan kata sandi database ke `DB_PASSWORD` dalam `.env`. Konfigurasi bawaan menggunakan database `gadaikuy` di `127.0.0.1:3306`. Kemudian jalankan:

```sh
php artisan migrate --seed
php artisan gadai:admin
php artisan serve
```

Perintah `gadai:admin` meminta email, nama, dan kata sandi secara interaktif. Buka alamat yang ditampilkan oleh `artisan serve`. Portal admin/petugas berada di `/` dan portal nasabah di `/portal`. Akun petugas dapat dibuat di menu Pengguna. Nasabah dapat mendaftar melalui portal publik.

### Mencoba dengan SQLite

Untuk uji lokal satu pengguna, buat file `database/database.sqlite`, set `DB_CONNECTION=sqlite` dan hapus baris `DB_DATABASE` dalam `.env` agar Laravel memakai lokasi default. Lanjutkan dengan migrasi dan pembuatan admin di atas.

## Alur operasional

1. Nasabah mendaftar, melengkapi profil, dan mengunggah dokumen identitas. Petugas memeriksa dokumen melalui daftar nasabah.
2. Untuk taksiran online, nasabah mengirim spesifikasi dan foto barang. Petugas mengirim estimasi. Nasabah dapat membatalkan atau melanjutkan dengan data barang yang sama. Pengajuan tatap muka juga dapat dicatat langsung.
3. Setelah memeriksa barang dan identitas asli, petugas mencatat kondisi dan nilai akhir. Nasabah memilih pokok dan tenor, melihat biaya, lalu menyetujui syaratnya. Di loket, petugas dapat mencatat persetujuan tertulis yang diterima.
4. Petugas mencairkan pinjaman dan mencatat lokasi serta rak. Satu pengajuan menghasilkan satu kontrak. Surat Bukti Gadai PDF tersedia di detail transaksi. QR memuat token verifikasi dan membuka rincian bagi petugas berwenang.
5. Pelunasan atau perpanjangan dimulai dengan pengajuan pembayaran. Petugas mencocokkan jumlah yang diterima dan mencatat referensi pembayaran. Setelah pelunasan dikonfirmasi, petugas mencatat serah terima barang.
6. Mulai hari keterlambatan ke-8, transaksi masuk evaluasi lelang. Petugas mengajukan berkas, admin lain meninjau dan memberi keputusan. Hasil penjualan, nilai kewajiban, surplus milik nasabah, kekurangan, dan riwayat tahap tersimpan bersama transaksi.

### Contoh perhitungan

Dengan taksiran Rp5.000.000 dan batas pinjaman 80%, pokok maksimal adalah Rp4.000.000. Untuk tenor 30 hari, bunga awal 2% bernilai Rp80.000. Biaya administrasi Rp25.000 dipotong satu kali saat pencairan. Nasabah menerima Rp3.975.000 dan dapat melunasi sebesar Rp4.080.000 sebelum denda.

Pelunasan lebih awal tetap menggunakan bunga tenor awal. Perpanjangan 14 hari dengan bunga 1% memerlukan pembayaran Rp40.000 dan mempertahankan pokok. Periode baru dimulai dari jatuh tempo sebelumnya atau tanggal verifikasi, mana yang lebih akhir. Sistem menghitung denda pada hari setelah jatuh tempo hingga batas yang tersimpan pada kontrak. Tarif awal denda 1% per hari dengan batas tujuh hari. Admin dapat mengatur tarif di Pengaturan. Setiap persetujuan menyimpan rincian tarif dan biaya.

## Laporan dan notifikasi

Admin dapat menyaring laporan menurut rentang tanggal dan mengekspor PDF untuk transaksi, pencairan, pelunasan, perpanjangan, pendapatan bunga, administrasi, denda, barang aktif, keterlambatan, dan lelang. Komponen pokok, bunga, biaya, denda, dan hasil lelang dicatat terpisah.

Perubahan pengajuan dan transaksi menghasilkan notifikasi dalam aplikasi. Perintah berikut memeriksa pengingat H-7, H-3, H-1, hari jatuh tempo, keterlambatan, dan evaluasi lelang:

```sh
php artisan gadai:pengingat
php artisan schedule:list
```

Jalankan `php artisan schedule:work` pada Terminal terpisah untuk mencoba penjadwalan lokal. Di server, panggil `php artisan schedule:run` setiap menit melalui cron. Jadwal pengingat harian menggunakan pukul 06.00 dalam zona waktu aplikasi, dengan bawaan Asia/Jakarta. Pengingat memiliki identitas per kejadian untuk mencegah kirim ulang.

## Pengujian

```sh
php artisan test
```

Konfigurasi PHPUnit menggunakan SQLite dalam memori. Untuk menguji MariaDB, sediakan **database pengujian kosong khusus** dan berikan variabel `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_HOST`, `DB_USERNAME`, serta `DB_PASSWORD` melalui lingkungan saat menjalankan PHPUnit. Suite membuat ulang tabel di database uji. Cakupannya meliputi pembatasan akses tiga peran, verifikasi identitas, pengajuan, kesepakatan tarif, transaksi keuangan, laporan, PDF, QR, pengingat, dan alur lintas peran.

## Pemasangan pada server

Arahkan document root web server ke `public/`. Gunakan HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` berisi origin HTTPS yang diakses pengguna, `SESSION_SECURE_COOKIE=true`, dan `SESSION_ENCRYPT=true`. Web server memerlukan akses tulis ke `storage` dan `bootstrap/cache`. Cadangkan database, folder unggahan privat, dan kunci aplikasi dengan pengendalian akses yang sesuai.

Atur SMTP melalui `MAIL_MAILER=smtp`, host, port, kredensial, skema, serta alamat pengirim domain Anda agar tautan pemulihan akun sampai ke kotak masuk. Mode `log` pada contoh lingkungan ditujukan untuk pengembangan. Verifikasi pencairan dan penerimaan uang dilakukan petugas pada aplikasi setelah dana diserahkan atau diterima melalui kanal pembayaran operasional.

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Berkas pendamping

- `docs/ERD.md` berisi diagram relasi database dalam Mermaid.
- `docs/schema-contract.md` memuat ringkasan tabel dan konvensi satuan.
- `docs/desain/` memuat tampilan desktop, mobile, dan komponen login untuk diimpor ke Figma.
- `tests/Feature/` memuat skenario pengujian yang dapat dijalankan kembali.

Versi demo di Sites menggunakan data fiktif dan menyimpan perubahan di browser pengguna melalui SQLite. Instalasi Laravel menggunakan database bersama untuk operasional banyak pengguna.
