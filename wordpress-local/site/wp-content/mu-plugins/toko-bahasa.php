<?php
/**
 * Plugin Name: Toko - Teks Bahasa Indonesia
 * Description: Menerjemahkan teks bawaan WooCommerce yang sering tampil, tanpa mengunduh paket bahasa.
 */
if (!defined('ABSPATH')) exit;

add_filter('gettext', function ($t, $text) {
    static $m = [
        'Add to cart' => 'Tambah ke keranjang', 'Read more' => 'Selengkapnya', 'Select options' => 'Pilih opsi',
        'Description' => 'Deskripsi', 'Reviews' => 'Ulasan', 'Related products' => 'Produk terkait',
        'Default sorting' => 'Urutan standar', 'Sort by popularity' => 'Terpopuler', 'Sort by latest' => 'Terbaru',
        'Sort by price: low to high' => 'Harga: rendah ke tinggi', 'Sort by price: high to low' => 'Harga: tinggi ke rendah',
        'Sort by average rating' => 'Rating tertinggi', 'Home' => 'Beranda', 'Category:' => 'Kategori:',
        'Next Page' => 'Berikutnya', 'Previous Page' => 'Sebelumnya', 'Proceed to checkout' => 'Lanjut ke pembayaran',
        'Showing all %d results' => 'Menampilkan semua %d produk', 'Showing the single result' => 'Menampilkan 1 produk',
        'Showing %1$d&ndash;%2$d of %3$d results' => 'Menampilkan %1$d&ndash;%2$d dari %3$d produk',
        'Showing %1$d–%2$d of %3$d results' => 'Menampilkan %1$d–%2$d dari %3$d produk',
        'Shop' => 'Toko', 'Cart' => 'Keranjang', 'Checkout' => 'Pembayaran', 'My account' => 'Akun saya',
        'Dismiss this notice' => 'Tutup pemberitahuan', 'Quantity' => 'Jumlah',
    ];
    return $m[$text] ?? $t;
}, 20, 2);
add_filter('ngettext', function ($t, $single, $plural, $n) {
    if ($single === 'Showing %1$d&ndash;%2$d of %3$d results') return $t;
    return $t;
}, 20, 4);
