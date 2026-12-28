<?php
/**
 * Plugin Name: Toko - Pengaturan
 * Description: Menu Pengaturan di dashboard (nomor WhatsApp, rekening, potongan ongkir, teks ayat) dan teks yang mengikutinya.
 */
if (!defined('ABSPATH')) exit;

const AK_MIN_POTONGAN = 300000;
function ak_subsidi() { return max(0, (int) get_option('ak_subsidi_ongkir', 30000)); }

/* Teks di halaman dan header selalu mengikuti pengaturan */
add_shortcode('ak_wa_teks', function () { $n = preg_replace('/^62/', '0', ak_wa_admin()); return esc_html(trim(chunk_split($n, 4, ' '))); });
add_shortcode('ak_wa_link', function () { $n = ak_wa_admin(); return '<a href="https://wa.me/' . esc_attr($n) . '">wa.me/' . esc_html($n) . '</a>'; });
add_shortcode('ak_promo', function () { return ak_subsidi() ? 'Potongan ongkir hingga Rp' . number_format(ak_subsidi(), 0, ',', '.') . ' untuk belanja di atas Rp' . number_format(AK_MIN_POTONGAN, 0, ',', '.') : 'Alkitab dan perlengkapan rohani'; });

add_action('admin_post_ak_setelan', function () {
    if (!current_user_can('kelola_toko_depan')) wp_die('Anda tidak berhak.', 'Akses ditolak', ['response' => 403]);
    check_admin_referer('ak_setelan', 'ak_nonce');
    $p = wp_unslash($_POST); $galat = [];
    $wa = preg_replace('/\D/', '', (string) ($p['wa'] ?? ''));
    if (strpos($wa, '0') === 0) $wa = '62' . substr($wa, 1);
    if (preg_match('/^62\d{8,13}$/', $wa)) update_option('ak_wa', $wa); else $galat[] = 'Nomor WhatsApp tidak valid.';
    update_option('ak_subsidi_ongkir', min(1000000, (int) preg_replace('/\D/', '', (string) ($p['subsidi'] ?? '0'))));
    update_option('ak_hari_selesai', min(60, max(1, (int) ($p['hari_selesai'] ?? 7))));
    update_option('ak_hari_retur', min(30, max(1, (int) ($p['hari_retur'] ?? 2))));
    update_option('ak_grosir', preg_replace('/[^\d:,]/', '', (string) ($p['grosir'] ?? '')));
    update_option('ak_kado_aktif', empty($p['kado']) ? 'no' : 'yes');
    update_option('ak_kado_biaya', (int) preg_replace('/\D/', '', (string) ($p['kado_biaya'] ?? '0')));
    if (class_exists('WC_Cache_Helper')) WC_Cache_Helper::get_transient_version('shipping', true);
    // rekening dan teks ayat: hanya admin (mengubah rekening berarti mengubah tujuan uang)
    if (current_user_can('manage_options')) {
        $bank = sanitize_text_field($p['bank'] ?? ''); $no = preg_replace('/[^\d]/', '', (string) ($p['rekening'] ?? '')); $an = sanitize_text_field($p['atas_nama'] ?? '');
        if ($bank && strlen($no) >= 5 && $an) update_option('woocommerce_bacs_accounts', [['account_name' => $an, 'account_number' => $no, 'bank_name' => $bank, 'sort_code' => '', 'iban' => '', 'bic' => '']]);
        else $galat[] = 'Isi nama bank, nomor rekening, dan nama pemilik.';
        update_option('ak_ayt_online', empty($p['ayt']) ? 'no' : 'yes');
    }
    ak_flash($galat ? 'galat' : 'ok', $galat ? implode(' ', $galat) : 'Pengaturan disimpan.');
    wp_safe_redirect(home_url('/pengelola/') . '#pengaturan'); exit;
});

add_filter('ak_panel_pengaturan', function () {
    $r = ((array) get_option('woocommerce_bacs_accounts'))[0] ?? ['bank_name' => '', 'account_number' => '', 'account_name' => ''];
    $admin = current_user_can('manage_options'); $mati = $admin ? '' : ' disabled';
    $contoh = [];
    if (ak_wa_admin() === '6281234567890') $contoh[] = 'nomor WhatsApp';
    if ($r['account_number'] === '0000000000') $contoh[] = 'rekening bank';
    return '<section id="pengaturan" class="ak-panel__kartu"><h3>Pengaturan toko</h3>'
        . ($contoh ? '<div class="ak-panel__notif ak-panel__notif--galat">Masih memakai data contoh: ' . implode(' dan ', $contoh) . '. Ganti sebelum menerima pesanan.</div>' : '')
        . '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="ak-panel__form"><input type="hidden" name="action" value="ak_setelan">' . wp_nonce_field('ak_setelan', 'ak_nonce', true, false)
        . '<p><label for="s_wa">Nomor WhatsApp toko</label><input id="s_wa" name="wa" type="tel" required value="' . esc_attr(ak_wa_admin()) . '"></p>'
        . '<p><label for="s_sub">Potongan ongkir maksimal (Rp), belanja di atas Rp300.000</label><input id="s_sub" name="subsidi" type="text" inputmode="numeric" value="' . ak_subsidi() . '"></p>'
        . '<p><label for="s_grosir">Harga grosir (jumlah:persen, pisahkan koma; kosong = tidak ada)</label><input id="s_grosir" name="grosir" type="text" value="' . esc_attr(get_option('ak_grosir', '12:5,50:10')) . '"></p>'
        . '<p><label for="s_kado">Biaya bungkus kado (Rp, 0 = gratis)</label><input id="s_kado" name="kado_biaya" type="text" inputmode="numeric" value="' . ak_kado_biaya() . '"></p>'
        . '<p><label for="s_selesai">Paket dianggap sampai setelah (hari sejak dikirim)</label><input id="s_selesai" name="hari_selesai" type="number" min="1" max="60" value="' . ak_hari_selesai() . '"></p>'
        . '<p><label for="s_retur">Batas pengajuan retur (hari sejak sampai)</label><input id="s_retur" name="hari_retur" type="number" min="1" max="30" value="' . ak_hari_retur() . '"></p>'
        . '<p class="lebar"><label class="ak-panel__cek"><input type="checkbox" name="kado" value="1"' . checked(ak_kado_aktif(), true, false) . '> Tawarkan bungkus kado dan kartu ucapan di checkout</label></p>'
        . '<p><label for="s_bank">Nama bank</label><input id="s_bank" name="bank" type="text" value="' . esc_attr($r['bank_name']) . '"' . $mati . '></p>'
        . '<p><label for="s_rek">Nomor rekening</label><input id="s_rek" name="rekening" type="text" inputmode="numeric" value="' . esc_attr($r['account_number']) . '"' . $mati . '></p>'
        . '<p><label for="s_an">Atas nama</label><input id="s_an" name="atas_nama" type="text" value="' . esc_attr($r['account_name']) . '"' . $mati . '></p>'
        . '<p class="lebar"><label class="ak-panel__cek"><input type="checkbox" name="ayt" value="1"' . checked(get_option('ak_ayt_online', 'no'), 'yes', false) . $mati . '> Tampilkan teks ayat AYT (centang hanya bila sudah mendapat izin YLSA untuk situs berjualan)</label></p>'
        . ($admin ? '' : '<p class="lebar ak-panel__bantu">Rekening dan teks ayat hanya bisa diubah admin sistem.</p>')
        . '<p class="lebar"><button type="submit" class="ak-daftar__btn">Simpan pengaturan</button></p></form></section>';
});
