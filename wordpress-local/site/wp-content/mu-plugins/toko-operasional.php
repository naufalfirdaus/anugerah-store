<?php
/**
 * Plugin Name: Toko - Operasional
 * Description: Riwayat stok, selesai otomatis untuk paket yang sudah dikirim, dan penambahan staf dari dashboard.
 */
if (!defined('ABSPATH')) exit;

/* ================= Riwayat stok ================= */
function ak_stok_tabel() { global $wpdb; return $wpdb->prefix . 'ak_stok_log'; }
add_action('init', function () {
    if ((int) get_option('ak_stok_versi') >= 1 || !function_exists('wc_get_products')) return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . ak_stok_tabel() . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  waktu bigint(20) NOT NULL,
  produk bigint(20) unsigned NOT NULL,
  lama int(11) NOT NULL,
  baru int(11) NOT NULL,
  oleh varchar(100) NOT NULL,
  sebab varchar(191) NOT NULL,
  PRIMARY KEY  (id),
  KEY produk (produk)
) " . $wpdb->get_charset_collate() . ';');
    foreach (wc_get_products(['limit' => -1, 'status' => ['publish', 'draft', 'private']]) as $p)
        if ($p->get_manage_stock()) update_post_meta($p->get_id(), '_ak_stok_catat', (int) $p->get_stock_quantity());
    update_option('ak_stok_versi', 1);
}, 20);

/* Sebab perubahan: diisi oleh peristiwa yang mendahuluinya */
function ak_sebab($s) { $GLOBALS['ak_sebab'] = $s; }
add_filter('woocommerce_can_reduce_order_stock', function ($v, $o) { ak_sebab('Pesanan #' . $o->get_id()); return $v; }, 10, 2);
add_filter('woocommerce_can_restore_order_stock', function ($v, $o) { ak_sebab('Stok dikembalikan, pesanan #' . $o->get_id()); return $v; }, 10, 2);
add_action('woocommerce_create_refund', function ($r) { ak_sebab('Refund pesanan #' . $r->get_parent_id()); });
foreach (['ak_produk_ubah' => 'Diubah di dashboard', 'ak_produk_tambah' => 'Produk baru'] as $ak_a => $ak_s) add_action('admin_post_' . $ak_a, function () use ($ak_s) { ak_sebab($ak_s); }, 1);

function ak_stok_catat($p) {
    global $wpdb;
    if (!$p || !$p->get_manage_stock() || get_option('ak_stok_versi') < 1) return;
    $id = $p->get_id(); $baru = (int) $p->get_stock_quantity(); $lama = get_post_meta($id, '_ak_stok_catat', true);
    if ($lama !== '' && (int) $lama === $baru) return;
    update_post_meta($id, '_ak_stok_catat', $baru);
    $u = wp_get_current_user();
    $wpdb->insert(ak_stok_tabel(), ['waktu' => time(), 'produk' => $id, 'lama' => $lama === '' ? 0 : (int) $lama, 'baru' => $baru,
        'oleh' => $u->ID ? $u->display_name : 'Sistem / tamu', 'sebab' => $GLOBALS['ak_sebab'] ?? (is_admin() ? 'Diubah di wp-admin' : 'Perubahan otomatis')]);
}
add_action('woocommerce_product_set_stock', 'ak_stok_catat');

add_filter('ak_panel_stoklog', function () {
    global $wpdb; $baris = '';
    foreach ((array) $wpdb->get_results('SELECT * FROM ' . ak_stok_tabel() . ' ORDER BY id DESC LIMIT 500') as $r) {
        $nama = get_the_title((int) $r->produk); $selisih = $r->baru - $r->lama;
        $baris .= '<tr data-cari="' . esc_attr(strtolower($nama . ' ' . $r->oleh . ' ' . $r->sebab)) . '"><td>' . esc_html(wp_date('j M Y H:i', $r->waktu)) . '</td><td>' . esc_html($nama) . '</td><td><b class="' . ($selisih < 0 ? 'ak-turun' : 'ak-naik') . '">' . ($selisih > 0 ? '+' : '') . (int) $selisih . '</b> (' . (int) $r->lama . ' menjadi ' . (int) $r->baru . ')</td><td>' . esc_html($r->sebab) . '<small> oleh ' . esc_html($r->oleh) . '</small></td></tr>';
    }
    return '<section id="riwayat-stok" class="ak-panel__kartu" data-hal="stoklog" data-satuan="catatan"><h3>Riwayat stok</h3>'
        . ($baris ? '<input type="search" class="ak-panel__cari" placeholder="Cari produk, orang, atau nomor pesanan..." aria-label="Cari riwayat stok"><div class="ak-panel__tabel"><table><thead><tr><th>Waktu</th><th>Produk</th><th>Perubahan</th><th>Keterangan</th></tr></thead><tbody>' . $baris . '</tbody></table></div><p class="ak-panel__kosong" hidden>Tidak ada yang cocok.</p><div class="ak-panel__hal"><span class="ak-panel__info" aria-live="polite"></span><nav aria-label="Halaman riwayat stok"></nav></div>' : '<p>Belum ada perubahan stok sejak pencatatan dimulai.</p>')
        . '</section>';
});

/* ================= Selesai otomatis ================= */
function ak_hari_selesai() { return max(1, (int) get_option('ak_hari_selesai', 7)); }
add_action('ak_cek_batas', function () {
    if (!function_exists('wc_get_orders')) return;
    foreach (wc_get_orders(['status' => 'processing', 'limit' => -1, 'type' => 'shop_order']) as $o) {
        $k = ak_kirim($o);
        if ($k['tahap'] !== 'dikirim' || empty($k['log']['dikirim']) || (($o->get_meta('_ak_retur')['status'] ?? '') === 'diajukan')) continue;
        if ($k['log']['dikirim'] + ak_hari_selesai() * DAY_IN_SECONDS < time()) {
            $o->add_order_note('Ditandai sampai otomatis: ' . ak_hari_selesai() . ' hari sejak dikirim.');
            ak_kirim_aksi($o, 'sampai');
        }
    }
});

/* ================= Staf (hanya admin) ================= */
add_action('admin_post_ak_staf', function () {
    if (!current_user_can('manage_options')) wp_die('Hanya admin sistem.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_staf', 'ak_nonce');
    $p = wp_unslash($_POST);
    if (($p['aksi'] ?? '') === 'cabut') {
        $u = get_userdata((int) ($p['id'] ?? 0));
        if ($u && in_array('pengelola_toko', (array) $u->roles, true)) { $u->set_role('customer'); WP_Session_Tokens::get_instance($u->ID)->destroy_all(); ak_flash('ok', 'Akses ' . $u->display_name . ' dicabut.'); }
    } else {
        $nama = trim(sanitize_text_field($p['nama'] ?? '')); $email = sanitize_email($p['email'] ?? '');
        if (strlen($nama) < 3 || !is_email($email)) ak_flash('galat', 'Isi nama (minimal 3 huruf) dan email yang benar.');
        elseif (email_exists($email)) ak_flash('galat', 'Email itu sudah dipakai akun lain.');
        else {
            $id = wp_insert_user(['user_login' => sanitize_user(current(explode('@', $email)), true) . '_' . wp_rand(100, 999), 'user_email' => $email, 'user_pass' => wp_generate_password(32), 'display_name' => $nama, 'first_name' => $nama, 'role' => 'pengelola_toko']);
            if (is_wp_error($id)) ak_flash('galat', $id->get_error_message());
            else {
                $u = get_userdata($id); $kunci = get_password_reset_key($u);
                $url = add_query_arg(['key' => $kunci, 'id' => $id], wc_get_endpoint_url('lost-password', '', wc_get_page_permalink('myaccount')));
                wp_mail($email, '[' . get_bloginfo('name') . '] Akun pengelola toko Anda', "Halo $nama,\n\nAkun pengelola toko sudah dibuat. Buat kata sandi Anda lewat tautan ini (berlaku 24 jam):\n$url\n\nMasuk memakai email ini.");
                ak_flash('ok', 'Akun ' . $nama . ' dibuat. Tautan untuk membuat kata sandi dikirim ke ' . $email . '.');
            }
        }
    }
    wp_safe_redirect(home_url('/pengelola/') . '#pengaturan'); exit;
});
add_filter('ak_panel_pengaturan', function ($h) {
    if (!current_user_can('manage_options')) return $h;
    $post = esc_url(admin_url('admin-post.php')); $baris = '';
    foreach (get_users(['role' => 'pengelola_toko']) as $u)
        $baris .= '<tr><td><strong>' . esc_html($u->display_name) . '</strong><small>' . esc_html($u->user_email) . '</small></td><td><form method="post" action="' . $post . '" data-tanya="' . esc_attr('Cabut akses ' . $u->display_name . '?') . '"><input type="hidden" name="action" value="ak_staf"><input type="hidden" name="aksi" value="cabut"><input type="hidden" name="id" value="' . $u->ID . '">' . wp_nonce_field('ak_staf', 'ak_nonce', true, false) . '<button type="submit" class="ak-pesanan__btn ak-pesanan__btn--batal">Cabut akses</button></form></td></tr>';
    return $h . '<section id="staf" class="ak-panel__kartu"><h3>Staf pengelola</h3><div class="ak-panel__tabel"><table><tbody>' . $baris . '</tbody></table></div>'
        . '<form method="post" action="' . $post . '" class="ak-panel__form"><input type="hidden" name="action" value="ak_staf">' . wp_nonce_field('ak_staf', 'ak_nonce', true, false)
        . '<p><label for="st_nama">Nama</label><input id="st_nama" name="nama" type="text" required minlength="3"></p><p><label for="st_email">Email</label><input id="st_email" name="email" type="email" required></p>'
        . '<p class="lebar"><button type="submit" class="ak-daftar__btn">Tambah pengelola</button></p></form></section>';
}, 20);
