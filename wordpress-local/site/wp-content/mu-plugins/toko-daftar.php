<?php
/**
 * Plugin Name: Toko - Pendaftaran Pelanggan
 * Description: Halaman "Daftar Akun" ([ak_daftar]) memakai mesin pendaftaran WooCommerce (nonce, pembuatan pelanggan, login otomatis),
 *              ditambah kolom nama dan WhatsApp, validasi sisi server, dan pengaturan akun berbahasa Indonesia.
 */
if (!defined('ABSPATH')) exit;

/* ---------- Bantu ---------- */
function ak_daftar_nilai($k) { return isset($_POST[$k]) ? esc_attr(wp_unslash($_POST[$k])) : ''; }   // phpcs:ignore WordPress.Security.NonceVerification
function ak_daftar_telepon($raw) {
    $d = preg_replace('/\D/', '', (string) $raw);
    if ($d === '') return '';
    if (strpos($d, '62') === 0) $d = '0' . substr($d, 2);        // +62 812... -> 0812...
    elseif ($d[0] !== '0') $d = '0' . $d;                         // 812... -> 0812...
    return $d;
}

/* ---------- Formulir ---------- */
add_shortcode('ak_daftar', function () {
    if (!function_exists('wc_get_page_permalink')) return '';
    $akun = esc_url(wc_get_page_permalink('myaccount'));

    if (is_user_logged_in()) {
        $u = wp_get_current_user();
        return '<div class="ak-daftar ak-daftar--info"><h2 class="ak-daftar__judul">Anda sudah masuk</h2>'
            . '<p>Halo, <strong>' . esc_html($u->display_name) . '</strong>. Akun Anda sudah aktif dan siap dipakai berbelanja.</p>'
            . '<a class="ak-daftar__btn" href="' . $akun . '">Ke akun saya</a></div>';
    }

    ob_start(); wc_print_notices(); $notif = ob_get_clean();
    $privasi = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
    $link_privasi = $privasi ? '<a href="' . esc_url($privasi) . '" target="_blank" rel="noopener">kebijakan privasi</a>' : 'kebijakan privasi';

    ob_start();
    wp_nonce_field('woocommerce-register', 'woocommerce-register-nonce');
    $nonce = ob_get_clean();

    return '<div class="ak-daftar"><h2 class="ak-daftar__judul">Daftar Akun</h2>'
        . '<p class="ak-daftar__sub">Buat akun untuk melacak pesanan dan mengisi data pengiriman lebih cepat.</p>' . $notif
        . '<form class="ak-daftar__form" method="post" novalidate>'
        . '<div class="ak-daftar__baris">'
        .   '<p><label for="reg_first_name">Nama depan <abbr title="wajib">*</abbr></label><input type="text" id="reg_first_name" name="reg_first_name" autocomplete="given-name" value="' . ak_daftar_nilai('reg_first_name') . '" required></p>'
        .   '<p><label for="reg_last_name">Nama belakang</label><input type="text" id="reg_last_name" name="reg_last_name" autocomplete="family-name" value="' . ak_daftar_nilai('reg_last_name') . '"></p>'
        . '</div>'
        . '<p><label for="reg_email">Email <abbr title="wajib">*</abbr></label><input type="email" id="reg_email" name="email" autocomplete="email" value="' . ak_daftar_nilai('email') . '" required></p>'
        . '<p><label for="reg_phone">Nomor WhatsApp <abbr title="wajib">*</abbr></label><input type="tel" id="reg_phone" name="reg_phone" autocomplete="tel" inputmode="tel" placeholder="Contoh: 0812 3456 7890" value="' . ak_daftar_nilai('reg_phone') . '" required><small>Dipakai untuk konfirmasi pesanan dan pengiriman.</small></p>'
        . '<p class="ak-daftar__sandi"><label for="reg_password">Kata sandi <abbr title="wajib">*</abbr></label><span class="ak-daftar__kolom"><input type="password" id="reg_password" name="password" autocomplete="new-password" minlength="8" required><button type="button" class="ak-daftar__mata" aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button></span><small>Minimal 8 karakter.</small></p>'
        . '<p><label for="reg_password2">Ulangi kata sandi <abbr title="wajib">*</abbr></label><input type="password" id="reg_password2" name="reg_password2" autocomplete="new-password" required></p>'
        . '<p class="ak-daftar__setuju"><label><input type="checkbox" name="reg_setuju" value="1"' . (isset($_POST['reg_setuju']) ? ' checked' : '') . ' required> <span>Saya setuju data saya dipakai untuk memproses pesanan sesuai ' . $link_privasi . '.</span></label></p>'
        . '<p class="ak-daftar__jebakan" aria-hidden="true"><label>Situs web<input type="text" name="ak_website" tabindex="-1" autocomplete="off"></label></p>'
        . $nonce
        . '<button type="submit" class="ak-daftar__btn" name="register" value="Daftar">Daftar</button>'
        . '</form>'
        . '<p class="ak-daftar__masuk">Sudah punya akun? <a href="' . $akun . '">Masuk</a></p></div>'
        . '<script>(function(){var b=document.querySelector(".ak-daftar__mata");if(!b)return;b.addEventListener("click",function(){var i=document.getElementById("reg_password"),s=i.type==="password";i.type=s?"text":"password";document.getElementById("reg_password2").type=i.type;b.textContent=s?"Sembunyikan":"Lihat";b.setAttribute("aria-pressed",s?"true":"false");});var f=document.querySelector(".ak-daftar__form");f.addEventListener("submit",function(){var t=f.querySelector("button[type=submit]");setTimeout(function(){t.disabled=true;t.textContent="Mendaftar...";},10);});})();</script>';
});

/* ---------- Validasi sisi server (dijalankan oleh WC_Form_Handler::process_registration) ---------- */
add_filter('woocommerce_process_registration_errors', function ($err, $username, $password, $email) {
    $p = wp_unslash($_POST);                                                                  // phpcs:ignore WordPress.Security.NonceVerification
    if (!empty($p['ak_website'])) { $err->add('ak_bot', 'Pendaftaran tidak dapat diproses.'); return $err; }
    if (trim($p['reg_first_name'] ?? '') === '') $err->add('ak_nama', 'Nama depan wajib diisi.');
    if (!is_email($email)) $err->add('ak_email', 'Alamat email tidak valid.');
    $tel = ak_daftar_telepon($p['reg_phone'] ?? '');
    if ($tel === '' || strlen($tel) < 9 || strlen($tel) > 15) $err->add('ak_tel', 'Nomor WhatsApp tidak valid. Contoh: 0812 3456 7890.');
    if (strlen((string) $password) < 8) $err->add('ak_sandi', 'Kata sandi minimal 8 karakter.');
    elseif (($p['reg_password2'] ?? '') !== $password) $err->add('ak_sandi2', 'Kata sandi dan ulangannya tidak sama.');
    if (empty($p['reg_setuju'])) $err->add('ak_setuju', 'Centang persetujuan untuk melanjutkan.');
    return $err;
}, 10, 4);

/* ---------- Simpan data pelanggan, beri pesan sambutan, arahkan ke akun ---------- */
add_action('woocommerce_created_customer', function ($id) {
    $p = wp_unslash($_POST);                                                                  // phpcs:ignore WordPress.Security.NonceVerification
    $depan = sanitize_text_field($p['reg_first_name'] ?? '');
    $belakang = sanitize_text_field($p['reg_last_name'] ?? '');
    $tel = ak_daftar_telepon($p['reg_phone'] ?? '');
    wp_update_user(['ID' => $id, 'first_name' => $depan, 'last_name' => $belakang, 'display_name' => trim($depan . ' ' . $belakang)]);
    update_user_meta($id, 'billing_first_name', $depan);
    update_user_meta($id, 'billing_last_name', $belakang);
    update_user_meta($id, 'billing_phone', $tel);
    update_user_meta($id, 'billing_email', sanitize_email($p['email'] ?? ''));
    update_user_meta($id, 'billing_country', 'ID');
}, 20);
add_filter('woocommerce_registration_redirect', function () { return add_query_arg('baru', '1', wc_get_page_permalink('myaccount')); }, 20);

/* ---------- Akun Saya: menu, halaman masuk, dan teks ---------- */
add_filter('woocommerce_account_menu_items', function ($items) {
    unset($items['downloads']);
    $nama = ['dashboard' => 'Dasbor', 'orders' => 'Pesanan', 'edit-address' => 'Alamat', 'edit-account' => 'Detail akun', 'customer-logout' => 'Keluar'];
    foreach ($nama as $k => $v) if (isset($items[$k])) $items[$k] = $v;
    return $items;
}, 20);
add_action('woocommerce_login_form_end', function () {
    echo '<p class="ak-daftar__masuk ak-daftar__masuk--login">Belum punya akun? <a href="' . esc_url(home_url('/daftar/')) . '">Daftar sekarang</a></p>';
});
add_filter('gettext', function ($t, $text) {
    static $m = [
        'Error:' => 'Perhatian:', 'Login' => 'Masuk', 'Log in' => 'Masuk', 'Username or email address' => 'Email', 'Password' => 'Kata sandi', 'Remember me' => 'Ingat saya',
        'Lost your password?' => 'Lupa kata sandi?', 'Register' => 'Daftar', 'Email address' => 'Email', 'My account' => 'Akun saya',
        'Please provide a valid email address.' => 'Alamat email tidak valid.', 'Please enter an account password.' => 'Kata sandi wajib diisi.',
        'Account details' => 'Detail akun', 'Save changes' => 'Simpan perubahan', 'Display name' => 'Nama tampilan',
        'Current password (leave blank to leave unchanged)' => 'Kata sandi saat ini (kosongkan bila tidak diubah)',
        'New password (leave blank to leave unchanged)' => 'Kata sandi baru (kosongkan bila tidak diubah)', 'Confirm new password' => 'Ulangi kata sandi baru',
        'No order has been made yet.' => 'Belum ada pesanan.', 'Browse products' => 'Lihat produk', 'Order' => 'Pesanan', 'Date' => 'Tanggal',
        'Status' => 'Status', 'Actions' => 'Aksi', 'View' => 'Lihat', 'The following addresses will be used on the checkout page by default.' => 'Alamat berikut dipakai otomatis saat pembayaran.',
        'Billing address' => 'Alamat penagihan', 'Edit' => 'Ubah', 'Add' => 'Tambah',
        'An account is already registered with %s. Please log in or use a different email address.' => 'Email %s sudah terdaftar. Silakan masuk atau pakai email lain.',
        'An account is already registered with your email address. Please log in.' => 'Email ini sudah terdaftar. Silakan masuk.',
        '<strong>Error:</strong> The password you entered for the email address <strong>%s</strong> is incorrect.' => '<strong>Perhatian:</strong> kata sandi untuk email <strong>%s</strong> salah.',
        '<strong>Error:</strong> The password you entered for the email address %s is incorrect.' => '<strong>Perhatian:</strong> kata sandi untuk email %s salah.',
        '<strong>Error:</strong> The password you entered for the username <strong>%s</strong> is incorrect.' => '<strong>Perhatian:</strong> kata sandi untuk pengguna <strong>%s</strong> salah.',
        '<strong>Error:</strong> The username <strong>%s</strong> is not registered on this site. If you are unsure of your username, try your email address instead.' => '<strong>Perhatian:</strong> <strong>%s</strong> belum terdaftar. Periksa lagi atau <a href="/daftar/">daftar akun baru</a>.',
        '<strong>Error:</strong> Unknown email address. Check again or try your username.' => '<strong>Perhatian:</strong> email tidak dikenal. Periksa lagi atau <a href="/daftar/">daftar akun baru</a>.',
        '<strong>Error:</strong> The password field is empty.' => '<strong>Perhatian:</strong> kata sandi belum diisi.',
        '<strong>Error:</strong> The username field is empty.' => '<strong>Perhatian:</strong> email belum diisi.',
        'Please enter a valid account username.' => 'Nama pengguna tidak valid.', 'Unknown email address. Check again or try your username.' => 'Email tidak dikenal. Periksa lagi.',
    ];
    return $m[$text] ?? $t;
}, 32, 2);
add_filter('woocommerce_registration_error_email_exists', function () {
    return 'Email ini sudah terdaftar. <a href="' . esc_url(wc_get_page_permalink('myaccount')) . '">Silakan masuk</a>.';
});

/* ---------- Halaman Pesanan dan Detail akun: sisa teks dan aturan ---------- */
add_filter('wc_order_statuses', function ($s) {
    $nama = ['wc-pending' => 'Menunggu pembayaran', 'wc-processing' => 'Diproses', 'wc-on-hold' => 'Menunggu pembayaran', 'wc-completed' => 'Selesai', 'wc-cancelled' => 'Dibatalkan', 'wc-refunded' => 'Dikembalikan', 'wc-failed' => 'Gagal'];
    foreach ($nama as $k => $v) if (isset($s[$k])) $s[$k] = $v;
    return $s;
}, 20);
add_filter('gettext', function ($t, $text) {
    static $m = [
        'Password change' => 'Ubah kata sandi', 'This will be how your name will be displayed in the account section and in reviews' => 'Nama ini akan tampil di halaman akun dan pada ulasan.',
        'Confirm your email address to check for past orders and link them to your account.' => 'Konfirmasi email Anda untuk melihat pesanan sebelumnya dan menautkannya ke akun ini.',
        'Confirm email address' => 'Konfirmasi email', 'First name' => 'Nama depan', 'Last name' => 'Nama belakang', 'Email address' => 'Email',
        'Order #%1$s was placed on %2$s and is currently %3$s.' => 'Pesanan #%1$s dibuat pada %2$s dan saat ini berstatus %3$s.',
        'Order updates' => 'Pembaruan pesanan', 'Order details' => 'Detail pesanan', 'Customer details' => 'Data pelanggan', 'Note' => 'Catatan',
        'Pay' => 'Bayar', 'Cancel' => 'Batalkan', 'Order again' => 'Pesan lagi', 'Previous' => 'Sebelumnya', 'Next' => 'Berikutnya',
        'Shipping address' => 'Alamat pengiriman', 'You have not set up this type of address yet.' => 'Alamat jenis ini belum diisi.',
        'Saved' => 'Tersimpan', 'Account details changed successfully.' => 'Detail akun berhasil diperbarui.', 'Address changed successfully.' => 'Alamat berhasil diperbarui.',
    ];
    return $m[$text] ?? $t;
}, 33, 2);
add_filter('ngettext', function ($t, $single, $plural, $n) {
    if ($single === '%1$s for %2$s item') return sprintf('%%1$s untuk %%2$s barang');
    return $t;
}, 20, 4);
// nama belakang opsional juga di halaman Detail akun (sama seperti saat mendaftar)
add_filter('woocommerce_save_account_details_required_fields', function ($f) { unset($f['account_last_name']); return $f; });
