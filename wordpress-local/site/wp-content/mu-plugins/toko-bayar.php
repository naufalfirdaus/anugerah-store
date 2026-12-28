<?php
/**
 * Plugin Name: Toko - Pembayaran
 * Description: Halaman status pembayaran (/bayar/), unggah bukti transfer, verifikasi di panel pengelola,
 *              dan pembatalan otomatis (stok kembali) bila 12 jam tidak dibayar.
 *              Stok dikurangi WooCommerce saat pesanan dibuat, dan dikembalikan saat pesanan dibatalkan.
 */
if (!defined('ABSPATH')) exit;

const AK_BATAS_JAM = 12;
const AK_BUKTI_DIR = WP_CONTENT_DIR . '/bukti-transfer';

function ak_bayar_url($o, $tambah = []) { return add_query_arg(['pesanan' => $o->get_id(), 'kunci' => $o->get_order_key()] + $tambah, home_url('/bayar/')); }
function ak_uang($n) { return 'Rp' . number_format((float) $n, 0, ',', '.'); }
function ak_wa_admin() { return preg_replace('/\D/', '', (string) get_option('ak_wa')); }

/* ---------- Batas waktu ---------- */
function ak_pasang_batas($o) { if ($o && !$o->get_meta('_ak_batas')) { $o->update_meta_data('_ak_batas', time() + AK_BATAS_JAM * HOUR_IN_SECONDS); $o->save(); } }
add_action('woocommerce_checkout_order_created', 'ak_pasang_batas');
// cadangan untuk jalur pemesanan lain dari sisi pembeli (bukan pesanan yang dibuat admin di wp-admin)
add_action('woocommerce_order_status_on-hold', function ($id, $o) { if (!is_admin()) ak_pasang_batas($o); }, 10, 2);
add_filter('woocommerce_get_checkout_order_received_url', function ($url, $o) { return $o->get_payment_method() === 'bacs' ? ak_bayar_url($o) : $url; }, 20, 2);

/* Hanya pesanan yang punya batas waktu (dibuat sejak fitur ini ada) dan belum mengirim bukti */
function ak_batalkan_kedaluwarsa() {
    if (!function_exists('wc_get_orders')) return;
    foreach (wc_get_orders(['status' => ['on-hold', 'pending'], 'limit' => -1, 'type' => 'shop_order']) as $o) {
        $batas = (int) $o->get_meta('_ak_batas');
        if ($batas && $batas < time() && !$o->get_meta('_ak_bukti'))
            $o->update_status('cancelled', 'Batal otomatis: tidak dibayar dalam ' . AK_BATAS_JAM . ' jam. Stok dikembalikan.');
    }
}
add_action('ak_cek_batas', 'ak_batalkan_kedaluwarsa');
add_action('init', function () {
    if (!wp_next_scheduled('ak_cek_batas')) wp_schedule_event(time() + 60, 'hourly', 'ak_cek_batas');
    // cadangan bila penjadwal WordPress tidak jalan (mis. server lokal): dicek paling sering sekali semenit saat ada pengunjung
    if (!get_transient('ak_cek_batas') && !wp_doing_ajax()) { set_transient('ak_cek_batas', 1, 60); do_action('ak_cek_batas'); }
}, 30);

/* ---------- Berkas bukti: disimpan sebagai .php yang langsung exit, jadi tidak bisa dibuka lewat alamat web ---------- */
function ak_bukti_baca($o) {
    $b = $o->get_meta('_ak_bukti');
    if (!$b || !is_readable($f = AK_BUKTI_DIR . '/' . basename($b['berkas']))) return null;
    $isi = file_get_contents($f);
    return ['tipe' => $b['tipe'], 'data' => base64_decode(substr($isi, strpos($isi, "\n") + 1))];
}
function ak_bukti_hapus($o) {
    $b = $o->get_meta('_ak_bukti');
    if ($b) @unlink(AK_BUKTI_DIR . '/' . basename($b['berkas']));
    $o->delete_meta_data('_ak_bukti');
}
function ak_boleh_lihat($o, $kunci) {
    if (current_user_can('kelola_toko_depan')) return true;
    if (!hash_equals($o->get_order_key(), (string) $kunci)) return false;
    return !$o->get_customer_id() || $o->get_customer_id() === get_current_user_id();
}

/* ---------- Unggah bukti ---------- */
function ak_unggah_bukti() {
    $o = wc_get_order((int) ($_POST['pesanan'] ?? 0));
    $kunci = sanitize_text_field(wp_unslash($_POST['kunci'] ?? ''));
    if (!$o || !ak_boleh_lihat($o, $kunci)) wp_die('Pesanan tidak ditemukan.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_bukti_' . $o->get_id(), 'ak_nonce');
    $gagal = function ($t) use ($o) { wp_safe_redirect(ak_bayar_url($o, ['galat' => $t])); exit; };
    if (!in_array($o->get_status(), ['on-hold', 'pending'], true)) $gagal('status');
    $f = $_FILES['bukti'] ?? null;
    if (!$f || (int) $f['error'] !== 0 || !is_uploaded_file($f['tmp_name'])) $gagal('berkas');
    if ((int) $f['size'] > 3 * 1024 * 1024) $gagal('ukuran');
    $cek = wp_check_filetype_and_ext($f['tmp_name'], $f['name'], ['jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf']);
    if (empty($cek['type'])) $gagal('jenis');
    // periksa isinya, bukan hanya nama berkas
    if ($cek['type'] === 'application/pdf') { if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') $gagal('jenis'); }
    elseif (!($uk = @getimagesize($f['tmp_name'])) || $uk[0] < 100 || $uk[1] < 100) $gagal('jenis');
    if ((int) $o->get_meta('_ak_unggah_n') >= 5) $gagal('sering');
    $o->update_meta_data('_ak_unggah_n', (int) $o->get_meta('_ak_unggah_n') + 1);

    ak_bukti_hapus($o);
    wp_mkdir_p(AK_BUKTI_DIR);
    $nama = bin2hex(random_bytes(16)) . '.php';
    $data = file_get_contents($f['tmp_name']);
    if (file_put_contents(AK_BUKTI_DIR . '/' . $nama, "<?php exit; ?>\n" . base64_encode($data)) === false) $gagal('berkas');
    $o->update_meta_data('_ak_bukti', ['berkas' => $nama, 'tipe' => $cek['type'], 'ext' => $cek['ext'], 'waktu' => time()]);
    $o->add_order_note('Pelanggan mengirim bukti transfer.');
    $o->save();

    // beri tahu admin lewat email, bukti dilampirkan
    $tmp = get_temp_dir() . 'bukti-pesanan-' . $o->get_id() . '.' . $cek['ext'];
    file_put_contents($tmp, $data);
    wp_mail(ak_email_admin(), '[' . get_bloginfo('name') . '] Bukti transfer pesanan #' . $o->get_order_number(),
        "Pesanan #{$o->get_order_number()} dari {$o->get_formatted_billing_full_name()}, total " . ak_uang($o->get_total()) . ".\nCek mutasi rekening, lalu verifikasi di:\n" . add_query_arg('pesanan', $o->get_id(), home_url('/pengelola/')), '', [$tmp]);
    @unlink($tmp);
    wp_safe_redirect(ak_bayar_url($o, ['terkirim' => 1])); exit;
}
add_action('admin_post_ak_bukti', 'ak_unggah_bukti');
add_action('admin_post_nopriv_ak_bukti', 'ak_unggah_bukti');

/* ---------- Admin melihat bukti dan memutuskan ---------- */
add_action('admin_post_ak_bukti_lihat', function () {
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    $o = wc_get_order((int) ($_GET['pesanan'] ?? 0));
    $b = $o ? ak_bukti_baca($o) : null;
    if (!$b) wp_die('Bukti tidak ditemukan.', 'Tidak ditemukan', ['response' => 404]);
    nocache_headers(); header('Content-Type: ' . $b['tipe']); header('X-Content-Type-Options: nosniff'); header('Content-Disposition: inline');
    echo $b['data']; exit;
});
add_action('admin_post_ak_pesanan_aksi', function () {
    $id = (int) ($_POST['pesanan'] ?? 0);
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_aksi_' . $id, 'ak_nonce');
    $o = wc_get_order($id); $aksi = sanitize_key($_POST['aksi'] ?? '');
    if (!$o) wp_die('Pesanan tidak ditemukan.', 'Tidak ditemukan', ['response' => 404]);
    $s = $o->get_status(); $pesan = 'Aksi tidak bisa dipakai pada status pesanan ini.'; $jenis = 'galat';
    if ($aksi === 'refund' && in_array($s, ['processing', 'completed'], true)) {
        if (empty($_POST['yakin'])) { ak_flash('galat', 'Centang "uang sudah dikembalikan" lebih dulu.'); wp_safe_redirect(home_url('/pengelola/') . '#pesanan'); exit; }
        $baris = [];
        foreach ($o->get_items(['line_item', 'shipping']) as $iid => $it) $baris[$iid] = ['qty' => $it->get_type() === 'line_item' ? $it->get_quantity() : 0, 'refund_total' => $it->get_total(), 'refund_tax' => []];
        $r = wc_create_refund(['order_id' => $id, 'amount' => $o->get_total() - $o->get_total_refunded(), 'reason' => 'Refund penuh oleh pengelola', 'line_items' => $baris, 'restock_items' => true, 'refund_payment' => false]);
        ak_flash(is_wp_error($r) ? 'galat' : 'ok', is_wp_error($r) ? 'Refund gagal: ' . $r->get_error_message() : 'Pesanan #' . $id . ' dicatat refund penuh, stok dikembalikan, dan pelanggan diberi tahu lewat email.');
        wp_safe_redirect(home_url('/pengelola/') . '#pesanan'); exit;
    }
    if ($aksi === 'terima' && in_array($s, ['on-hold', 'pending'], true)) {
        $o->payment_complete(); if ($o->get_status() !== 'processing') $o->update_status('processing');
        $pesan = 'Pembayaran pesanan #' . $id . ' diterima. Pelanggan diberi tahu lewat email.'; $jenis = 'ok';
    } elseif ($aksi === 'tolak' && $s === 'on-hold' && $o->get_meta('_ak_bukti')) {
        ak_bukti_hapus($o);
        $o->update_meta_data('_ak_batas', time() + AK_BATAS_JAM * HOUR_IN_SECONDS);
        $o->add_order_note('Bukti transfer ditolak pengelola.'); $o->save();
        wp_mail($o->get_billing_email(), '[' . get_bloginfo('name') . '] Bukti transfer pesanan #' . $id . ' belum bisa kami terima',
            "Halo {$o->get_billing_first_name()},\n\nBukti transfer Anda belum cocok dengan mutasi rekening kami. Silakan kirim ulang dalam " . AK_BATAS_JAM . " jam:\n" . ak_bayar_url($o));
        $pesan = 'Bukti ditolak. Pelanggan diminta mengirim ulang.'; $jenis = 'ok';
    } elseif (in_array($aksi, ['kemas', 'kirim', 'sampai'], true)) {
        [$jenis, $pesan] = ak_kirim_aksi($o, $aksi, sanitize_text_field(wp_unslash($_POST['resi'] ?? '')));
    } elseif ($aksi === 'batal' && in_array($s, ['on-hold', 'pending'], true)) {
        $o->update_status('cancelled', 'Dibatalkan pengelola.'); $pesan = 'Pesanan #' . $id . ' dibatalkan dan stok dikembalikan.'; $jenis = 'ok';
    }
    ak_flash($jenis, $pesan);
    wp_safe_redirect(home_url('/pengelola/') . '#pesanan'); exit;
});
/* ---------- Bagian "Pesanan" di panel pengelola ---------- */
function ak_data_pesanan($o) {
    $isi = []; foreach ($o->get_items() as $it) $isi[] = $it->get_name();
    $cari = '#' . $o->get_id() . ' ' . $o->get_formatted_billing_full_name() . ' ' . $o->get_billing_email() . ' ' . $o->get_billing_phone() . ' ' . $o->get_shipping_city() . ' ' . ak_kirim($o)['resi'] . ' ' . implode(' ', $isi);
    return ' data-cari="' . esc_attr(mb_strtolower($cari)) . '" data-status="' . esc_attr(ak_kirim_label($o)) . '" data-tgl="' . esc_attr($o->get_date_created() ? wp_date('Y-m-d', $o->get_date_created()->getTimestamp()) : '') . '"';
}
function ak_saringan($n) {
    return '<div class="ak-saring"><input type="search" class="ak-panel__cari" placeholder="Cari nama, nomor, telepon, resi, atau produk..." aria-label="Cari pesanan">'
        . '<select class="ak-saring__status" aria-label="Status pesanan"><option value="">Semua status</option></select>'
        . '<label>Dari <input type="date" class="ak-saring__dari"></label><label>Sampai <input type="date" class="ak-saring__ke"></label></div>';
}
function ak_tombol($id, $aksi, $teks, $isian = '', $tanya = '') {
    return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"' . ($tanya ? ' data-tanya="' . esc_attr($tanya) . '"' : '') . '><input type="hidden" name="action" value="ak_pesanan_aksi"><input type="hidden" name="pesanan" value="' . (int) $id . '"><input type="hidden" name="aksi" value="' . $aksi . '">' . wp_nonce_field('ak_aksi_' . $id, 'ak_nonce', true, false) . $isian . '<button type="submit" class="ak-pesanan__btn ak-pesanan__btn--' . $aksi . '">' . $teks . '</button></form>';
}
function ak_tombol_refund($o) {
    return ak_tombol($o->get_id(), 'refund', 'Refund', '<label class="ak-panel__cek"><input type="checkbox" name="yakin" value="1" required> Uang sudah dikembalikan</label>', 'Catat refund penuh ' . ak_uang($o->get_total()) . ' untuk pesanan #' . $o->get_id() . '? Tidak bisa dibatalkan.');
}
add_filter('ak_panel_pesanan', function () {
    $post = esc_url(admin_url('admin-post.php'));
    $sorot = (int) ($_GET['pesanan'] ?? 0);   // phpcs:ignore WordPress.Security.NonceVerification
    $baris = '';
    foreach (wc_get_orders(['status' => ['on-hold', 'pending', 'processing'], 'limit' => -1, 'type' => 'shop_order', 'orderby' => 'date', 'order' => 'DESC']) as $o) {
        $id = $o->get_id(); $s = $o->get_status(); $bukti = $o->get_meta('_ak_bukti'); $batas = (int) $o->get_meta('_ak_batas');
        if ($s === 'processing') { $label = ak_kirim_label($o); $kls = 'ok'; }
        elseif ($bukti) { $jam = (int) floor((time() - (int) $bukti['waktu']) / HOUR_IN_SECONDS); $label = 'Cek bukti' . ($jam >= 1 ? ', menunggu ' . $jam . ' jam' : ''); $kls = $jam >= 24 ? 'habis' : 'tipis'; }
        else { $label = 'Belum bayar' . ($batas ? ', batas ' . wp_date('j M H:i', $batas) : ''); $kls = 'tanpa'; }
        $isi = []; foreach ($o->get_items() as $it) $isi[] = $it->get_name() . ' x' . $it->get_quantity();
        $tombol = function ($aksi, $teks, $isian = '', $tanya = '') use ($id) { return ak_tombol($id, $aksi, $teks, $isian, $tanya); };
        $aksi = '';
        if ($bukti) $aksi .= '<a class="ak-panel__ubah" target="_blank" href="' . esc_url(add_query_arg(['action' => 'ak_bukti_lihat', 'pesanan' => $id], admin_url('admin-post.php'))) . '">Lihat bukti</a>';
        if ($s === 'processing') {
            $k = ak_kirim($o);
            if ($k['tahap'] === '') $aksi .= $tombol('kemas', 'Mulai kemas');
            elseif ($k['tahap'] === 'dikemas') $aksi .= $tombol('kirim', 'Kirim', '<input type="text" name="resi" required minlength="6" maxlength="40" placeholder="Nomor resi" aria-label="Nomor resi pesanan ' . $id . '">');
            else $aksi .= '<small>Resi ' . esc_html($k['resi']) . '</small>' . $tombol('sampai', 'Sudah sampai');
            $aksi .= ak_tombol_refund($o);
        }
        else $aksi .= $tombol('terima', 'Terima bayar', '', 'Sudah cocok dengan mutasi rekening untuk pesanan #' . $id . ' sebesar ' . ak_uang($o->get_total()) . '?') . ($bukti ? $tombol('tolak', 'Tolak bukti', '', 'Tolak bukti pesanan #' . $id . '?') : '') . $tombol('batal', 'Batalkan', '', 'Batalkan pesanan #' . $id . '?');
        $baris .= '<tr' . ($sorot === $id ? ' class="is-sorot"' : '') . ak_data_pesanan($o) . '><td><strong>#' . $id . ' ' . esc_html($o->get_formatted_billing_full_name()) . '</strong><small>' . esc_html(implode(', ', $isi)) . '</small><small>' . esc_html($o->get_shipping_method() . ' ke ' . ($o->get_shipping_city() ?: $o->get_billing_city())) . '</small></td><td>' . esc_html(ak_uang($o->get_total())) . '</td><td><span class="ak-stok ak-stok--' . $kls . '">' . esc_html($label) . '</span></td><td><div class="ak-pesanan__aksi">' . $aksi . '</div></td></tr>';
    }
    $riwayat = '';
    foreach (wc_get_orders(['status' => ['completed', 'cancelled', 'refunded'], 'limit' => 500, 'type' => 'shop_order', 'orderby' => 'date', 'order' => 'DESC']) as $o)
        $riwayat .= '<tr' . ak_data_pesanan($o) . '><td>#' . $o->get_id() . ' ' . esc_html($o->get_formatted_billing_full_name()) . '</td><td>' . esc_html(ak_uang($o->get_total())) . '</td><td>' . esc_html(ak_kirim_label($o)) . '</td><td><div class="ak-pesanan__aksi">' . ($o->get_status() === 'completed' ? ak_tombol_refund($o) : '') . '</div></td></tr>';
    if ($riwayat) $riwayat = '<details class="ak-riwayat"><summary>Riwayat: selesai, dibatalkan, dan refund (500 terakhir)</summary><div data-hal="riwayat" data-satuan="pesanan">' . ak_saringan('riwayat') . '<div class="ak-panel__tabel"><table><tbody>' . $riwayat . '</tbody></table></div><div class="ak-panel__hal"><span class="ak-panel__info" aria-live="polite"></span><nav aria-label="Halaman daftar pesanan"></nav></div><p class="ak-panel__kosong" hidden>Tidak ada pesanan yang cocok.</p></div></details>';
    return '<section id="pesanan" class="ak-panel__kartu"><h3>Pesanan berjalan</h3><p class="ak-panel__bantu">Cocokkan bukti dengan mutasi rekening sebelum menekan <b>Terima bayar</b>. Pesanan tanpa bukti batal otomatis setelah ' . AK_BATAS_JAM . ' jam.</p>'
        . ($baris ? '<div data-hal="pesanan" data-satuan="pesanan">' . ak_saringan('pesanan') . '<div class="ak-panel__tabel"><table><thead><tr><th>Pesanan</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead><tbody>' . $baris . '</tbody></table></div><div class="ak-panel__hal"><span class="ak-panel__info" aria-live="polite"></span><nav aria-label="Halaman daftar pesanan"></nav></div><p class="ak-panel__kosong" hidden>Tidak ada pesanan yang cocok.</p></div>' : '<p>Belum ada pesanan berjalan.</p>')
        . $riwayat
        . '</section>';
});

/* ---------- Halaman /bayar/ ---------- */
add_shortcode('ak_bayar', function () {
    $o = function_exists('wc_get_order') ? wc_get_order((int) ($_GET['pesanan'] ?? 0)) : null;   // phpcs:ignore WordPress.Security.NonceVerification
    $kunci = sanitize_text_field(wp_unslash($_GET['kunci'] ?? ''));                              // phpcs:ignore WordPress.Security.NonceVerification
    if (!$o || !ak_boleh_lihat($o, $kunci)) return '<div class="ak-bayar"><h2>Pesanan tidak ditemukan</h2><p>Masuk ke akun yang dipakai memesan, lalu buka menu Pesanan.</p><a class="ak-daftar__btn" href="' . esc_url(wc_get_page_permalink('myaccount')) . '">Ke akun saya</a></div>';
    nocache_headers();
    $s = $o->get_status(); $bukti = $o->get_meta('_ak_bukti'); $batas = (int) $o->get_meta('_ak_batas'); $no = $o->get_order_number();
    $tahap = in_array($s, ['processing', 'completed'], true) ? 3 : ($bukti ? 2 : 1);
    $h = '<div class="ak-bayar">';
    if ($tahap < 3 && !in_array($s, ['cancelled', 'failed', 'refunded'], true)) {
        $h .= '<ol class="ak-bayar__tahap">';
        foreach (['Transfer', 'Verifikasi', 'Pembayaran diterima'] as $i => $t) $h .= '<li class="' . ($i + 1 < $tahap || $tahap === 3 ? 'is-lewat' : ($i + 1 === $tahap ? 'is-kini' : '')) . '">' . $t . '</li>';
        $h .= '</ol>';
    }
    $galat = ['berkas' => 'Pilih berkas bukti transfer lalu kirim lagi.', 'ukuran' => 'Ukuran berkas maksimal 3 MB.', 'jenis' => 'Berkas harus JPG, PNG, WebP, atau PDF.', 'status' => 'Pesanan ini sudah tidak menunggu pembayaran.', 'sering' => 'Terlalu sering mengirim bukti untuk pesanan ini. Hubungi kami lewat WhatsApp.'];
    $g = sanitize_key($_GET['galat'] ?? '');   // phpcs:ignore WordPress.Security.NonceVerification
    if (isset($galat[$g])) $h .= '<div class="ak-panel__notif ak-panel__notif--galat" role="alert">' . $galat[$g] . '</div>';

    $ringkas = '<div class="ak-bayar__ringkas"><p><span>Nomor pesanan</span><strong>#' . esc_html($no) . '</strong></p><p><span>Total yang dibayar</span><strong class="ak-bayar__total">' . esc_html(ak_uang($o->get_total())) . '</strong></p><ul>';
    foreach ($o->get_items() as $it) $ringkas .= '<li>' . esc_html($it->get_name()) . ' &times; ' . (int) $it->get_quantity() . '</li>';
    $ringkas .= '<li>Ongkir: ' . esc_html($o->get_shipping_method()) . ' (' . esc_html(ak_uang($o->get_shipping_total())) . ')</li></ul></div>';

    if ($s === 'refunded') return $h . '<h2>Dana pesanan #' . esc_html($no) . ' dikembalikan</h2><p>Kami sudah mencatat pengembalian ' . esc_html(ak_uang($o->get_total_refunded())) . '. Bila dana belum masuk, hubungi kami lewat WhatsApp.</p>' . $ringkas . '<a class="ak-daftar__btn" href="' . esc_url(wc_get_page_permalink('shop')) . '">Belanja lagi</a></div>';
    if (in_array($s, ['cancelled', 'failed'], true)) {
        return $h . '<h2>Pesanan #' . esc_html($no) . ' dibatalkan</h2><p>Pembayaran tidak diterima dalam batas waktu, atau pesanan dibatalkan. Jangan transfer untuk pesanan ini. Bila sudah terlanjur, hubungi kami lewat WhatsApp.</p><a class="ak-daftar__btn" href="' . esc_url(wc_get_page_permalink('shop')) . '">Belanja lagi</a></div>';
    }
    if ($tahap === 3) {
        return $h . '<p>Pesanan #' . esc_html($no) . ($s === 'completed' ? ' sudah selesai. Terima kasih.' : ' sedang kami urus. Ikuti perjalanannya di bawah ini.') . '</p>' . ak_timeline($o) . $ringkas . ($o->get_customer_id() && $o->get_customer_id() === get_current_user_id()
            ? '<a class="ak-daftar__btn" href="' . esc_url($o->get_view_order_url()) . '">Lihat detail pesanan</a>'
            : '<a class="ak-daftar__btn" href="' . esc_url(wc_get_page_permalink('shop')) . '">Belanja lagi</a>') . '</div>';
    }

    $form = '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data" class="ak-bayar__form"><input type="hidden" name="action" value="ak_bukti"><input type="hidden" name="pesanan" value="' . $o->get_id() . '"><input type="hidden" name="kunci" value="' . esc_attr($o->get_order_key()) . '">' . wp_nonce_field('ak_bukti_' . $o->get_id(), 'ak_nonce', true, false)
        . '<label for="ak_bukti">Foto atau PDF bukti transfer (maks 3 MB)</label><input id="ak_bukti" type="file" name="bukti" accept="image/jpeg,image/png,image/webp,application/pdf" required><button type="submit" class="ak-daftar__btn">Kirim bukti transfer</button></form>';

    if ($tahap === 2) {
        $teks = 'Halo admin, saya sudah transfer pesanan #' . $no . ' sebesar ' . ak_uang($o->get_total()) . ' atas nama ' . $o->get_formatted_billing_full_name() . '. Cek di: ' . add_query_arg('pesanan', $o->get_id(), home_url('/pengelola/'));
        return $h . '<h2>Bukti terkirim, menunggu verifikasi</h2><p>Bukti Anda sudah tersimpan. Beri tahu admin lewat WhatsApp agar lebih cepat dicek. Anda bisa melampirkan fotonya di obrolan itu.</p>'
            . '<a class="ak-bayar__wa" target="_blank" rel="noopener" href="https://wa.me/' . esc_attr(ak_wa_admin()) . '?text=' . rawurlencode($teks) . '">Kirim ke WhatsApp admin</a>' . $ringkas
            . '<details class="ak-bayar__ulang"><summary>Salah berkas? Kirim ulang</summary>' . $form . '</details></div>';
    }
    $rek = '';
    foreach ((array) get_option('woocommerce_bacs_accounts') as $r) $rek .= '<div class="ak-bayar__rek"><span>' . esc_html($r['bank_name']) . '</span><strong>' . esc_html($r['account_number']) . '</strong><small>a.n. ' . esc_html($r['account_name']) . '</small></div>';
    $h .= '<h2>Selesaikan pembayaran</h2>';
    if ($batas) $h .= '<p class="ak-bayar__batas">Bayar sebelum <strong>' . esc_html(wp_date('l, j F Y H:i', $batas)) . ' WIB</strong> <span data-batas="' . $batas . '"></span></p>';
    return $h . $ringkas . '<h3>Transfer ke rekening</h3>' . $rek . '<h3>Kirim bukti transfer</h3>' . $form . '</div>'
        . '<script>(function(){var e=document.querySelector("[data-batas]");if(!e)return;function t(){var s=Math.max(0,Math.floor(e.dataset.batas-Date.now()/1000)),j=Math.floor(s/3600),m=Math.floor(s%3600/60);e.textContent=s?"(sisa "+j+" jam "+m+" menit)":"(waktu habis)";}t();setInterval(t,30000);})();</script>';
});

/* ---------- Tautan ke halaman pembayaran dari akun dan email ---------- */
add_filter('woocommerce_my_account_my_orders_actions', function ($a, $o) {
    if (in_array($o->get_status(), ['on-hold', 'pending'], true)) { unset($a['pay'], $a['cancel']); $a['ak_bayar'] = ['url' => ak_bayar_url($o), 'name' => $o->get_meta('_ak_bukti') ? 'Status bayar' : 'Bayar']; }
    if (in_array($o->get_status(), ['processing', 'completed'], true)) $a['ak_lacak'] = ['url' => ak_bayar_url($o), 'name' => 'Lacak'];
    return $a;
}, 20, 2);
add_action('woocommerce_order_details_before_order_table', function ($o) {
    if (is_account_page() && in_array($o->get_status(), ['on-hold', 'pending'], true)) echo '<p><a class="ak-daftar__btn" href="' . esc_url(ak_bayar_url($o)) . '">Bayar / kirim bukti transfer</a></p>';
});
add_action('woocommerce_email_before_order_table', function ($o, $admin) {
    if ($admin || !in_array($o->get_status(), ['on-hold', 'pending'], true)) return;
    $b = (int) $o->get_meta('_ak_batas');
    echo '<p><a href="' . esc_url(ak_bayar_url($o)) . '">Bayar dan kirim bukti transfer di sini</a>' . ($b ? ', sebelum ' . esc_html(wp_date('j F Y H:i', $b)) . ' WIB.' : '.') . '</p>';
}, 10, 2);
add_filter('woocommerce_email_enabled_customer_cancelled_order', '__return_true');
add_filter('woocommerce_email_subject_customer_cancelled_order', function ($t, $o = null) { return $o ? '[' . get_bloginfo('name') . '] Pesanan #' . $o->get_order_number() . ' dibatalkan' : $t; }, 10, 2);
add_filter('woocommerce_email_heading_customer_cancelled_order', function () { return 'Pesanan dibatalkan'; });

/* ---------- Email pembatalan berbahasa Indonesia ---------- */
add_filter('gettext', function ($t, $text) {
    static $m = [
        'We’re getting in touch to let you know that your order #%1$s has been cancelled.' => 'Pesanan Anda #%1$s dibatalkan. Jangan transfer untuk pesanan ini.',
        'We’re sorry to let you know that your order #%1$s has been cancelled.' => 'Pesanan Anda #%1$s dibatalkan. Jangan transfer untuk pesanan ini.',
        'We’re getting in touch to let you know that order #%1$s from %2$s has been cancelled.' => 'Pesanan #%1$s dari %2$s dibatalkan.',
        'Notification to let you know &mdash; order #%1$s belonging to %2$s has been cancelled:' => 'Pesanan #%1$s milik %2$s dibatalkan:',
    ];
    return $m[$text] ?? $t;
}, 35, 2);
add_filter('woocommerce_email_subject_cancelled_order', function ($t, $o = null) { return $o ? '[' . get_bloginfo('name') . '] Pesanan #' . $o->get_order_number() . ' dibatalkan' : $t; }, 10, 2);
add_filter('woocommerce_email_heading_cancelled_order', function () { return 'Pesanan dibatalkan'; });
foreach (['cancelled_order', 'customer_cancelled_order'] as $ak_id) add_filter('woocommerce_email_additional_content_' . $ak_id, function () { return ''; });

add_filter('woocommerce_email_subject_customer_refunded_order', function ($t, $o = null) { return $o ? '[' . get_bloginfo('name') . '] Dana pesanan #' . $o->get_order_number() . ' dikembalikan' : $t; }, 10, 2);
add_filter('woocommerce_email_heading_customer_refunded_order', function () { return 'Dana dikembalikan'; });
add_filter('woocommerce_email_additional_content_customer_refunded_order', function () { return ''; });
