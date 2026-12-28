# Anugerah Store (WordPress lokal)

Toko perlengkapan rohani Kristen berbasis WordPress, WooCommerce, dan Blocksy.
Semua nama, harga, nomor WhatsApp, dan rekening bank di sini hanya contoh.

## Menjalankan
Butuh Node.js 22 atau lebih baru.

    cd wordpress-local
    npm install
    ./start.sh

Situs terbuka di http://127.0.0.1:9400 dan **hanya bisa diakses dari komputer ini** (`penjaga.cjs`).
Untuk masuk otomatis sebagai admin saat mengembangkan: `LOGIN_OTOMATIS=1 ./start.sh`.
Unduh Blocksy dan Blocksy Companion ke `site/wp-content/themes` dan `site/wp-content/plugins` bila belum ada.

Uji otomatis (memakai salinan data, situs asli tidak berubah): `./tes.sh`

## Sebelum dipakai berjualan
Server ini untuk pengembangan, **bukan untuk produksi**. Pasang di hosting WordPress dengan MySQL, HTTPS, dan cadangan otomatis.
Di **Dashboard toko > Pengaturan**, ganti nomor WhatsApp dan rekening bank. Ganti juga tarif ekspedisi, berat dan ukuran produk, foto, dan tinjau halaman kebijakan.

## Struktur
- `wordpress-local/build.py`: sumber data produk, renungan harian, harga diskon. Jalankan `python3 build.py` setelah mengubahnya.
- `wordpress-local/setup.php`: tema aktif, beranda, halaman, menu, ongkir, pembayaran.
- `wordpress-local/blueprint.json`: dihasilkan oleh build.py.
- `wordpress-local/site/wp-content/themes/anugerah-blocksy`: tema anak Blocksy.
- `wordpress-local/site/wp-content/mu-plugins`: ilustrasi produk, renungan harian, teks Indonesia, ongkir.
- `produk-woocommerce.csv`: daftar produk untuk impor WooCommerce.


## Akun dan peran
Tiga akun disiapkan otomatis oleh `setup.php` dengan kata sandi **acak** yang disimpan di
`wordpress-local/site/wp-content/AKUN-LOKAL-<acak>.php` (diabaikan git; jangan di-commit atau diunggah).

| Akun | Peran | Kegunaan |
|---|---|---|
| `pelanggan` | Customer | Berbelanja dan melihat pesanan sendiri |
| `pengelola` | Pengelola Toko | Menambah, mengubah (termasuk stok), dan menghapus produk lewat `/pengelola/`, tanpa akses wp-admin (dialihkan otomatis) |
| `sysadmin` | Administrator | wp-admin penuh untuk pengaturan dan pemasangan |

Akun `admin` (kata sandi bawaan Playground) hanya untuk masuk otomatis di mesin lokal. Hapus sebelum situs dipasang sungguhan.

## Ongkir ekspedisi
Pelanggan memilih JNE, J&T, Lion Parcel, atau TIKI di keranjang dan checkout. Ongkir = tarif per kg (menurut provinsi tujuan,
dihitung dari Jakarta) x berat tagih. Berat tagih adalah yang lebih besar antara berat asli dan berat volume (P x L x T / 6000),
dibulatkan ke atas dengan toleransi 0,3 kg. Berat dan ukuran diisi di `/pengelola/`.

**Semua tarif, batas berat, batas ukuran, serta berat produk bawaan adalah contoh**, bukan tarif resmi ekspedisi.
Ubah tarif di wp-admin: WooCommerce > Pengaturan > Pengiriman > Seluruh Indonesia > Ekspedisi.
Belanja di atas Rp300.000 mendapat potongan ongkir (bawaan paling banyak Rp30.000, diubah di Pengaturan).

## Login dan email
- Setelah masuk atau mendaftar, pengguna dibawa ke beranda.
- Email: akun baru (ke pelanggan dan admin) serta pesanan baru (ke pelanggan dan admin).
- Salin `wordpress-local/site/wp-content/EMAIL-CONTOH.php` menjadi `EMAIL-LOKAL.php` (diabaikan git), isi alamat admin dan Sandi Aplikasi Gmail.
  Tanpa sandi, email tidak dikirim dan hanya dicatat di `wp-content/EMAIL-LOKAL-kotak.php`.

## Keranjang dan pembayaran
- Keranjang maksimal 99 barang. Pelanggan mencentang barang yang mau dipesan; sisanya tetap di keranjang.
- Stok berkurang saat pesanan dibuat. Tanpa bukti transfer dalam 12 jam, pesanan batal dan stok kembali.
- Pelanggan mengunggah bukti di `/bayar/`, admin memverifikasi di `/pengelola/` (Pesanan berjalan). Nomor WhatsApp admin juga diatur di sana.
- Bukti transfer disimpan di `wp-content/bukti-transfer/` (diabaikan git, tidak bisa dibuka lewat alamat web).

## Dashboard dan pengiriman
- `/pengelola/` berisi menu Ringkasan (grafik penjualan), Pesanan, dan Produk, untuk pengelola dan admin.
- Akun staf melihat toko tanpa keranjang dan tombol beli.
- Tahap pesanan: dibayar, dikemas, dikirim (dengan nomor resi), sampai. Diperbarui manual; tidak tersambung ke sistem ekspedisi.

## Analytics
wp-admin > Analytics diisi langsung setiap pesanan berubah, dan hanya menghitung pesanan yang sudah dibayar.

## Fitur operasional, pembeli, dan konten
- Pesanan: cari dan saring menurut status dan tanggal. Paket yang dikirim dianggap sampai setelah 7 hari.
- Riwayat stok (menu Produk) dan penambahan staf pengelola (menu Pengaturan, khusus admin).
- Pembeli: pengingat 3 jam sebelum batas bayar, batal sendiri, pengajuan retur, harga grosir, bungkus kado, dan kabar stok tersedia.
- Menu Konten: banner beranda dan renungan tulisan sendiri. Ringkasan memuat produk yang dilihat dibanding terjual (tanpa cookie).
- Harga grosir, biaya kado, batas hari, dan batas retur diatur di menu Pengaturan.

## Catatan
Renungan Harian mengambil teks ayat dari AYT (Alkitab Yang Terbuka, Yayasan Lembaga SABDA) lewat https://api.ayt.co.
Situs hanya menyimpan daftar referensi (`AYAT_HARIAN` di `build.py`); tidak ada teks buatan sendiri.
Lisensi AYT membebaskan pemakaian non-komersial. Untuk situs yang berjualan, minta izin ke ylsa@sabda.org
dan cantumkan sumber "AYT (c) YLSA". Matikan pengambilan online dengan opsi `ak_ayt_online = no`.
