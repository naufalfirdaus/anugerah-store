<?php
/**
 * Plugin Name: Toko - Email dan Login
 * Description: Alamat admin, pengiriman SMTP, notifikasi akun baru dan pesanan, serta pengalihan ke beranda setelah masuk.
 *              Pengaturan pribadi ada di wp-content/EMAIL-LOKAL.php (lihat EMAIL-CONTOH.php).
 */
if (!defined('ABSPATH')) exit;

function ak_email_setel() {
    static $s = null;
    if ($s === null) {
        $f = WP_CONTENT_DIR . '/EMAIL-LOKAL.php';
        $s = is_readable($f) ? (array) include $f : [];
        $s += ['admin' => '', 'host' => 'smtp.gmail.com', 'port' => 587, 'user' => '', 'sandi' => ''];
        $s['sandi'] = str_replace(' ', '', (string) $s['sandi']);       // Google menampilkannya berspasi
    }
    return $s;
}
function ak_email_admin() { $a = ak_email_setel()['admin']; return is_email($a) ? $a : get_option('admin_email'); }
add_filter('pre_option_admin_email', function ($v) { $a = ak_email_setel()['admin']; return is_email($a) ? $a : $v; });

/* ---------- Pengiriman ---------- */
/* Catatan lokal: berkas .php yang langsung "exit" supaya isinya tidak bisa dibuka lewat browser */
function ak_email_catat($status, $atts) {
    $f = WP_CONTENT_DIR . '/EMAIL-LOKAL-kotak.php';
    if (!file_exists($f)) file_put_contents($f, "<?php exit; ?>\n");
    $ke = is_array($atts['to']) ? implode(', ', $atts['to']) : $atts['to'];
    file_put_contents($f, "\n===== " . wp_date('Y-m-d H:i:s') . " | $status\nKepada: $ke\nJudul: {$atts['subject']}\n" . trim(preg_replace('/\s*\n\s*\n+/', "\n", wp_strip_all_tags(preg_replace('#<style.*?</style>#s', '', $atts['message'])))) . "\n", FILE_APPEND);
}
add_filter('pre_wp_mail', function ($hasil, $atts) {
    $ke = is_array($atts['to']) ? $atts['to'] : explode(',', (string) $atts['to']);
    $contoh = !array_filter($ke, fn($a) => !preg_match('/\.test>?\s*$/i', $a));   // akun contoh: jangan dikirim
    if (ak_email_setel()['sandi'] === '' || $contoh) { ak_email_catat($contoh ? 'TIDAK DIKIRIM (alamat contoh)' : 'TIDAK DIKIRIM (sandi email belum diisi)', $atts); return true; }
    return $hasil;
}, 10, 2);
add_action('phpmailer_init', function ($m) {
    $s = ak_email_setel();
    if ($s['sandi'] === '') return;
    $m->isSMTP(); $m->Host = $s['host']; $m->Port = (int) $s['port']; $m->SMTPSecure = (int) $s['port'] === 465 ? 'ssl' : 'tls';
    // PHP di Playground tidak membawa daftar sertifikat: pakai milik WordPress (verifikasi sertifikat tetap aktif)
    $ca = ABSPATH . WPINC . '/certificates/ca-bundle.crt';
    if (!ini_get('openssl.cafile') && is_readable($ca)) $m->SMTPOptions = ['ssl' => ['cafile' => $ca, 'verify_peer' => true, 'verify_peer_name' => true]];
    $m->SMTPAuth = true; $m->Username = $s['user']; $m->Password = $s['sandi']; $m->Timeout = 20;
    $m->setFrom($s['user'], get_bloginfo('name'), false);
});
add_filter('wp_mail_from', function ($d) { $u = ak_email_setel()['user']; return is_email($u) ? $u : $d; });
add_filter('wp_mail_from_name', function () { return get_bloginfo('name'); });
add_filter('woocommerce_email_from_address', function ($d) { $u = ak_email_setel()['user']; return is_email($u) ? $u : $d; });
add_action('wp_mail_failed', function ($e) { $d = (array) $e->get_error_data(); ak_email_catat('GAGAL: ' . $e->get_error_message(), ['to' => $d['to'] ?? '', 'subject' => $d['subject'] ?? '', 'message' => '']); });

/* ---------- Akun baru: pelanggan menerima email bawaan WooCommerce, admin menerima pemberitahuan ini ---------- */
add_filter('woocommerce_email_enabled_customer_new_account', '__return_true');
add_action('woocommerce_created_customer', function ($id) {
    $u = get_userdata($id); if (!$u) return;
    wp_mail(ak_email_admin(), '[' . get_bloginfo('name') . '] Akun baru: ' . $u->display_name,
        "Ada akun pelanggan baru.\n\nNama: {$u->display_name}\nEmail: {$u->user_email}\nWhatsApp: " . (get_user_meta($id, 'billing_phone', true) ?: '-') . "\nWaktu: " . wp_date('j F Y H:i'));
}, 30);

/* ---------- Pesanan: satu ke pelanggan, satu ke admin ---------- */
foreach (['new_order', 'cancelled_order', 'failed_order'] as $ak_id) add_filter('woocommerce_email_recipient_' . $ak_id, function () { return ak_email_admin(); });
foreach (['new_order', 'customer_on_hold_order', 'customer_processing_order', 'customer_completed_order'] as $ak_id) add_filter('woocommerce_email_enabled_' . $ak_id, '__return_true');

/* ---------- Judul email berbahasa Indonesia ---------- */
foreach ([
    'new_order'                 => ['[{site_title}] Pesanan baru #{order_number}', 'Pesanan baru #{order_number}'],
    'customer_on_hold_order'    => ['[{site_title}] Pesanan #{order_number} menunggu pembayaran', 'Terima kasih atas pesanan Anda'],
    'customer_processing_order' => ['[{site_title}] Pesanan #{order_number} sedang diproses', 'Pembayaran diterima'],
    'customer_completed_order'  => ['[{site_title}] Pesanan #{order_number} selesai', 'Pesanan Anda selesai'],
    'customer_new_account'      => ['Selamat datang di {site_title}', 'Akun Anda sudah aktif'],
] as $ak_id => [$ak_judul, $ak_kepala]) {
    add_filter('woocommerce_email_subject_' . $ak_id, function ($t, $obj = null, $email = null) use ($ak_judul) { return $email ? $email->format_string($ak_judul) : $t; }, 10, 3);
    add_filter('woocommerce_email_heading_' . $ak_id, function ($t, $obj = null, $email = null) use ($ak_kepala) { return $email ? $email->format_string($ak_kepala) : $t; }, 10, 3);
}

/* ---------- Setelah masuk: ke beranda ---------- */
/* Pengecualian: masuk di tengah pembayaran tetap kembali ke pembayaran, dan tautan ke halaman admin tertentu tetap dihormati. */
add_filter('woocommerce_login_redirect', function ($ke) {
    return (strpos($ke, wc_get_checkout_url()) === 0) ? $ke : home_url('/');
}, 99);
add_filter('login_redirect', function ($ke, $minta, $user) {
    if (!$user instanceof WP_User) return $ke;
    $halaman_admin_tertentu = $minta && strpos($minta, admin_url()) === 0 && $minta !== admin_url() && user_can($user, 'manage_options');
    return $halaman_admin_tertentu ? $ke : home_url('/');
}, 99, 3);
add_filter('woocommerce_registration_redirect', function () { return add_query_arg('baru', '1', home_url('/')); }, 99);
add_action('wp_body_open', function () {
    if (isset($_GET['baru']) && is_user_logged_in()) echo '<p class="ak-selamat" role="status">Akun Anda sudah dibuat. Selamat berbelanja, ' . esc_html(wp_get_current_user()->display_name) . '.</p>';   // phpcs:ignore WordPress.Security.NonceVerification
});

/* ---------- Isi email berbahasa Indonesia ---------- */
add_filter('gettext', function ($t, $text) {
    static $m = [
        'Hi %s,' => 'Halo %s,', 'Hi,' => 'Halo,',
        'Thanks for creating an account on %s. Here’s a copy of your user details.' => 'Terima kasih sudah membuat akun di %s. Berikut data akun Anda.',
        'Username: <b>%s</b>' => 'Nama pengguna: <b>%s</b>',
        'You can access your account area to view orders, change your password, and more via the link below:' => 'Lewat halaman akun, Anda bisa melihat pesanan, mengganti kata sandi, dan lainnya:',
        'You’ve received a new order from %s:' => 'Ada pesanan baru dari %s:', 'You’ve received the following order from %s:' => 'Ada pesanan dari %s:',
        'We’ve received your order and it’s currently on hold until we can confirm your payment has been processed.' => 'Pesanan Anda sudah kami terima dan menunggu pembayaran dikonfirmasi.',
        'Just to let you know &mdash; we’ve received your order, and it is now being processed.' => 'Pembayaran sudah kami terima dan pesanan Anda sedang diproses.',
        'We have finished processing your order.' => 'Pesanan Anda sudah selesai diproses.',
        'Here’s a reminder of what you’ve ordered:' => 'Berikut rincian pesanan Anda:',
        'Order summary' => 'Ringkasan pesanan', 'Order #%s' => 'Pesanan #%s', '[Order #%s]' => '[Pesanan #%s]',
        'Process your orders on the go. %1$sGet the app%2$s.' => '',
    ];
    return $m[$text] ?? $t;
}, 34, 2);
foreach ([
    'new_order'                 => '',
    'customer_on_hold_order'    => 'Terima kasih! Bila ada pertanyaan tentang pesanan, hubungi kami di {store_email}.',
    'customer_processing_order' => 'Terima kasih! Bila ada pertanyaan tentang pesanan, hubungi kami di {store_email}.',
    'customer_completed_order'  => 'Terima kasih sudah berbelanja. Tuhan memberkati.',
    'customer_new_account'      => 'Sampai jumpa di toko kami.',
] as $ak_id => $ak_teks) add_filter('woocommerce_email_additional_content_' . $ak_id, function ($t, $obj = null, $email = null) use ($ak_teks) { return $email ? $email->format_string($ak_teks) : $t; }, 10, 3);

/* ---------- Email ke pelanggan hanya memuat alamat pengiriman (email admin tetap lengkap) ---------- */
add_action('woocommerce_email', function ($mailer) {
    remove_action('woocommerce_email_customer_details', [$mailer, 'email_addresses'], 20);
    add_action('woocommerce_email_customer_details', function ($order, $ke_admin = false, $teks_polos = false) use ($mailer) {
        if ($ke_admin) { $mailer->email_addresses($order, $ke_admin, $teks_polos); return; }
        $alamat = $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address();
        $telp = $order->get_shipping_phone() ?: $order->get_billing_phone();
        if ($teks_polos) { echo "\nAlamat pengiriman\n" . wp_strip_all_tags(str_replace('<br/>', "\n", $alamat)) . ($telp ? "\n" . $telp : '') . "\n"; return; }
        echo '<h2>Alamat pengiriman</h2><address style="padding:12px;border:1px solid #e5e5e5;font-style:normal;margin-bottom:40px">' . wp_kses_post($alamat) . ($telp ? '<br/>' . esc_html($telp) : '') . '</address>';
    }, 20, 3);
});
