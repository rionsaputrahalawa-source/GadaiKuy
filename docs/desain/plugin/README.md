# Memuat desain GadaiKuy di Figma

1. Buka Figma Desktop dan buat berkas **Design**.
2. Pilih **Plugins → Development → Import plugin from manifest…**, lalu buka `manifest.json` dari folder ini.
3. Jalankan **GadaiKuy · Impor desain login** melalui menu **Plugins → Development**.
4. Pilih `login-desktop.svg`, `login-mobile.svg`, dan `komponen-login.svg` dari folder induk. Tekan **Impor ke kanvas**.
5. Pada kanvas, klik teks untuk mengubah isi. Pada **Assets**, cari **GadaiKuy / Kolom** atau **GadaiKuy / Tombol**, tarik sebuah instance, lalu pilih properti **Keadaan**.

Pasang font **Plus Jakarta Sans** agar ukuran teks sedekat mungkin dengan aplikasi. Plugin memakai Inter atau Roboto jika keluarga tersebut tidak tersedia. Posisi masing-masing teks mengikuti koordinat gambar sumber. Kontrol di pustaka memakai Auto Layout dan dapat digunakan kembali. Semua berkas dibaca di perangkat Anda.

Sintaks JavaScript dan perilaku pembentukan layer telah diperiksa di lingkungan pengembangan. Pengujian langsung di editor Figma Desktop belum dilakukan.
