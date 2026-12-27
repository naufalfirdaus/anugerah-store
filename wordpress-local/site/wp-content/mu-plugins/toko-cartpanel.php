<?php
/**
 * Plugin Name: Toko - Panel Keranjang
 * Description: Panel keranjang dari kanan (judul "KERANJANG", keadaan kosong, daftar item) memakai mini-cart standar WooCommerce.
 */
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function () {
    if (function_exists('is_woocommerce')) wp_enqueue_script('wc-cart-fragments');   // isi panel ikut diperbarui saat keranjang berubah
}, 30);

add_action('wp_footer', function () {
    if (!function_exists('woocommerce_mini_cart') || is_cart() || is_checkout()) return;
    echo '<div class="ak-cartpanel" id="ak-cartpanel" hidden aria-hidden="true">'
        . '<div class="ak-cartpanel__backdrop" data-ak-close></div>'
        . '<aside class="ak-cartpanel__box" role="dialog" aria-modal="true" aria-labelledby="ak-cartpanel-title" tabindex="-1">'
        . '<button class="ak-cartpanel__close" type="button" aria-label="Tutup keranjang" data-ak-close><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button>'
        . '<h2 class="ak-cartpanel__title" id="ak-cartpanel-title">Keranjang</h2>'
        . '<div class="widget_shopping_cart_content">';
    woocommerce_mini_cart();
    echo '</div>'
        . '<div class="ak-cartpanel__cta"><a class="ak-cartpanel__btn" href="' . esc_url(wc_get_page_permalink('shop')) . '">Kembali ke toko</a></div>'
        . '</aside></div>';
}, 5);

add_filter('gettext', function ($t, $text) {
    static $m = [
        'No products in the cart.' => 'Belum ada produk di keranjang.', 'View cart' => 'Lihat keranjang',
        'Remove this item' => 'Hapus item ini', 'Subtotal:' => 'Subtotal:', 'Checkout' => 'Bayar',
    ];
    return $m[$text] ?? $t;
}, 25, 2);
