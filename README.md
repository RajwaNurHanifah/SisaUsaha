# SisaUsaha — Finalisasi lokal

## Instalasi di XAMPP yang sudah berjalan
1. Backup folder C:\xampp\htdocs\SisaUsaha dan export database lewat phpMyAdmin.
2. Hentikan Apache sementara, rename folder lama menjadi SisaUsaha-backup (lebih baik pindahkan keluar htdocs). Salin folder SisaUsaha dari paket final ke htdocs dengan nama SisaUsaha.
3. Pertahankan database sisausaha yang sudah ada. Tidak perlu import SQL ulang. Jika konfigurasi MySQL lokal berbeda, sesuaikan config.php.
4. Jalankan Apache dan MySQL, buka http://localhost/SisaUsaha/ lalu Ctrl+F5.

## Instalasi baru
Buat database kosong sisausaha melalui phpMyAdmin, import file sisausaha.sql dari folder Database-backup di luar htdocs. SQL merupakan export asli yang diberikan, termasuk akun, pesanan, pesan dan bukti pembayaran. Simpan secara privat; jangan upload ke server publik. Jangan import pada database yang sudah berisi tabel. Konfigurasi default XAMPP: root, password kosong.

## Akun demo
pembeli@sisausaha.test, penjual@sisausaha.test, admin@sisausaha.test; gunakan password akun yang telah dibuat sebelumnya (default demo: Demo123!).

## Perubahan
Sidebar ikon SVG lokal, layout responsif, kartu bahan, login dan dashboard lebih konsisten; satu tombol checkout dengan pilihan QRIS / Transfer Bank / COD; profil tidak lagi meminta rekening; dashboard menuju Smart Material Matching; rekomendasi fashion menyaring kategori organik/daur ulang/kemasan dan menggunakan kata kunci nama/kategori; harga dan stok harus sesuai kebutuhan. Migrasi hanya menambah kolom/tabel jika belum tersedia. Data transaksi asli tidak diubah.

## Pengujian
36 file PHP lolos php -l dan app.js lolos node --check. Belum ada pengujian end-to-end dengan MySQL/XAMPP di lingkungan pengembangan ini. Uji login ketiga role, checkout multi-bahan, upload bukti simulasi, verifikasi admin, COD, chat, lokasi, ulasan, dan penghematan. Peta memerlukan internet. QRIS dan transfer hanya simulasi (tidak menerima uang), COD berdasarkan konfirmasi penjual. Jangan gunakan untuk transaksi riil atau server publik tanpa audit dan payment gateway yang benar. Notifikasi hanya saat halaman aktif. Matching berbasis aturan, bukan AI generatif.
