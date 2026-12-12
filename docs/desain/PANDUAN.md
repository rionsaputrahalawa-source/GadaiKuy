# Desain login GadaiKuy

## Layar dan komponen

| Berkas | Ukuran | Isi |
| --- | --- | --- |
| `login-desktop.svg` | 1440 × 900 px | Portal internal, panel merek, formulir, bantuan dan status sistem |
| `login-mobile.svg` | 390 × 844 px | Login satu kolom dengan merek dan navigasi di bagian atas |
| `komponen-login.svg` | 1280 × 780 px | Enam keadaan kolom, dua keadaan tombol dan tujuan setelah autentikasi |

Instal font **Plus Jakarta Sans** dari folder `font` agar metrik teks sesuai rancangan. Ilustrasi perisai sudah tertanam dalam berkas desktop. Logo dan ikon menggunakan bentuk vektor. Setiap SVG berdiri sendiri.

## Membuka di Figma

Seret SVG ke kanvas Figma Design untuk meninjau layar. Untuk mengembangkan prototipe dengan teks yang bisa disunting dan varian komponen native, gunakan pengimpor lokal di folder `plugin`. Petunjuk pemasangan ada di folder tersebut.

## Interaksi prototipe

- Gunakan varian fokus ketika pengguna memilih kolom identitas. Tampilkan varian kosong ketika identitas wajib diisi dan varian format email ketika input mengandung alamat email yang belum lengkap.
- Gunakan varian kredensial keliru untuk percobaan masuk yang gagal. Tampilkan pesan generik untuk melindungi informasi akun.
- Hubungkan ikon mata dengan keadaan sandi terlihat. Tampilkan indikator Caps Lock ketika tombol tersebut aktif.
- Gunakan keadaan **Sedang masuk** selama autentikasi. Setelah berhasil, arahkan ke dasbor akun. Cuplikan **Ringkasan operasional** mewakili tujuan admin dan petugas.
- Tautan pemulihan menuju `/lupa-kata-sandi`, bantuan menuju `/bantuan`, dan tautan website menuju `/portal`. Implementasi Laravel memuat alur navigasi lengkap.

Tata letak web menyesuaikan diri melalui CSS. Panel merek memakai 45% lebar desktop. Mulai lebar 767 px ke bawah, formulir tampil sebagai satu kolom. Referensi implementasi tersedia di `resources/views/login.blade.php`, `public/css/login.css` dan `public/js/login.js`.
