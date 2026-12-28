<?php
/**
 * Plugin Name: Toko - Ongkir
 * Description: Belanja di atas batas mendapat potongan ongkir paling banyak sebesar pengaturan toko.
 */
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', function ($rates) {
    $berhak = (bool) array_filter($rates, fn($r) => $r->get_method_id() === 'free_shipping');
    $rates = array_filter($rates, fn($r) => $r->get_method_id() !== 'free_shipping');   // paket yang ditolak semua ekspedisi tidak boleh jadi gratis
    if (!$berhak || !ak_subsidi()) return $rates;
    foreach ($rates as $r) {
        if ($r->get_method_id() !== 'ak_ekspedisi') continue;
        $potong = min(ak_subsidi(), (float) $r->get_cost());
        $r->set_cost((float) $r->get_cost() - $potong); $r->set_taxes([]);
        $r->set_label($r->get_label() . ' - potongan Rp' . number_format($potong, 0, ',', '.'));
    }
    return $rates;
}, 100);
