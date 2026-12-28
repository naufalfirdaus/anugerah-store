<?php
/**
 * Plugin Name: Toko - Konten dan statistik
 * Description: Banner beranda dan renungan diubah dari dashboard, serta statistik produk dilihat, dimasukkan keranjang, dan terjual.
 *              Statistik hanya angka harian per produk: tanpa cookie, tanpa alamat IP.
 */
if (!defined('ABSPATH')) exit;

/* ================= Banner beranda ================= */
function ak_diskon_maks() {
    $m = 0;
    foreach (wc_get_product_ids_on_sale() as $id) { $p = wc_get_product($id); if ($p && $p->get_regular_price() > 0 && $p->get_sale_price() !== '') $m = max($m, (int) floor((1 - $p->get_sale_price() / $p->get_regular_price()) * 100)); }
    return $m;
}
function ak_banner_bawaan() {
    return [
        ['judul' => 'Perlengkapan rohani', 'teks' => 'Alkitab, buku renungan, perhiasan, merchandise, dan paket hadiah untuk keluarga Kristen.', 'catatan' => '', 'tombol' => 'Belanja sekarang', 'url' => '/shop/'],
        ['judul' => 'Paket hadiah', 'teks' => 'Untuk baptis, ulang tahun, dan pernikahan. Isi paket sudah dipilihkan dan dikemas dalam satu kotak.', 'catatan' => '', 'tombol' => 'Lihat paket hadiah', 'url' => '/product-category/paket-hadiah/'],
        ['judul' => 'Sedang diskon', 'teks' => 'Pilihan Alkitab, perhiasan, dan merchandise dengan potongan harga hingga {diskon}%.', 'catatan' => '', 'tombol' => 'Lihat diskon', 'url' => '#sedang-diskon'],
    ];
}
function ak_banner() { $s = (array) get_option('ak_banner', []); $b = ak_banner_bawaan(); foreach ($b as $i => &$x) if (!empty($s[$i])) $x = $s[$i] + $x; return $b; }
add_filter('the_content', function ($isi) {
    if (!is_front_page() || is_admin()) return $isi;
    $bagian = preg_split('/(?=<div class="wp-block-column[^"]*ak-banner__text)/', $isi);
    foreach (ak_banner() as $i => $b) {
        $n = $i + 1; if (!isset($bagian[$n])) break;
        [$teks, $sisa] = array_pad(preg_split('/(?=<div class="wp-block-column[^"]*ak-banner__art)/', $bagian[$n], 2), 2, '');
        $ganti = function ($pola, $nilai) use (&$teks) { $teks = preg_replace_callback($pola, fn($m) => $m[1] . $nilai . $m[2], $teks, 1); };
        $ganti('#(<h2[^>]*>).*?(</h2>)#s', esc_html($b['judul']));
        $ganti('#(<p class="ak-lead[^"]*">).*?(</p>)#s', esc_html(str_replace('{diskon}', ak_diskon_maks(), $b['teks'])));
        $teks = preg_replace('#<p[^>]*><span class="ak-hl">.*?</span></p>#s', $b['catatan'] !== '' ? '<p><span class="ak-hl">' . esc_html($b['catatan']) . '</span></p>' : '', $teks, 1);
        if ($b['catatan'] !== '' && strpos($teks, 'ak-hl') === false) $teks = preg_replace('#(<p class="ak-lead[^"]*">.*?</p>)#s', '$1<p><span class="ak-hl">' . esc_html($b['catatan']) . '</span></p>', $teks, 1);
        $teks = preg_replace_callback('#(<a class="wp-block-button__link[^"]*" href=")[^"]*("[^>]*>).*?(</a>)#s', fn($m) => $m[1] . esc_url($b['url']) . $m[2] . esc_html($b['tombol']) . $m[3], $teks, 1);
        $bagian[$n] = $teks . $sisa;
    }
    return implode('', $bagian);
}, 20);

/* ================= Renungan milik toko ================= */
function ak_renungan_toko($ts) { $d = (array) get_option('ak_renungan_toko', []); return $d[wp_date('Y-m-d', $ts)] ?? null; }
function ak_renungan_tanya($ts) {
    $t = ['Apa yang hendak Anda syukuri hari ini?', 'Siapa yang perlu Anda doakan hari ini?', 'Bagian mana dari bacaan ini yang paling menegur Anda?', 'Satu tindakan kasih apa yang bisa Anda lakukan hari ini?', 'Kekhawatiran apa yang ingin Anda serahkan dalam doa?', 'Kepada siapa Anda perlu mengampuni atau meminta maaf?', 'Janji apa dalam bacaan ini yang ingin Anda ingat sepanjang minggu?'];
    return $t[(int) wp_date('z', $ts) % count($t)];
}

add_action('admin_post_ak_konten', function () {
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_konten', 'ak_nonce');
    $p = wp_unslash($_POST);
    if (($p['bagian'] ?? '') === 'banner') {
        $simpan = [];
        foreach (ak_banner_bawaan() as $i => $x) {
            $v = (array) ($p['banner'][$i] ?? []);
            foreach (array_keys($x) as $k) $simpan[$i][$k] = $k === 'url' ? esc_url_raw($v[$k] ?? '') : sanitize_text_field($v[$k] ?? '');
            if ($simpan[$i]['judul'] === '' || $simpan[$i]['tombol'] === '' || $simpan[$i]['url'] === '') { ak_flash('galat', 'Judul, tombol, dan tautan banner wajib diisi.'); wp_safe_redirect(home_url('/pengelola/') . '#konten'); exit; }
        }
        update_option('ak_banner', $simpan); ak_flash('ok', 'Banner beranda disimpan.');
    } else {
        $tgl = sanitize_text_field($p['tanggal'] ?? ''); $judul = sanitize_text_field($p['judul'] ?? ''); $isi = sanitize_textarea_field($p['isi'] ?? '');
        $d = (array) get_option('ak_renungan_toko', []);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) ak_flash('galat', 'Pilih tanggal.');
        elseif ($judul === '' && $isi === '') { unset($d[$tgl]); ak_flash('ok', 'Renungan tanggal itu dihapus.'); }
        else { $d[$tgl] = ['judul' => $judul, 'isi' => mb_substr($isi, 0, 3000)]; ak_flash('ok', 'Renungan disimpan.'); }
        krsort($d); update_option('ak_renungan_toko', array_slice($d, 0, 400, true), false);
    }
    wp_safe_redirect(home_url('/pengelola/') . '#konten'); exit;
});
add_filter('ak_panel_konten', function () {
    $post = esc_url(admin_url('admin-post.php'));
    $kepala = fn($b) => '<input type="hidden" name="action" value="ak_konten"><input type="hidden" name="bagian" value="' . $b . '">' . wp_nonce_field('ak_konten', 'ak_nonce', true, false);
    $h = '<section class="ak-panel__kartu"><h3>Banner beranda</h3><p class="ak-panel__bantu">Tulis <code>{diskon}</code> untuk persen diskon terbesar yang sedang berlaku.</p><form method="post" action="' . $post . '" class="ak-panel__form">' . $kepala('banner');
    foreach (ak_banner() as $i => $b) {
        $h .= '<p class="lebar"><strong>Banner ' . ($i + 1) . '</strong></p>';
        foreach (['judul' => 'Judul', 'tombol' => 'Tulisan tombol', 'teks' => 'Teks', 'catatan' => 'Catatan tersorot (opsional)', 'url' => 'Tautan tombol'] as $k => $l)
            $h .= '<p' . ($k === 'teks' ? ' class="lebar"' : '') . '><label for="bn' . $i . $k . '">' . $l . '</label><input id="bn' . $i . $k . '" type="text" name="banner[' . $i . '][' . $k . ']" maxlength="200" value="' . esc_attr($b[$k]) . '"></p>';
    }
    $h .= '<p class="lebar"><button type="submit" class="ak-daftar__btn">Simpan banner</button></p></form></section>';
    $hari = wp_date('Y-m-d'); $skrg = ak_renungan_toko(time()) ?: ['judul' => '', 'isi' => ''];
    $daftar = ''; foreach (array_slice((array) get_option('ak_renungan_toko', []), 0, 10, true) as $t => $x) $daftar .= '<li>' . esc_html($t . ': ' . $x['judul']) . '</li>';
    return $h . '<section class="ak-panel__kartu"><h3>Renungan harian</h3><p class="ak-panel__bantu">Tulisan Anda sendiri untuk satu tanggal. Tanggal tanpa tulisan menampilkan bacaan dan satu pertanyaan renungan. Kosongkan judul dan isi untuk menghapus.</p><form method="post" action="' . $post . '" class="ak-panel__form">' . $kepala('renungan')
        . '<p><label for="rn_t">Tanggal</label><input id="rn_t" type="date" name="tanggal" value="' . $hari . '" required></p><p><label for="rn_j">Judul</label><input id="rn_j" type="text" name="judul" maxlength="120" value="' . esc_attr($skrg['judul']) . '"></p>'
        . '<p class="lebar"><label for="rn_i">Isi renungan</label><textarea id="rn_i" name="isi" rows="6" maxlength="3000">' . esc_textarea($skrg['isi']) . '</textarea></p><p class="lebar"><button type="submit" class="ak-daftar__btn">Simpan renungan</button></p></form>' . ($daftar ? '<ul>' . $daftar . '</ul>' : '') . '</section>';
});

/* ================= Statistik ================= */
function ak_stat_tabel() { global $wpdb; return $wpdb->prefix . 'ak_statistik'; }
add_action('init', function () {
    if ((int) get_option('ak_stat_versi') >= 1) return;
    global $wpdb; require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . ak_stat_tabel() . " (
  tanggal date NOT NULL,
  produk bigint(20) unsigned NOT NULL,
  lihat int(11) NOT NULL DEFAULT 0,
  keranjang int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY  (tanggal,produk)
) " . $wpdb->get_charset_collate() . ';');
    update_option('ak_stat_versi', 1);
}, 20);
function ak_stat_tambah($produk, $kolom, $n = 1) {
    global $wpdb;
    if ((function_exists('ak_staf') && ak_staf()) || preg_match('/bot|crawl|spider|slurp|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) return;
    if (!in_array($kolom, ['lihat', 'keranjang'], true)) return;
    $t = ak_stat_tabel(); $hari = wp_date('Y-m-d');
    $ubah = fn() => $wpdb->query($wpdb->prepare("UPDATE $t SET $kolom = $kolom + %d WHERE tanggal = %s AND produk = %d", $n, $hari, $produk));
    if (!$ubah() && !$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $t (tanggal, produk, $kolom) VALUES (%s, %d, %d)", $hari, $produk, $n))) $ubah();
}
add_action('template_redirect', function () { if (function_exists('is_product') && is_product()) ak_stat_tambah(get_queried_object_id(), 'lihat'); }, 50);
add_action('woocommerce_add_to_cart', function ($k, $pid, $qty) { if (empty($GLOBALS['ak_kembalikan'])) ak_stat_tambah($pid, 'keranjang'); }, 10, 3);

add_filter('ak_panel_ringkasan', function ($h) {
    global $wpdb; $data = [];
    foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT produk, SUM(lihat) l, SUM(keranjang) k FROM ' . ak_stat_tabel() . ' WHERE tanggal >= %s GROUP BY produk', wp_date('Y-m-d', time() - 29 * DAY_IN_SECONDS))) as $r) $data[(int) $r->produk] = [(int) $r->l, (int) $r->k, 0];
    foreach (wc_get_orders(['status' => ['processing', 'completed'], 'type' => 'shop_order', 'limit' => -1, 'date_created' => '>' . (time() - 30 * DAY_IN_SECONDS)]) as $o)
        foreach ($o->get_items() as $it) { $id = $it->get_product_id(); $data[$id] = $data[$id] ?? [0, 0, 0]; $data[$id][2] += $it->get_quantity(); }
    uasort($data, fn($a, $b) => $b[0] <=> $a[0]);
    $baris = ''; foreach ($data as $id => [$l, $k, $j]) if ($nama = get_the_title($id)) $baris .= '<tr><td>' . esc_html($nama) . '</td><td>' . $l . '</td><td>' . $k . '</td><td>' . $j . '</td></tr>';
    return $h . '<section class="ak-panel__kartu" data-hal="minat" data-satuan="produk"><h3>Dilihat dibanding terjual, 30 hari</h3><p class="ak-panel__bantu">Jumlah halaman produk dibuka, barang dimasukkan ke keranjang, dan barang terjual. Kunjungan staf tidak dihitung.</p>'
        . ($baris ? '<div class="ak-panel__tabel"><table><thead><tr><th>Produk</th><th>Dilihat</th><th>Ke keranjang</th><th>Terjual</th></tr></thead><tbody>' . $baris . '</tbody></table></div><div class="ak-panel__hal"><span class="ak-panel__info" aria-live="polite"></span><nav aria-label="Halaman statistik"></nav></div>' : '<p>Belum ada data.</p>') . '</section>';
}, 20);
