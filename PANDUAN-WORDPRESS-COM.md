# Setup Gorengan Mantap di WordPress.com (Business/Commerce)

## 1. Situs dan WooCommerce
1. Buat situs di wordpress.com, pilih paket Business atau Commerce.
2. Di Dashboard buka Plugins, aktifkan WooCommerce, lalu selesaikan wizard toko.
3. Mata uang: Indonesian Rupiah (IDR), tanpa desimal. Lokasi toko: Indonesia.

## 2. Impor produk
Products > All Products > Import > pilih `produk-woocommerce.csv`.
15 produk dalam 4 kategori akan terbentuk. Foto belum ada: unggah per produk, atau tambah kolom Images berisi URL foto di CSV sebelum impor.

## 3. Pengiriman dan pembayaran
- WooCommerce > Settings > Shipping: buat zona "Area antar", tarif flat Rp8.000.
- Tambah metode "Free shipping" dengan syarat minimum order Rp50.000.
- Payments: aktifkan Transfer Bank (BACS) dan COD. Isi rekening di pengaturan BACS.

## 4. Tema dan tampilan
- Appearance > Editor (Site Editor). Pilih tema berbasis blok yang mendukung WooCommerce, mis. Twenty Twenty-Five.
- Warna: oranye #FF7A1A, merah #E63B2E, emas #FFC533, krem #FFF8EC, teks #2B1A10.
- Font: Baloo 2 untuk judul, Nunito untuk isi (tersedia di Site Editor > Styles > Typography).

## 5. Halaman
- Beranda: judul "Gorengan hangat, renyah, bikin nagih", tombol "Lihat Menu" ke halaman Shop, blok Products by Category, bagian cara pesan (4 langkah: pilih menu, isi alamat, bayar, tunggu diantar).
- Menu: halaman Shop bawaan WooCommerce.
- Kontak: nomor WhatsApp, jam buka 07.00 - 21.00, area antar radius 5 km.

## 6. Pesan via WhatsApp (opsional)
Tambahkan blok Button di Beranda dengan tautan `https://wa.me/62XXXXXXXXXX` (nomor tanpa + dan 0 di depan).

## Yang perlu Anda isi
Nama toko resmi, nomor WhatsApp, rekening bank, foto produk, dan testimoni asli (jangan pakai contoh).
