<?php
/**
 * Plugin Name: Toko - Pengaman
 * Description: Batas percobaan login dan pendaftaran, batas pesanan belum dibayar, checkout lewat API ditutup,
 *              dan daftar pengguna tidak bisa dibaca publik.
 */
if (!defined('ABSPATH')) exit;

const AK_MAKS_BELUM_BAYAR = 3;      // pesanan belum dibayar per pembeli
const AK_MAKS_PESANAN_JAM = 5;      // pesanan baru per alamat IP per jam
const AK_MAKS_UNIT_TAHAN = 99;      // total barang yang ditahan pesanan belum dibayar per pembeli

function ak_ip() { return sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '0'); }   // hanya REMOTE_ADDR: header proxy bisa dipalsukan
function ak_hitung($kunci) { return (int) get_transient('ak_b_' . md5($kunci)); }
function ak_catat($kunci, $detik) { set_transient('ak_b_' . md5($kunci), ak_hitung($kunci) + 1, $detik); }

/* ---------- Login: 5 kali salah per akun, atau 20 per IP, kunci 15 menit ---------- */
add_filter('authenticate', function ($u, $nama) {
    if ($nama === '' || $nama === null) return $u;
    if (ak_hitung('login|' . ak_ip() . '|' . strtolower($nama)) >= 5 || ak_hitung('login|' . ak_ip()) >= 20)
        return new WP_Error('ak_dikunci', 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.');
    return $u;
}, 100, 2);
add_action('wp_login_failed', function ($nama, $galat = null) {
    if ($galat && $galat->get_error_code() === 'ak_dikunci') return;
    ak_catat('login|' . ak_ip() . '|' . strtolower($nama), 15 * MINUTE_IN_SECONDS); ak_catat('login|' . ak_ip(), 15 * MINUTE_IN_SECONDS);
}, 10, 2);
add_action('wp_login', function ($nama) { delete_transient('ak_b_' . md5('login|' . ak_ip() . '|' . strtolower($nama))); });

/* ---------- Pendaftaran: maksimal 3 akun per IP per jam ---------- */
add_filter('woocommerce_process_registration_errors', function ($err) {
    if (ak_hitung('daftar|' . ak_ip()) >= 3) $err->add('ak_daftar_batas', 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti.');
    return $err;
}, 20);
add_action('woocommerce_created_customer', function () { ak_catat('daftar|' . ak_ip(), HOUR_IN_SECONDS); });

/* ---------- Stok tidak bisa diborong tanpa membayar ---------- */
function ak_tahanan($email, $telp) {
    $n = 0; $unit = 0; $ip = ak_ip(); $uid = get_current_user_id(); $telp = preg_replace('/\D/', '', (string) $telp);
    foreach (wc_get_orders(['status' => ['on-hold', 'pending'], 'limit' => -1, 'type' => 'shop_order']) as $o) {
        if (!$o->get_meta('_ak_batas')) continue;
        if (($uid && $o->get_customer_id() === $uid) || ($email && strcasecmp($o->get_billing_email(), $email) === 0)
            || ($telp && preg_replace('/\D/', '', $o->get_billing_phone()) === $telp) || $o->get_customer_ip_address() === $ip) {
            $n++; $unit += $o->get_item_count();
        }
    }
    return [$n, $unit];
}
add_action('woocommerce_after_checkout_validation', function ($data, $errors) {
    if (!WC()->cart) return;
    [$n, $unit] = ak_tahanan($data['billing_email'] ?? '', $data['billing_phone'] ?? '');
    if ($n >= AK_MAKS_BELUM_BAYAR) $errors->add('ak_tahan', 'Anda punya ' . $n . ' pesanan yang belum dibayar. Selesaikan atau tunggu pesanan itu batal sebelum memesan lagi.');
    elseif ($unit + WC()->cart->get_cart_contents_count() > AK_MAKS_UNIT_TAHAN) $errors->add('ak_tahan', 'Jumlah barang pada pesanan yang belum dibayar maksimal ' . AK_MAKS_UNIT_TAHAN . '. Selesaikan pembayaran sebelumnya dulu.');
    elseif (ak_hitung('pesan|' . ak_ip()) >= AK_MAKS_PESANAN_JAM) $errors->add('ak_tahan', 'Terlalu banyak pesanan dalam satu jam. Coba lagi nanti atau hubungi kami.');
}, 20, 2);
add_action('woocommerce_checkout_order_created', function () { ak_catat('pesan|' . ak_ip(), HOUR_IN_SECONDS); });
/* Toko memakai checkout halaman biasa. Jalur checkout lewat API ditutup karena melewati aturan di atas. */
add_filter('rest_endpoints', function ($e) {
    foreach (array_keys($e) as $r) if (preg_match('#^/wc/store(/v\d+)?/(checkout|order)#', $r)) unset($e[$r]);
    if (!current_user_can('list_users')) foreach (array_keys($e) as $r) if (strpos($r, '/wp/v2/users') === 0) unset($e[$r]);
    return $e;
}, 99);

/* ---------- Permukaan serang yang tidak dipakai ---------- */
add_filter('xmlrpc_enabled', '__return_false');
remove_action('wp_head', 'rsd_link');
remove_action('wp_head', 'wp_generator');
add_action('template_redirect', function () { if (is_author() && !current_user_can('list_users')) { wp_safe_redirect(home_url('/')); exit; } });
