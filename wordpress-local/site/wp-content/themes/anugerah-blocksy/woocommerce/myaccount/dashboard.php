<?php
/**
 * Dasbor Akun Saya (menimpa templat WooCommerce myaccount/dashboard.php).
 */
defined('ABSPATH') || exit;
$u = wp_get_current_user();
if (isset($_GET['baru']) && $_GET['baru'] === '1') {   // phpcs:ignore WordPress.Security.NonceVerification
    echo '<div class="ak-akun__selamat" role="status"><strong>Pendaftaran berhasil.</strong> Selamat datang, ' . esc_html($u->first_name ?: $u->display_name) . '! Akun Anda sudah aktif.</div>';
}
?>
<p class="ak-akun__sapa">Halo, <strong><?php echo esc_html($u->display_name); ?></strong>!</p>
<p>Dari sini Anda bisa melihat <a href="<?php echo esc_url(wc_get_endpoint_url('orders')); ?>">pesanan</a>,
mengatur <a href="<?php echo esc_url(wc_get_endpoint_url('edit-address')); ?>">alamat pengiriman</a>, dan mengubah
<a href="<?php echo esc_url(wc_get_endpoint_url('edit-account')); ?>">detail akun</a>.
Bukan Anda? <a href="<?php echo esc_url(wc_logout_url()); ?>">Keluar</a>.</p>
<?php if (current_user_can('kelola_toko_depan')) : ?>
<p class="ak-akun__selamat"><strong>Pengelola toko:</strong> <a href="<?php echo esc_url(home_url('/pengelola/')); ?>">buka Panel Pengelola</a> untuk menambah stok dan produk.</p>
<?php endif; ?>
<?php do_action('woocommerce_account_dashboard'); ?>
