<?php
/**
 * Plugin Name: Toko - Ongkir
 * Description: Bila pesanan memenuhi syarat gratis ongkir, pilihan ekspedisi tetap tampil dengan biaya Rp0.
 */
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', function ($rates) {
    $free = array_filter($rates, fn($r) => $r->get_method_id() === 'free_shipping');
    if (!$free) return $rates;
    $ekspedisi = array_filter($rates, fn($r) => $r->get_method_id() === 'ak_ekspedisi');
    if (!$ekspedisi) return $free;
    foreach ($ekspedisi as $r) { $r->set_cost(0); $r->set_taxes([]); $r->set_label($r->get_label() . ' - gratis ongkir'); }
    return $ekspedisi;
}, 100);
