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
Teks ayat resmi pada Renungan Harian sengaja kosong (hanya referensi dan intisari).
Isi hanya dengan terjemahan yang izin pemakaiannya sudah dipastikan.
