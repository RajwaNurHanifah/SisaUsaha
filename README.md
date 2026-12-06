
# SisaUsaha

### Sisa Jadi Bermakna

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?logo=javascript&logoColor=black)
![Status](https://img.shields.io/badge/Status-Prototype-success)

## Tentang SisaUsaha

SisaUsaha merupakan marketplace berbasis website yang 
mempertemukan pelaku UMKM penghasil bahan sisa produksi 
dengan pembeli yang membutuhkan bahan tersebut.

Aplikasi ini dibuat untuk membantu pelaku usaha 
memasarkan bahan sisa yang masih layak digunakan, 
seperti kain perca, serbuk kayu, kardus, ampas kopi, 
dan berbagai bahan lainnya.

Melalui SisaUsaha, bahan yang sebelumnya kurang 
dimanfaatkan dapat memiliki nilai jual dan menjadi 
peluang usaha baru.

## Tujuan Aplikasi

- Mempermudah pemasaran bahan sisa produksi UMKM.
- Membantu pembeli mendapatkan bahan baku alternatif.
- Mempermudah transaksi antara penjual dan pembeli.
- Mendukung pemanfaatan kembali bahan sisa produksi.

## Fitur Aplikasi

### Pembeli

- Dashboard pembeli
- Pencarian dan filter bahan
- Smart Material Matching
- Detail bahan dan peta lokasi
- Keranjang belanja
- Checkout dan pembayaran
- Favorit bahan
- Pesanan dan riwayat transaksi
- Chat dengan penjual
- Rating dan ulasan
- Profil usaha

### Penjual

- Dashboard penjual
- Tambah dan edit bahan
- Pengelolaan harga dan stok
- Upload foto bahan
- Penentuan lokasi bahan
- Pengelolaan pesanan
- Riwayat transaksi
- Chat dengan pembeli
- Profil usaha

### Administrator

- Dashboard administrator
- Pengelolaan pengguna
- Moderasi bahan
- Verifikasi pembayaran
- Pengelolaan laporan

## Fitur Unggulan: Smart Material Matching

Smart Material Matching merupakan fitur rekomendasi 
bahan berdasarkan kebutuhan usaha pembeli.

Rekomendasi diberikan dengan mempertimbangkan:

- Jenis usaha
- Produk yang ingin dibuat
- Anggaran pembelian
- Jumlah kebutuhan bahan
- Ketersediaan stok
- Preferensi lokasi

Sistem menggunakan metode rule-based matching dan 
weighted scoring untuk menentukan urutan rekomendasi 
bahan yang sesuai.

## Teknologi yang Digunakan

| Teknologi | Keterangan |
|---|---|
| HTML | Struktur halaman website |
| CSS | Desain antarmuka |
| JavaScript | Interaksi pengguna |
| PHP Native | Backend aplikasi |
| MySQL | Penyimpanan database |
| Leaflet | Peta lokasi bahan |
| OpenStreetMap | Layanan peta |
| XAMPP | Local web server |
| Figma | Perancangan UI/UX |
| Visual Studio Code | Code editor |
| GitHub | Penyimpanan source code |

## Struktur Folder

    SisaUsaha/
    ├── actions/
    ├── admin/
    ├── api/
    ├── assets/
    │   ├── css/
    │   └── js/
    ├── auth/
    ├── includes/
    ├── pembeli/
    ├── penjual/
    ├── shared/
    ├── uploads/
    ├── .htaccess
    ├── config.php
    ├── index.php
    ├── sisausaha.sql
    └── README.md

## Cara Instalasi

1. Download atau clone repository ini.

       git clone https://github.com/RajwaNurHanifah/SisaUsaha.git

2. Letakkan folder SisaUsaha di dalam folder:

       C:\xampp\htdocs\SisaUsaha

3. Buka XAMPP Control Panel.

4. Aktifkan Apache dan MySQL.

5. Buka phpMyAdmin melalui:

       http://localhost/phpmyadmin/

6. Buat database baru dengan nama sisausaha.

7. Import file sisausaha.sql ke database tersebut.

8. Sesuaikan konfigurasi database pada config.php 
   dengan pengaturan MySQL yang digunakan.

9. Buka aplikasi melalui browser:

       http://localhost/SisaUsaha/

## Akun Demo

| Role | Email | Password Demo |
|---|---|---|
| Pembeli | pembeli@sisausaha.test | Demo123! |
| Penjual | penjual@sisausaha.test | Demo123! |
| Admin | admin@sisausaha.test | Demo123! |

Akun tersebut hanya digunakan untuk pengujian 
dan demonstrasi pada lingkungan lokal.

## Metode Pembayaran

SisaUsaha menyediakan tiga metode pembayaran:

- QRIS
- Transfer Bank
- Cash on Delivery (COD)

Pembayaran QRIS dan Transfer Bank masih menggunakan 
mode simulasi dan belum terintegrasi dengan payment 
gateway untuk transaksi uang sungguhan.

## Akses Melalui Smartphone

Website dapat diakses melalui smartphone apabila 
laptop dan smartphone terhubung pada jaringan yang sama.

Gunakan alamat IPv4 laptop dengan format:

    http://IP-LAPTOP/SisaUsaha/

Pastikan Apache dan MySQL tetap aktif.

## Anggota Kelompok 2

| Nama | NIM |
|---|---|
| Apriliana Wandhara | 240401147 |
| Balqis Sayhdilla Putri | 240401129 |
| Rajwa Nur Hanifah | 240401202 |

### Dosen Pengampu

Doni Winarso, S.Kom., M.Kom.

### Universitas

Program Studi Teknik Informatika  
Fakultas Ilmu Komputer  
Universitas Muhammadiyah Riau  
2026

---

SisaUsaha dikembangkan sebagai proyek akademik 
untuk menerapkan konsep analisis bisnis dan 
pengembangan aplikasi berbasis website.

**SisaUsaha — Sisa Jadi Bermakna.**
