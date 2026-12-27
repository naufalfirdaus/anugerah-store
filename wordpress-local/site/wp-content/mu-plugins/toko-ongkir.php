<?php
/**
 * Plugin Name: Toko - Ongkir
 * Description: Jika gratis ongkir tersedia, sembunyikan tarif flat.
 */
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_package_rates', function ($rates) {
    $free = array_filter($rates, fn($r) => $r->get_method_id() === 'free_shipping');
    if ($free) {
        return array_filter($rates, fn($r) => $r->get_method_id() === 'free_shipping');
    }
    return $rates;
}, 100);
