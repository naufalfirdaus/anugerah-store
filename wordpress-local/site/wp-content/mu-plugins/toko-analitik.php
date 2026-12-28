<?php
/**
 * Plugin Name: Toko - Analytics
 * Description: Mengisi WooCommerce > Analytics langsung saat pesanan berubah (tanpa menunggu antrean latar belakang),
 *              dan hanya menghitung pesanan yang sudah dibayar, sama seperti dashboard toko.
 */
if (!defined('ABSPATH')) exit;

function ak_analitik_impor($id) {
    $k = '\Automattic\WooCommerce\Internal\Admin\Schedulers\OrdersScheduler';
    if (class_exists($k)) $k::import($id);
}
add_action('woocommerce_after_order_object_save', function ($o) {
    if ($o->get_type() === 'shop_order') $GLOBALS['ak_analitik'][$o->get_id()] = true;
});
add_action('shutdown', function () {   // sekali per pesanan, setelah semua perubahan tersimpan
    foreach (array_keys($GLOBALS['ak_analitik'] ?? []) as $id) ak_analitik_impor($id);
}, 5);

/* Sekali saja: atur status yang dihitung, lalu masukkan pesanan yang sudah ada */
add_action('init', function () {
    if (get_option('ak_analitik_siap') || !function_exists('wc_get_orders')) return;
    update_option('ak_analitik_siap', 1);
    update_option('woocommerce_excluded_report_order_statuses', ['pending', 'failed', 'cancelled', 'on-hold']);
    foreach (wc_get_orders(['limit' => -1, 'type' => 'shop_order', 'return' => 'ids']) as $id) ak_analitik_impor($id);
}, 40);
