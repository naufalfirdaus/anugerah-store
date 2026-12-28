<?php
/**
 * Plugin Name: Toko - Pengelola Toko (panel di halaman depan)
 * Description: Peran "Pengelola Toko" yang menambah dan mengubah produk (termasuk stok) lewat halaman /pengelola/ tanpa membuka dashboard WordPress.
 *              Peran ini tidak punya hak admin dan dialihkan dari wp-admin. Semua aksi dicek hak akses + nonce.
 */
if (!defined('ABSPATH')) exit;

const AK_CAP = 'kelola_toko_depan';
function ak_panel_url() { return home_url('/pengelola/'); }
function ak_adalah_pengelola($u = null) { $u = $u ?: wp_get_current_user(); return $u && in_array('pengelola_toko', (array) $u->roles, true); }

/* ---------- Peran dan hak akses ---------- */
add_action('init', function () {
    if (!get_role('pengelola_toko')) add_role('pengelola_toko', 'Pengelola Toko', ['read' => true, AK_CAP => true]);
    $adm = get_role('administrator');
    if ($adm && !$adm->has_cap(AK_CAP)) $adm->add_cap(AK_CAP);
});

/* ---------- Pengelola tidak masuk wp-admin; halaman admin dialihkan ke panel ---------- */
add_action('admin_init', function () {
    if (wp_doing_ajax()) return;
    global $pagenow;
    if ($pagenow === 'admin-post.php') return;                      // dipakai oleh formulir panel
    if (ak_adalah_pengelola() && !current_user_can('manage_options')) { wp_safe_redirect(ak_panel_url()); exit; }
});
// pengalihan lebih awal: halaman wp-admin lain (mis. plugins.php) ditolak WordPress sebelum admin_init, jadi dialihkan di sini
add_action('init', function () {
    if (!is_admin() || wp_doing_ajax() || !is_user_logged_in()) return;
    global $pagenow;
    if ($pagenow === 'admin-post.php') return;
    if (ak_adalah_pengelola() && !current_user_can('manage_options')) { wp_safe_redirect(ak_panel_url()); exit; }
}, 1);
add_filter('show_admin_bar', function ($tampil) { return ak_adalah_pengelola() ? false : $tampil; });

/* ---------- Tautan panel di menu akun (header) bagi yang berhak ---------- */
add_filter('wp_nav_menu_items', function ($items, $args) {
    $id = (int) get_option('ak_menu_akun_id');
    if (!$id || !is_user_logged_in() || (int) ($args->menu->term_id ?? $args->menu) !== $id) return $items;
    $tambah = '';
    if (current_user_can('manage_options')) $tambah .= '<li class="menu-item"><a href="' . esc_url(admin_url()) . '" class="ct-menu-link">Admin sistem (WordPress)</a></li>';
    return $items . $tambah;
}, 10, 2);

/* ---------- Tandai produk yang diubah pengguna (agar tidak ditimpa skrip pengisian produk contoh) ---------- */
add_action('woocommerce_after_product_object_save', function ($produk) {
    if (defined('AK_SEEDING') || !is_user_logged_in() || !$produk) return;
    update_post_meta($produk->get_id(), '_ak_diubah', 1);
}, 10, 1);

/* ---------- Pesan sekali tampil (flash) ---------- */
function ak_flash($jenis, $teks) { set_transient('ak_flash_' . get_current_user_id(), ['j' => $jenis, 't' => $teks], 120); }
function ak_flash_ambil() {
    $k = 'ak_flash_' . get_current_user_id(); $f = get_transient($k);
    if ($f) delete_transient($k);
    return $f ?: null;
}
function ak_panel_kembali($jangkar = '') { wp_safe_redirect(ak_panel_url() . $jangkar); exit; }
function ak_periksa_akses($nonce_aksi) {
    if (!is_user_logged_in() || !current_user_can(AK_CAP)) wp_die('Anda tidak berhak mengakses fitur ini.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer($nonce_aksi, 'ak_nonce');
}

/* ---------- Berat dan ukuran (untuk ongkir) ---------- */
function ak_ukuran_dari_form($p, &$e) {
    $v = [];
    foreach (['berat' => 100000, 'panjang' => 300, 'lebar' => 300, 'tinggi' => 300] as $k => $maks) {
        $x = str_replace(',', '.', trim((string) ($p[$k] ?? '')));
        if (!is_numeric($x) || $x <= 0 || $x > $maks) { $e[] = 'Isi berat (1 sampai 100.000 gram) serta panjang, lebar, dan tinggi (maksimal 300 cm).'; return null; }
        $v[$k] = (float) $x;
    }
    return $v;
}
function ak_ukuran_pasang($prod, $v) {
    $prod->set_weight(wc_get_weight($v['berat'], get_option('woocommerce_weight_unit'), 'g'));
    $prod->set_length($v['panjang']); $prod->set_width($v['lebar']); $prod->set_height($v['tinggi']);
}
function ak_ukuran_input($awalan, $p = null) {
    $isi = $p ? ['berat' => $p->get_weight() === '' ? '' : round(wc_get_weight((float) $p->get_weight(), 'g')), 'panjang' => $p->get_length(), 'lebar' => $p->get_width(), 'tinggi' => $p->get_height()] : [];
    $h = '<div class="lebar ak-panel__ukuran">';
    foreach (['berat' => 'Berat (gram)', 'panjang' => 'Panjang (cm)', 'lebar' => 'Lebar (cm)', 'tinggi' => 'Tinggi (cm)'] as $k => $label)
        $h .= '<p><label for="' . $awalan . '_' . $k . '">' . $label . ' <abbr>*</abbr></label><input id="' . $awalan . '_' . $k . '" name="' . $k . '" type="number" min="0.1" step="any" required value="' . esc_attr((string) ($isi[$k] ?? '')) . '"></p>';
    return $h . '<small>Ukuran setelah dikemas. Dipakai untuk menghitung ongkir.</small></div>';
}

/* ---------- Aksi: tambah produk ---------- */
add_action('admin_post_ak_produk_tambah', function () {
    ak_periksa_akses('ak_produk');
    $p = wp_unslash($_POST);
    $nama = trim(sanitize_text_field($p['nama'] ?? ''));
    $harga = preg_replace('/[^\d]/', '', (string) ($p['harga'] ?? ''));
    $diskon = preg_replace('/[^\d]/', '', (string) ($p['diskon'] ?? ''));
    $stok = trim((string) ($p['stok'] ?? ''));
    $kat = (int) ($p['kategori'] ?? 0);
    $sku = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($p['sku'] ?? '')));
    $desk = sanitize_textarea_field($p['deskripsi'] ?? '');
    $e = [];
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) $e[] = 'Nama produk 3 sampai 120 karakter.';
    if ($harga === '' || (int) $harga < 1 || (int) $harga > 100000000) $e[] = 'Harga harus angka Rupiah antara 1 dan 100.000.000.';
    if ($diskon !== '' && (int) $diskon >= (int) $harga) $e[] = 'Harga diskon harus lebih kecil dari harga normal.';
    if (!preg_match('/^\d{1,6}$/', $stok)) $e[] = 'Stok awal harus bilangan bulat 0 sampai 999999.';
    $term = $kat ? get_term($kat, 'product_cat') : null;
    if (!$term || is_wp_error($term)) $e[] = 'Pilih kategori produk.';
    if ($sku !== '' && wc_get_product_id_by_sku($sku)) $e[] = 'SKU ' . $sku . ' sudah dipakai produk lain.';
    $ukuran = ak_ukuran_dari_form($p, $e);
    $foto_id = 0;
    if (!empty($_FILES['foto']['name']) && (int) ($_FILES['foto']['error'] ?? 4) !== 4) {
        $f = $_FILES['foto'];
        $cek = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']);
        if ((int) $f['error'] !== 0) $e[] = 'Foto gagal diunggah. Coba lagi.';
        elseif ((int) $f['size'] > 3 * 1024 * 1024) $e[] = 'Ukuran foto maksimal 3 MB.';
        elseif (empty($cek['type'])) $e[] = 'Foto harus berformat JPG, PNG, atau WebP.';
    }
    if ($e) { ak_flash('galat', implode(' ', $e)); ak_panel_kembali('#tambah-produk'); }

    if (!empty($_FILES['foto']['name']) && (int) ($_FILES['foto']['error'] ?? 4) === 0) {
        require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php'; require_once ABSPATH . 'wp-admin/includes/media.php';
        $aid = media_handle_upload('foto', 0, [], ['test_form' => false, 'mimes' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']]);
        if (is_wp_error($aid)) { ak_flash('galat', 'Foto gagal diproses: ' . $aid->get_error_message()); ak_panel_kembali('#tambah-produk'); }
        $foto_id = (int) $aid;
    }
    if ($sku === '') { $n = 1; do { $sku = 'PRD-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT); } while (wc_get_product_id_by_sku($sku)); }

    $prod = new WC_Product_Simple();
    $prod->set_name($nama); $prod->set_status('publish'); $prod->set_sku($sku);
    $prod->set_regular_price($harga); if ($diskon !== '') $prod->set_sale_price($diskon);
    $prod->set_manage_stock(true); $prod->set_stock_quantity((int) $stok);
    ak_ukuran_pasang($prod, $ukuran);
    $prod->set_short_description($desk); $prod->set_description($desk);
    $prod->set_category_ids([(int) $term->term_id]);
    if ($foto_id) $prod->set_image_id($foto_id);
    $id = $prod->save();
    ak_flash('ok', 'Produk "' . $nama . '" ditambahkan (SKU ' . $sku . ', stok ' . (int) $stok . '). <a href="' . esc_url(get_permalink($id)) . '">Lihat di toko</a>.');
    ak_panel_kembali('#stok');
});


/* ---------- Pembantu foto (dipakai aksi ubah produk) ---------- */
function ak_foto_galat() {
    if (empty($_FILES['foto']['name']) || (int) ($_FILES['foto']['error'] ?? 4) === 4) return '';
    $f = $_FILES['foto'];
    $cek = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']);
    if ((int) $f['error'] !== 0) return 'Foto gagal diunggah. Coba lagi.';
    if ((int) $f['size'] > 3 * 1024 * 1024) return 'Ukuran foto maksimal 3 MB.';
    if (empty($cek['type'])) return 'Foto harus berformat JPG, PNG, atau WebP.';
    return '';
}
function ak_foto_simpan() {
    if (empty($_FILES['foto']['name']) || (int) ($_FILES['foto']['error'] ?? 4) !== 0) return 0;
    require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/image.php'; require_once ABSPATH . 'wp-admin/includes/media.php';
    return media_handle_upload('foto', 0, [], ['test_form' => false, 'mimes' => ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp']]);
}
function ak_kembali_ubah($id) { wp_safe_redirect(add_query_arg('ubah', (int) $id, ak_panel_url()) . '#ubah-produk'); exit; }

/* ---------- Aksi: ubah produk yang sudah ada ---------- */
add_action('admin_post_ak_produk_ubah', function () {
    $id = (int) ($_POST['id'] ?? 0);
    ak_periksa_akses('ak_ubah_' . $id);
    $prod = $id ? wc_get_product($id) : null;
    if (!$prod || $prod->get_type() !== 'simple') wp_die('Produk tidak ditemukan.', 'Tidak ditemukan', ['response' => 404]);
    $p = wp_unslash($_POST);
    $nama = trim(sanitize_text_field($p['nama'] ?? ''));
    $harga = preg_replace('/[^\d]/', '', (string) ($p['harga'] ?? ''));
    $diskon = preg_replace('/[^\d]/', '', (string) ($p['diskon'] ?? ''));
    $stok = trim((string) ($p['stok'] ?? ''));
    $kat = (int) ($p['kategori'] ?? 0);
    $sku = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($p['sku'] ?? '')));
    $status = ($p['status'] ?? 'publish') === 'draft' ? 'draft' : 'publish';
    $desk = sanitize_textarea_field($p['deskripsi'] ?? '');
    $e = [];
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) $e[] = 'Nama produk 3 sampai 120 karakter.';
    if ($harga === '' || (int) $harga < 1 || (int) $harga > 100000000) $e[] = 'Harga harus angka Rupiah antara 1 dan 100.000.000.';
    if ($diskon !== '' && (int) $diskon >= (int) $harga) $e[] = 'Harga diskon harus lebih kecil dari harga normal.';
    if (!preg_match('/^\d{1,6}$/', $stok)) $e[] = 'Stok harus bilangan bulat 0 sampai 999999.';
    $term = $kat ? get_term($kat, 'product_cat') : null;
    if (!$term || is_wp_error($term)) $e[] = 'Pilih kategori produk.';
    if ($sku === '') $e[] = 'SKU tidak boleh kosong.';
    elseif (($lain = wc_get_product_id_by_sku($sku)) && (int) $lain !== $id) $e[] = 'SKU ' . $sku . ' sudah dipakai produk lain.';
    $ukuran = ak_ukuran_dari_form($p, $e);
    if ($g = ak_foto_galat()) $e[] = $g;
    if ($e) { ak_flash('galat', implode(' ', $e)); ak_kembali_ubah($id); }

    $foto_baru = ak_foto_simpan();
    if (is_wp_error($foto_baru)) { ak_flash('galat', 'Foto gagal diproses: ' . $foto_baru->get_error_message()); ak_kembali_ubah($id); }

    $prod->set_name($nama); $prod->set_sku($sku); $prod->set_status($status);
    $prod->set_regular_price($harga); $prod->set_sale_price($diskon);
    $prod->set_manage_stock(true); $prod->set_stock_quantity((int) $stok);
    ak_ukuran_pasang($prod, $ukuran);
    $prod->set_short_description($desk); $prod->set_description($desk);
    $prod->set_category_ids([(int) $term->term_id]);
    if ((int) $foto_baru) $prod->set_image_id((int) $foto_baru);
    elseif (!empty($p['hapus_foto'])) $prod->set_image_id(0);
    $prod->save();
    ak_flash('ok', 'Produk "' . $nama . '" diperbarui' . ($status === 'draft' ? ' dan disembunyikan dari toko' : '') . '. ' . ($status === 'publish' ? '<a href="' . esc_url(get_permalink($id)) . '">Lihat di toko</a>.' : ''));
    ak_panel_kembali('#stok');
});

/* ---------- Aksi: hapus produk (dipindah ke sampah, masih bisa dipulihkan admin sistem) ---------- */
add_action('admin_post_ak_produk_hapus', function () {
    $id = (int) ($_POST['id'] ?? 0);
    ak_periksa_akses('ak_hapus_' . $id);
    $prod = $id ? wc_get_product($id) : null;
    if (!$prod) wp_die('Produk tidak ditemukan.', 'Tidak ditemukan', ['response' => 404]);
    if (empty($_POST['yakin'])) { ak_flash('galat', 'Centang kotak konfirmasi untuk menghapus produk.'); ak_kembali_ubah($id); }
    $nama = $prod->get_name();
    wp_trash_post($id);
    ak_flash('ok', 'Produk "' . $nama . '" dipindahkan ke sampah. Admin sistem dapat memulihkannya lewat wp-admin › Produk › Sampah.');
    ak_panel_kembali('#stok');
});

/* ---------- Halaman panel ---------- */
function ak_rp($n) { return 'Rp' . number_format((float) $n, 0, ',', '.'); }
add_shortcode('ak_panel_pengelola', function () {
    if (!function_exists('wc_get_products')) return '';
    $akun = esc_url(wc_get_page_permalink('myaccount'));
    if (!is_user_logged_in()) return '<div class="ak-panel ak-panel--kunci"><h2>Panel Pengelola</h2><p>Halaman ini khusus pengelola toko. Silakan masuk dengan akun pengelola.</p><a class="ak-daftar__btn" href="' . $akun . '">Masuk</a></div>';
    if (!current_user_can(AK_CAP)) return '<div class="ak-panel ak-panel--kunci"><h2>Akses ditolak</h2><p>Akun Anda tidak memiliki hak pengelola toko.</p><a class="ak-daftar__btn" href="' . $akun . '">Ke akun saya</a></div>';

    $flash = ak_flash_ambil();
    $notif = $flash ? '<div class="ak-panel__notif ak-panel__notif--' . esc_attr($flash['j']) . '" role="status">' . wp_kses($flash['t'], ['a' => ['href' => []]]) . '</div>' : '';

    $kategori = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false, 'exclude' => [(int) get_option('default_product_cat')]]);
    $opsi = '<option value="">Pilih kategori...</option>';
    foreach ((array) $kategori as $k) $opsi .= '<option value="' . (int) $k->term_id . '">' . esc_html($k->name) . '</option>';

    $baris = ''; $habis = 0; $tipis = 0; $total = 0;
    foreach (wc_get_products(['limit' => -1, 'status' => ['publish', 'draft', 'private'], 'orderby' => 'title', 'order' => 'ASC']) as $p) {
        if ($p->get_type() !== 'simple') continue;
        $total++;
        $kelola = $p->get_manage_stock(); $qty = $kelola ? (int) $p->get_stock_quantity() : null;
        if ($qty !== null && $qty <= 0) { $habis++; $kls = 'habis'; $label = 'Habis'; }
        elseif ($qty !== null && $qty <= 5) { $tipis++; $kls = 'tipis'; $label = $qty . ' (menipis)'; }
        elseif ($qty !== null) { $kls = 'ok'; $label = (string) $qty; }
        else { $kls = 'tanpa'; $label = 'Tidak dihitung'; }
        $cat = wp_strip_all_tags(wc_get_product_category_list($p->get_id(), ', '));
        $harga = $p->get_sale_price() !== '' ? '<s>' . ak_rp($p->get_regular_price()) . '</s> ' . ak_rp($p->get_sale_price()) : ak_rp($p->get_regular_price());
        $baris .= '<tr data-cari="' . esc_attr(strtolower($p->get_name() . ' ' . $p->get_sku() . ' ' . $cat)) . '"><td><strong>' . esc_html($p->get_name()) . '</strong><small>' . esc_html($p->get_sku() ?: 'tanpa SKU') . ($p->get_status() !== 'publish' ? ' &middot; ' . esc_html($p->get_status()) : '') . '</small></td>'
            . '<td>' . esc_html($cat) . '</td><td class="ak-panel__harga">' . $harga . '</td>'
            . '<td><span class="ak-stok ak-stok--' . $kls . '">' . esc_html($label) . '</span></td>'
            . '<td><a class="ak-panel__ubah" href="' . esc_url(add_query_arg('ubah', $p->get_id(), ak_panel_url())) . '#ubah-produk">Ubah</a></td></tr>';
    }
    $u = wp_get_current_user();
    $kunci = admin_url('admin-post.php');
    ob_start(); wp_nonce_field('ak_produk', 'ak_nonce'); $n2 = ob_get_clean();

    $id_ubah = isset($_GET['ubah']) ? (int) $_GET['ubah'] : 0;   // phpcs:ignore WordPress.Security.NonceVerification
    $kartu_ubah = '';
    if ($id_ubah && ($pu = wc_get_product($id_ubah)) && $pu->get_type() === 'simple') {
        $opsi_u = '';
        $kat_pu = $pu->get_category_ids();
        foreach ((array) $kategori as $k) $opsi_u .= '<option value="' . (int) $k->term_id . '"' . selected(in_array($k->term_id, $kat_pu, true), true, false) . '>' . esc_html($k->name) . '</option>';
        ob_start(); wp_nonce_field('ak_ubah_' . $id_ubah, 'ak_nonce'); $n3 = ob_get_clean();
        ob_start(); wp_nonce_field('ak_hapus_' . $id_ubah, 'ak_nonce'); $n4 = ob_get_clean();
        $foto_skrg = $pu->get_image_id() ? wp_get_attachment_image($pu->get_image_id(), [90, 90], false, ['class' => 'ak-panel__foto']) : '<span class="ak-panel__bantu">Belum ada foto (memakai ilustrasi bawaan).</span>';
        $desk_u = $pu->get_short_description() ?: $pu->get_description();
        $kartu_ubah = '<section id="ubah-produk" class="ak-panel__kartu ak-panel__kartu--ubah"><h3>Ubah produk</h3><p class="ak-panel__bantu">Mengubah: <strong>' . esc_html($pu->get_name()) . '</strong> (SKU ' . esc_html($pu->get_sku() ?: '-') . ')</p>'
            . '<form method="post" action="' . esc_url($kunci) . '" enctype="multipart/form-data" class="ak-panel__form"><input type="hidden" name="action" value="ak_produk_ubah"><input type="hidden" name="id" value="' . (int) $id_ubah . '">' . $n3
            . '<p class="lebar"><label for="ub_nama">Nama produk <abbr>*</abbr></label><input id="ub_nama" name="nama" type="text" maxlength="120" required value="' . esc_attr($pu->get_name()) . '"></p>'
            . '<p><label for="ub_kat">Kategori <abbr>*</abbr></label><select id="ub_kat" name="kategori" required>' . $opsi_u . '</select></p>'
            . '<p><label for="ub_sku">SKU <abbr>*</abbr></label><input id="ub_sku" name="sku" type="text" maxlength="30" required value="' . esc_attr($pu->get_sku()) . '"></p>'
            . '<p><label for="ub_harga">Harga (Rp) <abbr>*</abbr></label><input id="ub_harga" name="harga" type="text" inputmode="numeric" required value="' . esc_attr($pu->get_regular_price()) . '"></p>'
            . '<p><label for="ub_diskon">Harga diskon (Rp)</label><input id="ub_diskon" name="diskon" type="text" inputmode="numeric" placeholder="Kosongkan bila tidak diskon" value="' . esc_attr($pu->get_sale_price()) . '"></p>'
            . '<p><label for="ub_stok">Stok <abbr>*</abbr></label><input id="ub_stok" name="stok" type="number" min="0" max="999999" step="1" required value="' . esc_attr((string) (int) $pu->get_stock_quantity()) . '"></p>'
            . '<p><label for="ub_status">Status di toko</label><select id="ub_status" name="status"><option value="publish"' . selected($pu->get_status(), 'publish', false) . '>Tayang</option><option value="draft"' . selected($pu->get_status() !== 'publish', true, false) . '>Disembunyikan</option></select></p>'
            . ak_ukuran_input('ub', $pu)
            . '<p class="lebar"><label>Foto saat ini</label>' . $foto_skrg . '</p>'
            . '<p><label for="ub_foto">Ganti foto (JPG/PNG/WebP, maks 3 MB)</label><input id="ub_foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"></p>'
            . '<p><label class="ak-panel__cek"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label></p>'
            . '<p class="lebar"><label for="ub_desk">Deskripsi singkat</label><textarea id="ub_desk" name="deskripsi" rows="3" maxlength="600">' . esc_textarea($desk_u) . '</textarea></p>'
            . '<p class="lebar ak-panel__aksi"><button type="submit" class="ak-daftar__btn">Simpan perubahan</button> <a class="ak-panel__batal" href="' . esc_url(ak_panel_url()) . '#stok">Batal</a></p></form>'
            . '<form method="post" action="' . esc_url($kunci) . '" class="ak-panel__bahaya"><input type="hidden" name="action" value="ak_produk_hapus"><input type="hidden" name="id" value="' . (int) $id_ubah . '">' . $n4
            . '<h4>Hapus produk</h4><p class="ak-panel__bantu">Produk dipindahkan ke sampah dan hilang dari toko. Admin sistem masih dapat memulihkannya.</p>'
            . '<label class="ak-panel__cek"><input type="checkbox" name="yakin" value="1"> Saya yakin ingin menghapus produk ini</label> <button type="submit" class="ak-panel__hapus">Hapus produk</button></form></section>';
    } elseif ($id_ubah) {
        $kartu_ubah = '<div class="ak-panel__notif ak-panel__notif--galat">Produk yang ingin diubah tidak ditemukan.</div>';
    }

    return '<div class="ak-panel"><div class="ak-panel__kepala"><div><h2>Dashboard Toko</h2><p>Halo, <strong>' . esc_html($u->display_name) . '</strong>. Pantau penjualan, urus pesanan, dan kelola produk.</p></div></div>' . $notif . ak_tab_nav()
        . '<div class="ak-tab" data-tab="ringkasan">' . apply_filters('ak_panel_ringkasan', '') . '</div>'
        . '<div class="ak-tab" data-tab="pesanan">' . apply_filters('ak_panel_pesanan', '') . '</div>'
        . '<div class="ak-tab" data-tab="konten">' . apply_filters('ak_panel_konten', '') . '</div>'
        . '<div class="ak-tab" data-tab="pengaturan">' . apply_filters('ak_panel_pengaturan', '') . '</div>'
        . '<div class="ak-tab" data-tab="produk"><div class="ak-panel__ringkas"><span><b>' . $total . '</b> produk</span><span class="is-tipis"><b>' . $tipis . '</b> menipis</span><span class="is-habis"><b>' . $habis . '</b> habis</span></div>' . $kartu_ubah
        . '<section id="tambah-produk" class="ak-panel__kartu ak-panel__kartu--tambah"><h3>Tambah produk baru</h3>'
        . '<form method="post" action="' . esc_url($kunci) . '" enctype="multipart/form-data" class="ak-panel__form"><input type="hidden" name="action" value="ak_produk_tambah">' . $n2
        . '<p class="lebar"><label for="pr_nama">Nama produk <abbr>*</abbr></label><input id="pr_nama" name="nama" type="text" maxlength="120" required></p>'
        . '<p><label for="pr_kat">Kategori <abbr>*</abbr></label><select id="pr_kat" name="kategori" required>' . $opsi . '</select></p>'
        . '<p><label for="pr_sku">SKU (opsional)</label><input id="pr_sku" name="sku" type="text" maxlength="30" placeholder="Otomatis bila kosong"></p>'
        . '<p><label for="pr_harga">Harga (Rp) <abbr>*</abbr></label><input id="pr_harga" name="harga" type="text" inputmode="numeric" placeholder="Contoh: 95000" required></p>'
        . '<p><label for="pr_diskon">Harga diskon (Rp)</label><input id="pr_diskon" name="diskon" type="text" inputmode="numeric" placeholder="Kosongkan bila tidak diskon"></p>'
        . '<p><label for="pr_stok">Stok awal <abbr>*</abbr></label><input id="pr_stok" name="stok" type="number" min="0" max="999999" step="1" required></p>'
        . ak_ukuran_input('pr')
        . '<p><label for="pr_foto">Foto produk (JPG/PNG/WebP, maks 3 MB)</label><input id="pr_foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp"></p>'
        . '<p class="lebar"><label for="pr_desk">Deskripsi singkat</label><textarea id="pr_desk" name="deskripsi" rows="3" maxlength="600"></textarea></p>'
        . '<p class="lebar ak-panel__aksi"><button type="submit" class="ak-daftar__btn">Tambah produk</button> <button type="button" class="ak-panel__batal ak-panel__tutup">Batal</button></p></form></section>'
        . '<section id="stok" class="ak-panel__kartu" data-hal="produk" data-satuan="produk"><div class="ak-panel__judul"><h3>Daftar produk</h3><button type="button" class="ak-panel__baru" aria-controls="tambah-produk" aria-expanded="true">+ Tambah produk</button></div><p class="ak-panel__bantu">Klik <b>Ubah</b> untuk mengganti stok, harga, atau data produk lainnya.</p>'
        . '<input type="search" class="ak-panel__cari" placeholder="Cari produk, SKU, atau kategori..." aria-label="Cari produk">'
        . '<div class="ak-panel__tabel"><table><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>' . $baris . '</tbody></table></div>'
        . '<p class="ak-panel__kosong" hidden>Tidak ada produk yang cocok.</p>'
        . '<div class="ak-panel__hal"><span class="ak-panel__info" aria-live="polite"></span><nav aria-label="Halaman daftar produk"></nav></div></section>' . apply_filters('ak_panel_stoklog', '')
        . '</div></div>' . ak_tab_js()
        . '<script>(function(){
// setiap bagian ber-data-hal punya pagination sendiri, 10 baris per halaman
document.querySelectorAll("[data-hal]").forEach(function(w){
var PER=10,kunci=w.dataset.hal,satuan=w.dataset.satuan||"baris";
var semua=Array.prototype.slice.call(w.querySelectorAll("tbody tr")),nav=w.querySelector(".ak-panel__hal nav");
if(!nav)return;
var info=w.querySelector(".ak-panel__info"),kosong=w.querySelector(".ak-panel__kosong"),cari=w.querySelector(".ak-panel__cari");
var hal=parseInt(sessionStorage.getItem("akHal_"+kunci),10)||1;
if(cari)cari.value=sessionStorage.getItem("akCari_"+kunci)||"";
for(var i=0;i<semua.length;i++)if(semua[i].classList.contains("is-sorot"))hal=Math.floor(i/PER)+1;
function tombol(teks,ke,mati,aktif){var b=document.createElement("button");b.type="button";b.textContent=teks;b.disabled=mati;if(aktif){b.className="is-aktif";b.setAttribute("aria-current","page");}b.addEventListener("click",function(){hal=ke;gambar();});nav.appendChild(b);}
function gambar(){
var q=cari?cari.value.toLowerCase().trim():"";
var st=w.querySelector(".ak-saring__status"),d1=w.querySelector(".ak-saring__dari"),d2=w.querySelector(".ak-saring__ke");
var cocok=semua.filter(function(r){return (!q||(r.dataset.cari||"").indexOf(q)>-1)&&(!st||!st.value||r.dataset.status.indexOf(st.value)===0)&&(!d1||!d1.value||r.dataset.tgl>=d1.value)&&(!d2||!d2.value||r.dataset.tgl<=d2.value);});
var jml=Math.max(1,Math.ceil(cocok.length/PER));hal=Math.min(Math.max(1,hal),jml);
var awal=(hal-1)*PER,tampil=cocok.slice(awal,awal+PER);
semua.forEach(function(r){r.style.display=tampil.indexOf(r)>-1?"":"none";});
if(info)info.textContent=cocok.length?"Menampilkan "+(awal+1)+" sampai "+(awal+tampil.length)+" dari "+cocok.length+" "+satuan:"";
if(kosong)kosong.hidden=cocok.length>0;
nav.textContent="";
if(jml>1){tombol("Sebelumnya",hal-1,hal===1,false);for(var n=1;n<=jml;n++)tombol(String(n),n,false,n===hal);tombol("Berikutnya",hal+1,hal===jml,false);}
sessionStorage.setItem("akHal_"+kunci,hal);if(cari)sessionStorage.setItem("akCari_"+kunci,cari.value);
}
if(cari)cari.addEventListener("input",function(){hal=1;gambar();});
var sel=w.querySelector(".ak-saring__status");
if(sel){var ada={};semua.forEach(function(r){var s=(r.dataset.status||"").split(",")[0];if(s&&!ada[s]){ada[s]=1;var o=document.createElement("option");o.value=o.textContent=s;sel.appendChild(o);}});}
w.querySelectorAll(".ak-saring select,.ak-saring input[type=date]").forEach(function(e){e.addEventListener("change",function(){hal=1;gambar();});});
gambar();
});
})();</script>'
        . '<script>(function(){
var s=document.getElementById("tambah-produk"),b=document.querySelector(".ak-panel__baru");
if(!s||!b)return;
function atur(buka){s.hidden=!buka;b.setAttribute("aria-expanded",buka?"true":"false");if(buka){s.scrollIntoView({block:"start"});document.getElementById("pr_nama").focus({preventScroll:true});}}
b.addEventListener("click",function(){atur(s.hidden);});
s.querySelector(".ak-panel__tutup").addEventListener("click",function(){s.querySelector("form").reset();atur(false);b.focus();});
var g=document.querySelector(".ak-panel__notif--galat");
if(g){if(location.hash==="#tambah-produk")s.insertBefore(g,s.querySelector("form"));}
atur(location.hash==="#tambah-produk");
})();</script>';
});
