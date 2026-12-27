<?php
/**
 * Plugin Name: Toko - Isi Menu Samping
 * Description: Shortcode [ak_sidesearch] (kotak cari produk) dan [ak_sidecontact] (kontak yang bisa dilipat) untuk panel hamburger.
 */
if (!defined('ABSPATH')) exit;

function ak_wa_tampil($n) {
    $n = preg_replace('/\D/', '', (string) $n);
    if (strpos($n, '62') === 0) $n = '0' . substr($n, 2);
    return trim(chunk_split($n, 4, ' '));
}
add_shortcode('ak_sidesearch', function () {
    return '<form class="ak-sidesearch" role="search" method="get" action="' . esc_url(home_url('/')) . '">'
        . '<label class="screen-reader-text" for="ak-ss">Cari produk</label>'
        . '<input id="ak-ss" type="search" name="s" placeholder="Cari produk..." autocomplete="off">'
        . '<input type="hidden" name="post_type" value="product">'
        . '<button type="submit" aria-label="Cari"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button></form>';
});
add_shortcode('ak_sidecontact', function () {
    $wa = preg_replace('/\D/', '', get_option('ak_wa', ''));
    $ik = function ($d) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>'; };
    $li = '';
    if ($wa) $li .= '<li><a href="https://wa.me/' . esc_attr($wa) . '">' . $ik('M12 3C7 3 3 6.6 3 11c0 2 .8 3.8 2.2 5.2L4 21l4.2-1.5c1.2.4 2.4.5 3.8.5 5 0 9-3.6 9-8s-4-9-9-9z') . '<span>' . esc_html(ak_wa_tampil($wa)) . '</span></a></li>';
    $li .= '<li><span class="ak-acc__row">' . $ik('M12 7v5l3 2M21 12a9 9 0 11-18 0 9 9 0 0118 0z') . '<span>Setiap hari 08.00 - 20.00</span></span></li>';
    $li .= '<li><span class="ak-acc__row">' . $ik('M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11zM12 12a2 2 0 100-4 2 2 0 000 4z') . '<span>Pengiriman ke seluruh Indonesia</span></span></li>';
    return '<details class="ak-acc" open><summary>Kontak</summary><ul class="ak-acc__list">' . $li . '</ul></details>';
});

/* Pencarian melayang di bawah ikon (kotak putih bersegitiga, kolom cari + tombol emas) */
add_shortcode('ak_searchdrop', function () {
    return '<div class="ak-sd">'
        . '<button class="ak-sd__btn" type="button" aria-expanded="false" aria-controls="ak-sd-pop" aria-label="Cari produk"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>'
        . '<div class="ak-sd__pop" id="ak-sd-pop" hidden><form role="search" method="get" action="' . esc_url(home_url('/')) . '">'
        . '<label class="screen-reader-text" for="ak-sd-input">Cari produk</label>'
        . '<input id="ak-sd-input" type="search" name="s" placeholder="Cari produk..." autocomplete="off">'
        . '<input type="hidden" name="post_type" value="product">'
        . '<button type="submit" aria-label="Cari"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>'
        . '</form></div></div>';
});
