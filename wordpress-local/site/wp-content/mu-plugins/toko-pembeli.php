<?php
/**
 * Plugin Name: Toko - Layanan pembeli
 * Description: Pengingat bayar, batal dan retur oleh pembeli, harga grosir, bungkus kado, dan kabar stok tersedia.
 */
if (!defined('ABSPATH')) exit;

function ak_tombol_form($aksi, $o, $isi, $tanya = '') {
    return '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '"' . ($tanya ? ' data-tanya="' . esc_attr($tanya) . '" onsubmit="return confirm(this.dataset.tanya)"' : '') . ' class="ak-bayar__form"><input type="hidden" name="action" value="' . $aksi . '"><input type="hidden" name="pesanan" value="' . $o->get_id() . '"><input type="hidden" name="kunci" value="' . esc_attr($o->get_order_key()) . '">' . wp_nonce_field($aksi . '_' . $o->get_id(), 'ak_nonce', true, false) . $isi . '</form>';
}
function ak_pesanan_dari_form($aksi) {
    $o = wc_get_order((int) ($_POST['pesanan'] ?? 0));
    if (!$o || !ak_boleh_lihat($o, sanitize_text_field(wp_unslash($_POST['kunci'] ?? '')))) wp_die('Pesanan tidak ditemukan.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer($aksi . '_' . $o->get_id(), 'ak_nonce');
    return $o;
}
function ak_daftar_aksi($nama, $fungsi) { add_action('admin_post_' . $nama, $fungsi); add_action('admin_post_nopriv_' . $nama, $fungsi); }

/* ================= Pengingat bayar: sekali, 3 jam sebelum batas ================= */
const AK_INGAT_JAM = 3;
add_action('ak_cek_batas', function () {
    if (!function_exists('wc_get_orders')) return;
    foreach (wc_get_orders(['status' => ['on-hold', 'pending'], 'limit' => -1, 'type' => 'shop_order']) as $o) {
        $batas = (int) $o->get_meta('_ak_batas');
        if (!$batas || $o->get_meta('_ak_bukti') || $o->get_meta('_ak_diingatkan') || $batas < time() || $batas - time() > AK_INGAT_JAM * HOUR_IN_SECONDS) continue;
        $o->update_meta_data('_ak_diingatkan', time()); $o->save();
        wp_mail($o->get_billing_email(), '[' . get_bloginfo('name') . '] Pesanan #' . $o->get_order_number() . ' menunggu pembayaran',
            "Halo {$o->get_billing_first_name()},\n\nPesanan Anda sebesar " . ak_uang($o->get_total()) . ' akan batal otomatis pada ' . wp_date('j F Y H:i', $batas) . " WIB.\nBayar dan unggah bukti di sini:\n" . ak_bayar_url($o));
    }
});

/* ================= Batalkan sendiri (belum kirim bukti) ================= */
ak_daftar_aksi('ak_batal_saya', function () {
    $o = ak_pesanan_dari_form('ak_batal_saya');
    if (in_array($o->get_status(), ['on-hold', 'pending'], true) && !$o->get_meta('_ak_bukti')) $o->update_status('cancelled', 'Dibatalkan oleh pembeli.');
    wp_safe_redirect(ak_bayar_url($o)); exit;
});

/* ================= Retur / komplain ================= */
function ak_hari_retur() { return max(1, (int) get_option('ak_hari_retur', 2)); }
function ak_boleh_retur($o) {
    if ($o->get_status() !== 'completed' || $o->get_meta('_ak_retur')) return false;
    $s = $o->get_date_completed() ? $o->get_date_completed()->getTimestamp() : 0;
    return $s && time() < $s + ak_hari_retur() * DAY_IN_SECONDS;
}
ak_daftar_aksi('ak_retur', function () {
    $o = ak_pesanan_dari_form('ak_retur');
    $gagal = function ($g) use ($o) { wp_safe_redirect(ak_bayar_url($o, ['galat' => $g])); exit; };
    if (!ak_boleh_retur($o)) $gagal('status');
    $alasan = trim(sanitize_textarea_field(wp_unslash($_POST['alasan'] ?? '')));
    if (mb_strlen($alasan) < 10 || mb_strlen($alasan) > 600) $gagal('alasan');
    $f = $_FILES['foto'] ?? null; $foto = '';
    if (!$f || (int) $f['error'] !== 0 || !is_uploaded_file($f['tmp_name']) || (int) $f['size'] > 3 * 1024 * 1024) $gagal('foto');
    $uk = @getimagesize($f['tmp_name']);
    if (!$uk || !in_array($uk['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) $gagal('foto');
    wp_mkdir_p(AK_BUKTI_DIR); $foto = bin2hex(random_bytes(16)) . '.php';
    file_put_contents(AK_BUKTI_DIR . '/' . $foto, "<?php exit; ?>\n" . base64_encode(file_get_contents($f['tmp_name'])));
    $o->update_meta_data('_ak_retur', ['status' => 'diajukan', 'alasan' => $alasan, 'foto' => $foto, 'tipe' => $uk['mime'], 'waktu' => time()]);
    $o->add_order_note('Pembeli mengajukan retur.'); $o->save();
    wp_mail(ak_email_admin(), '[' . get_bloginfo('name') . '] Pengajuan retur pesanan #' . $o->get_order_number(), "Alasan:\n$alasan\n\nPeriksa di:\n" . add_query_arg('pesanan', $o->get_id(), home_url('/pengelola/')));
    wp_safe_redirect(ak_bayar_url($o)); exit;
});
add_action('admin_post_ak_retur_foto', function () {
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    $o = wc_get_order((int) ($_GET['pesanan'] ?? 0)); $r = $o ? $o->get_meta('_ak_retur') : null;
    if (!$r || !is_readable($f = AK_BUKTI_DIR . '/' . basename($r['foto']))) wp_die('Foto tidak ditemukan.', 'Tidak ditemukan', ['response' => 404]);
    $isi = file_get_contents($f); nocache_headers(); header('Content-Type: ' . $r['tipe']); header('X-Content-Type-Options: nosniff');
    echo base64_decode(substr($isi, strpos($isi, "\n") + 1)); exit;
});
/* Keputusan pengelola. Disetujui = lanjut Refund setelah barang dan dana diurus. */
add_action('admin_post_ak_retur_putus', function () {
    $id = (int) ($_POST['pesanan'] ?? 0);
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_retur_' . $id, 'ak_nonce');
    $o = wc_get_order($id); $r = $o ? $o->get_meta('_ak_retur') : null; $p = ($_POST['putus'] ?? '') === 'setuju' ? 'disetujui' : 'ditolak';
    if ($r && $r['status'] === 'diajukan') {
        $catatan = trim(sanitize_text_field(wp_unslash($_POST['catatan'] ?? '')));
        $r['status'] = $p; $r['catatan'] = $catatan; $o->update_meta_data('_ak_retur', $r); $o->add_order_note('Retur ' . $p . '. ' . $catatan); $o->save();
        wp_mail($o->get_billing_email(), '[' . get_bloginfo('name') . "] Retur pesanan #$id $p", "Halo {$o->get_billing_first_name()},\n\nPengajuan retur Anda $p." . ($catatan ? "\nCatatan: $catatan" : '') . ($p === 'disetujui' ? "\nKami akan menghubungi Anda untuk pengembalian barang dan dana." : '') . "\n\n" . ak_bayar_url($o));
        ak_flash('ok', 'Retur pesanan #' . $id . ' ' . $p . '.');
    }
    wp_safe_redirect(home_url('/pengelola/') . '#pesanan'); exit;
});

/* Bagian retur di dashboard */
add_filter('ak_panel_pesanan', function ($h) {
    $baris = ''; $post = esc_url(admin_url('admin-post.php'));
    foreach (wc_get_orders(['status' => ['completed', 'refunded'], 'limit' => -1, 'type' => 'shop_order']) as $o) {
        $r = $o->get_meta('_ak_retur'); if (!$r || $o->get_status() === 'refunded' || $r['status'] === 'ditolak') continue;
        $id = $o->get_id();
        $aksi = '<a class="ak-panel__ubah" target="_blank" href="' . esc_url(add_query_arg(['action' => 'ak_retur_foto', 'pesanan' => $id], admin_url('admin-post.php'))) . '">Lihat foto</a>';
        $aksi .= $r['status'] === 'diajukan'
            ? '<form method="post" action="' . $post . '"><input type="hidden" name="action" value="ak_retur_putus"><input type="hidden" name="pesanan" value="' . $id . '">' . wp_nonce_field('ak_retur_' . $id, 'ak_nonce', true, false) . '<input type="text" name="catatan" maxlength="200" placeholder="Catatan untuk pembeli" aria-label="Catatan retur ' . $id . '"><button class="ak-pesanan__btn ak-pesanan__btn--terima" name="putus" value="setuju">Setujui</button> <button class="ak-pesanan__btn ak-pesanan__btn--tolak" name="putus" value="tolak">Tolak</button></form>'
            : ak_tombol_refund($o);
        $baris .= '<tr><td><strong>#' . $id . ' ' . esc_html($o->get_formatted_billing_full_name()) . '</strong><small>' . esc_html($r['alasan']) . '</small></td><td>' . esc_html(ak_uang($o->get_total())) . '</td><td>' . ($r['status'] === 'diajukan' ? 'Menunggu keputusan' : 'Disetujui, belum refund') . '</td><td><div class="ak-pesanan__aksi">' . $aksi . '</div></td></tr>';
    }
    return ($baris ? '<section class="ak-panel__kartu ak-panel__kartu--tambah"><h3>Pengajuan retur</h3><div class="ak-panel__tabel"><table><tbody>' . $baris . '</tbody></table></div></section>' : '') . $h;
}, 20);

/* Tombol batal dan retur di halaman status */
add_filter('do_shortcode_tag', function ($keluaran, $tag) {
    if ($tag !== 'ak_bayar') return $keluaran;
    $o = wc_get_order((int) ($_GET['pesanan'] ?? 0));                                  // phpcs:ignore WordPress.Security.NonceVerification
    if (!$o || !ak_boleh_lihat($o, sanitize_text_field(wp_unslash($_GET['kunci'] ?? ''))) || (function_exists('ak_staf') && ak_staf())) return $keluaran;
    $t = ''; $g = sanitize_key($_GET['galat'] ?? '');                                   // phpcs:ignore WordPress.Security.NonceVerification
    $pesan = ['alasan' => 'Jelaskan alasannya, 10 sampai 600 huruf.', 'foto' => 'Sertakan foto JPG, PNG, atau WebP maksimal 3 MB.'];
    if (isset($pesan[$g])) $t .= '<div class="ak-panel__notif ak-panel__notif--galat" role="alert">' . $pesan[$g] . '</div>';
    if (in_array($o->get_status(), ['on-hold', 'pending'], true) && !$o->get_meta('_ak_bukti'))
        $t .= ak_tombol_form('ak_batal_saya', $o, '<button type="submit" class="ak-bayar__batal">Batalkan pesanan ini</button>', 'Batalkan pesanan #' . $o->get_order_number() . '?');
    $r = $o->get_meta('_ak_retur');
    if ($r) $t .= '<div class="ak-bayar__ringkas"><strong>Retur ' . esc_html($r['status']) . '</strong><br>' . esc_html($r['alasan']) . (!empty($r['catatan']) ? '<br><em>Catatan toko: ' . esc_html($r['catatan']) . '</em>' : '') . '</div>';
    elseif (ak_boleh_retur($o))
        $t .= '<details class="ak-bayar__ulang"><summary>Barang rusak atau tidak sesuai? Ajukan retur (paling lambat ' . ak_hari_retur() . ' hari sejak sampai)</summary>' . ak_tombol_form('ak_retur', $o, '<label for="rt_al">Alasan</label><textarea id="rt_al" name="alasan" rows="3" minlength="10" maxlength="600" required></textarea><label for="rt_foto">Foto barang</label><input id="rt_foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required><button type="submit" class="ak-daftar__btn">Kirim pengajuan</button>') . '</details>';
    return $t ? '<div class="ak-bayar-wrap">' . $keluaran . '<div class="ak-bayar">' . $t . '</div></div>' : $keluaran;
}, 10, 2);

/* ================= Harga grosir: per produk, menurut jumlah ================= */
function ak_grosir() {   // "12:5,50:10" = mulai 12 potong 5%, mulai 50 potong 10%
    $h = [];
    foreach (explode(',', (string) get_option('ak_grosir', '12:5,50:10')) as $x)
        if (preg_match('/^\s*(\d{1,3}):(\d{1,2})\s*$/', $x, $m) && $m[1] > 1 && $m[2] > 0 && $m[2] <= 50) $h[(int) $m[1]] = (int) $m[2];
    ksort($h); return $h;
}
add_action('woocommerce_before_calculate_totals', function ($cart) {
    foreach ($cart->get_cart() as $item) {
        $asli = wc_get_product($item['data']->get_id()); if (!$asli) continue;
        $persen = 0; foreach (ak_grosir() as $min => $p) if ($item['quantity'] >= $min) $persen = $p;
        $item['data']->set_price($persen ? round((float) $asli->get_price() * (100 - $persen) / 100) : $asli->get_price());
    }
}, 20);
add_filter('woocommerce_get_item_data', function ($d, $item) {
    $persen = 0; foreach (ak_grosir() as $min => $p) if ($item['quantity'] >= $min) $persen = $p;
    if ($persen) $d[] = ['key' => 'Harga grosir', 'value' => 'potongan ' . $persen . '%'];
    return $d;
}, 10, 2);
function ak_teks_grosir() { $t = []; foreach (ak_grosir() as $min => $p) $t[] = 'beli ' . $min . ' atau lebih, potong ' . $p . '%'; return implode('; ', $t); }
add_action('woocommerce_single_product_summary', function () { if (ak_grosir()) echo '<p class="ak-grosir"><strong>Harga grosir:</strong> ' . esc_html(ak_teks_grosir()) . '.</p>'; }, 25);
add_shortcode('ak_grosir', function () { return esc_html(ak_teks_grosir()); });

/* ================= Bungkus kado dan kartu ucapan ================= */
function ak_kado_biaya() { return max(0, (int) get_option('ak_kado_biaya', 5000)); }
function ak_kado_aktif() { return get_option('ak_kado_aktif', 'yes') === 'yes'; }
function ak_kado_dipilih() {
    if (isset($_POST['post_data'])) { parse_str(wp_unslash($_POST['post_data']), $d); return !empty($d['ak_kado']); }   // phpcs:ignore
    return !empty($_POST['ak_kado']);                                                                                  // phpcs:ignore WordPress.Security.NonceVerification
}
add_action('woocommerce_after_order_notes', function () {
    if (!ak_kado_aktif()) return;
    echo '<div class="ak-kado"><p class="form-row form-row-wide update_totals_on_change"><label><input type="checkbox" name="ak_kado" value="1" class="input-checkbox"> Bungkus sebagai kado' . (ak_kado_biaya() ? ' (+' . ak_uang(ak_kado_biaya()) . ')' : ' (gratis)') . '</label></p>'
        . '<p class="form-row form-row-wide"><label for="ak_kartu">Tulisan kartu ucapan (opsional, maks 200 huruf)</label><textarea id="ak_kartu" name="ak_kartu" rows="2" maxlength="200" class="input-text"></textarea></p></div>';
});
add_action('woocommerce_cart_calculate_fees', function ($cart) { if (ak_kado_aktif() && ak_kado_biaya() && ak_kado_dipilih()) $cart->add_fee('Bungkus kado', ak_kado_biaya()); });
add_action('woocommerce_checkout_create_order', function ($o) {
    if (!ak_kado_aktif()) return;
    $kartu = mb_substr(trim(sanitize_textarea_field(wp_unslash($_POST['ak_kartu'] ?? ''))), 0, 200);   // phpcs:ignore WordPress.Security.NonceVerification
    if (ak_kado_dipilih() || $kartu !== '') $o->update_meta_data('_ak_kado', ['bungkus' => ak_kado_dipilih(), 'kartu' => $kartu]);
});
function ak_kado_teks($o) {
    $k = $o->get_meta('_ak_kado'); if (!$k) return '';
    return trim(($k['bungkus'] ? 'Bungkus kado. ' : '') . ($k['kartu'] !== '' ? 'Kartu: "' . $k['kartu'] . '"' : ''));
}
add_action('woocommerce_email_after_order_table', function ($o) { if ($t = ak_kado_teks($o)) echo '<p>' . esc_html($t) . '</p>'; });
add_action('woocommerce_order_details_after_order_table', function ($o) { if ($t = ak_kado_teks($o)) echo '<p class="ak-bayar__ringkas">' . esc_html($t) . '</p>'; });

/* ================= Kabari saya kalau stok ada ================= */
add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!$product || $product->is_in_stock() || (function_exists('ak_staf') && ak_staf())) return;
    $sudah = isset($_GET['dikabari']);                                                              // phpcs:ignore WordPress.Security.NonceVerification
    if ($sudah) { echo '<p class="ak-kabari" role="status">Permintaan dicatat. Kami kirim email saat stok tersedia.</p>'; return; }
    echo '<form class="ak-kabari" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="ak_kabari"><input type="hidden" name="produk" value="' . $product->get_id() . '">'
        . '<label for="kb_email">Stok habis. Tinggalkan email untuk diberi kabar:</label><input id="kb_email" type="email" name="email" required value="' . esc_attr(wp_get_current_user()->user_email) . '"><input type="text" name="ak_website" class="ak-daftar__jebakan" tabindex="-1" autocomplete="off"><button type="submit" class="ak-daftar__btn">Kabari saya</button></form>';
}, 31);
ak_daftar_aksi('ak_kabari', function () {
    $p = wc_get_product((int) ($_POST['produk'] ?? 0)); $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));   // phpcs:ignore WordPress.Security.NonceVerification
    if (!$p || $p->get_status() !== 'publish' || !is_email($email) || !empty($_POST['ak_website'])) { wp_safe_redirect(home_url('/shop/')); exit; }
    if (!$p->is_in_stock() && ak_hitung('kabari|' . ak_ip()) < 5) {
        $d = (array) get_post_meta($p->get_id(), '_ak_kabari', true); $d = array_filter($d);
        if (!in_array($email, $d, true) && count($d) < 200) { $d[] = $email; update_post_meta($p->get_id(), '_ak_kabari', $d); ak_catat('kabari|' . ak_ip(), HOUR_IN_SECONDS); }
    }
    wp_safe_redirect(add_query_arg('dikabari', 1, get_permalink($p->get_id()))); exit;
});
function ak_kirim_kabar($p) {
    if (!$p || (int) $p->get_stock_quantity() <= 0) return;
    $d = array_filter((array) get_post_meta($p->get_id(), '_ak_kabari', true)); if (!$d) return;
    delete_post_meta($p->get_id(), '_ak_kabari');
    foreach ($d as $email) wp_mail($email, '[' . get_bloginfo('name') . '] ' . $p->get_name() . ' tersedia lagi', 'Produk yang Anda tunggu sudah ada stoknya: ' . $p->get_name() . "\n" . get_permalink($p->get_id()));
}
add_action('woocommerce_product_set_stock', 'ak_kirim_kabar', 20);
