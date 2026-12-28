<?php
/**
 * Plugin Name: Toko - Pelacakan Pengiriman
 * Description: Tahapan pesanan (dibuat, dibayar, dikemas, dikirim, sampai) dengan nomor resi, tampil untuk pelanggan.
 *              Status diperbarui pengelola secara manual; tidak terhubung ke sistem ekspedisi.
 */
if (!defined('ABSPATH')) exit;

/* Situs resmi ekspedisi untuk mengecek resi */
function ak_situs_ekspedisi($nama) {
    foreach (['JNE' => 'https://www.jne.co.id/', 'J&T' => 'https://jet.co.id/', 'Lion' => 'https://lionparcel.com/', 'TIKI' => 'https://www.tiki.id/'] as $k => $u)
        if (stripos($nama, $k) !== false) return $u;
    return '';
}
function ak_kirim($o) { return (array) $o->get_meta('_ak_kirim') + ['tahap' => '', 'resi' => '', 'log' => []]; }
function ak_kirim_catat($o, $tahap, $resi = null) {
    $k = ak_kirim($o); $k['tahap'] = $tahap; $k['log'][$tahap] = time();
    if ($resi !== null) $k['resi'] = $resi;
    $o->update_meta_data('_ak_kirim', $k); $o->save();
}
function ak_kirim_label($o) {
    $s = $o->get_status(); $k = ak_kirim($o);
    if ($s === 'completed') return 'Sudah sampai';
    if (in_array($s, ['on-hold', 'pending'], true)) return $o->get_meta('_ak_bukti') ? 'Menunggu verifikasi' : 'Menunggu pembayaran';
    if ($s === 'processing') return ['dikemas' => 'Sedang dikemas', 'dikirim' => 'Dalam pengiriman'][$k['tahap']] ?? 'Pembayaran diterima';
    return wc_get_order_status_name($s);
}

/* Aksi pengiriman. Mengembalikan [jenis, pesan] */
function ak_kirim_aksi($o, $aksi, $resi = '') {
    $k = ak_kirim($o); $no = $o->get_order_number();
    if ($o->get_status() !== 'processing') return ['galat', 'Pesanan #' . $no . ' tidak sedang diproses.'];
    if ($aksi === 'kemas' && $k['tahap'] === '') { ak_kirim_catat($o, 'dikemas'); return ['ok', 'Pesanan #' . $no . ' ditandai sedang dikemas.']; }
    if ($aksi === 'kirim' && $k['tahap'] === 'dikemas') {
        $resi = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $resi));
        if (strlen($resi) < 6 || strlen($resi) > 40) return ['galat', 'Isi nomor resi (6 sampai 40 huruf atau angka).'];
        ak_kirim_catat($o, 'dikirim', $resi);
        wp_mail($o->get_billing_email(), '[' . get_bloginfo('name') . '] Pesanan #' . $no . ' sudah dikirim',
            "Halo {$o->get_billing_first_name()},\n\nPesanan Anda sudah dikirim lewat {$o->get_shipping_method()}.\nNomor resi: $resi\n\nLacak pesanan:\n" . ak_bayar_url($o));
        return ['ok', 'Pesanan #' . $no . ' dikirim dengan resi ' . $resi . '. Pelanggan diberi tahu lewat email.'];
    }
    if ($aksi === 'sampai' && $k['tahap'] === 'dikirim') { ak_kirim_catat($o, 'sampai'); $o->update_status('completed'); return ['ok', 'Pesanan #' . $no . ' selesai.']; }
    return ['galat', 'Aksi tidak sesuai tahap pesanan.'];
}

/* Pelanggan menyatakan barang sudah diterima */
function ak_terima_barang() {
    $o = wc_get_order((int) ($_POST['pesanan'] ?? 0));
    if (!$o || !ak_boleh_lihat($o, sanitize_text_field(wp_unslash($_POST['kunci'] ?? '')))) wp_die('Pesanan tidak ditemukan.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_terima_' . $o->get_id(), 'ak_nonce');
    ak_kirim_aksi($o, 'sampai');
    wp_safe_redirect(ak_bayar_url($o)); exit;
}
add_action('admin_post_ak_terima_barang', 'ak_terima_barang');
add_action('admin_post_nopriv_ak_terima_barang', 'ak_terima_barang');

/* Garis waktu untuk pelanggan */
function ak_timeline($o) {
    $s = $o->get_status();
    if (in_array($s, ['cancelled', 'failed', 'refunded'], true)) return '';
    $k = ak_kirim($o); $log = $k['log'];
    $bayar = $o->get_date_paid() ? $o->get_date_paid()->getTimestamp() : 0;
    $selesai = $o->get_date_completed() ? $o->get_date_completed()->getTimestamp() : 0;
    $tahap = [
        ['Pesanan dibuat', $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0, true],
        ['Pembayaran diterima', $bayar, in_array($s, ['processing', 'completed'], true)],
        ['Dikemas', $log['dikemas'] ?? 0, in_array($k['tahap'], ['dikemas', 'dikirim', 'sampai'], true) || $s === 'completed'],
        ['Dikirim', $log['dikirim'] ?? 0, in_array($k['tahap'], ['dikirim', 'sampai'], true) || $s === 'completed'],
        ['Sampai', $log['sampai'] ?? $selesai, $s === 'completed'],
    ];
    $kini = 0; foreach ($tahap as $i => $t) if ($t[2]) $kini = $i;
    $h = '<div class="ak-lacak"><h3>Status pengiriman</h3><ol>';
    foreach ($tahap as $i => [$nama, $waktu, $lewat]) $h .= '<li class="' . ($lewat ? 'is-lewat' : '') . ($i === $kini ? ' is-kini' : '') . '"' . ($i === $kini ? ' aria-current="step"' : '') . '><strong>' . $nama . '</strong><small>' . ($lewat && $waktu ? esc_html(wp_date('j M Y H:i', $waktu)) : ($lewat ? '' : 'Belum')) . '</small></li>';
    $h .= '</ol>';
    if ($k['resi']) {
        $situs = ak_situs_ekspedisi($o->get_shipping_method());
        $h .= '<p class="ak-lacak__resi">' . esc_html($o->get_shipping_method()) . '<br>Nomor resi: <strong>' . esc_html($k['resi']) . '</strong>' . ($situs ? '<br><a href="' . esc_url($situs) . '" target="_blank" rel="noopener">Cek resi di situs ekspedisi</a>' : '') . '</p>';
    }
    if ($s === 'processing' && $k['tahap'] === 'dikirim')
        $h .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="ak_terima_barang"><input type="hidden" name="pesanan" value="' . $o->get_id() . '"><input type="hidden" name="kunci" value="' . esc_attr($o->get_order_key()) . '">' . wp_nonce_field('ak_terima_' . $o->get_id(), 'ak_nonce', true, false) . '<button type="submit" class="ak-daftar__btn">Pesanan sudah saya terima</button></form>';
    return $h . '</div>';
}

/* "Lihat" di Akun Saya hanya rincian pesanan; status pengiriman ada di "Lacak" */
add_filter('the_title', function ($t, $id) {
    if (is_admin() || !is_page('bayar') || !in_the_loop() || $id !== get_queried_object_id()) return $t;
    $o = wc_get_order((int) ($_GET['pesanan'] ?? 0));   // phpcs:ignore WordPress.Security.NonceVerification
    return $o && in_array($o->get_status(), ['processing', 'completed'], true) ? 'Lacak Pesanan' : $t;
}, 10, 2);

/* Akun Saya: kolom status */
add_action('woocommerce_my_account_my_orders_column_order-status', function ($o) { echo esc_html(ak_kirim_label($o)); });
