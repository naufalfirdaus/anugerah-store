# Anugerah Store (WordPress lokal)

Toko perlengkapan rohani Kristen berbasis WordPress, WooCommerce, dan Blocksy.
Semua nama, harga, nomor WhatsApp, dan rekening bank di sini hanya contoh.

## Menjalankan
Butuh Node.js 22 atau lebih baru.

    cd wordpress-local
    npm install
    ./start.sh

Situs terbuka di http://127.0.0.1:9400 (login admin otomatis). WordPress, WooCommerce,
Blocksy, dan Blocksy Companion diunduh dari wordpress.org pada start pertama.
Unduh Blocksy dan Blocksy Companion ke `site/wp-content/themes` dan `site/wp-content/plugins`
bila belum ada.

## Struktur
- `wordpress-local/build.py`: sumber data produk, renungan harian, harga diskon. Jalankan `python3 build.py` setelah mengubahnya.
- `wordpress-local/setup.php`: tema aktif, beranda, halaman, menu, ongkir, pembayaran.
- `wordpress-local/blueprint.json`: dihasilkan oleh build.py.
- `wordpress-local/site/wp-content/themes/anugerah-blocksy`: tema anak Blocksy.
- `wordpress-local/site/wp-content/mu-plugins`: ilustrasi produk, renungan harian, teks Indonesia, ongkir.
- `produk-woocommerce.csv`: daftar produk untuk impor WooCommerce.

## Catatan
Renungan Harian mengambil teks ayat dari AYT (Alkitab Yang Terbuka, Yayasan Lembaga SABDA) lewat https://api.ayt.co.
Situs hanya menyimpan daftar referensi (`AYAT_HARIAN` di `build.py`); tidak ada teks buatan sendiri.
Lisensi AYT membebaskan pemakaian non-komersial. Untuk situs yang berjualan, minta izin ke ylsa@sabda.org
dan cantumkan sumber "AYT (c) YLSA". Matikan pengambilan online dengan opsi `ak_ayt_online = no`.
