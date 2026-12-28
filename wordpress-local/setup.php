<?php
// Setup situs Anugerah Store. Aman dijalankan berulang.
// Ganti nilai berikut sebelum dipakai sungguhan.
$WA = '6281234567890';          // nomor WhatsApp toko (tanpa +)
$NAMA = 'Anugerah Store';        // nama toko sementara

require_once '/wordpress/wp-load.php';
if (!class_exists('WC_Product_Simple')) { echo 'WooCommerce belum aktif'; return; }
kses_remove_filters();                       // konten halaman memuat <svg>
// Pengaturan dan isi awal HANYA dipasang sekali. Perubahan Anda di wp-admin atau /pengelola/ tidak ditimpa saat server dinyalakan ulang.
$ak_awal = !get_option('ak_menu_akun_id');

// Tema aktif: Blocksy
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if (!is_plugin_active('blocksy-companion/blocksy-companion.php')) { activate_plugin('blocksy-companion/blocksy-companion.php'); }
switch_theme('anugerah-blocksy');
add_option('ak_wa', $WA);   // nomor WhatsApp admin diubah di /pengelola/, jangan ditimpa
if ($ak_awal) {   // ===== isi awal, sekali saja =====
update_option('permalink_structure', '/%postname%/');
update_option('blogname', $NAMA);
update_option('blogdescription', 'Alkitab, buku rohani, perhiasan, dan merchandise untuk keluarga Kristen');
update_option('timezone_string', 'Asia/Jakarta');
update_option('woocommerce_currency', 'IDR');
update_option('woocommerce_weight_unit', 'kg');
update_option('woocommerce_dimension_unit', 'cm');
update_option('woocommerce_price_num_decimals', '0');
update_option('woocommerce_price_thousand_sep', '.');   // gaya Rupiah: Rp210.000
update_option('woocommerce_price_decimal_sep', ',');
update_option('woocommerce_default_country', 'ID');
update_option('woocommerce_onboarding_profile', ['skipped' => true]);
update_option('woocommerce_coming_soon', 'no');

// Bersihkan sisa contoh sebelumnya (produk gorengan dan kategorinya)
$old = get_posts(['post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1,
    'meta_query' => [['key' => '_sku', 'value' => 'GRG-', 'compare' => 'LIKE']]]);
foreach ($old as $o) wp_delete_post($o->ID, true);
foreach (['Klasik', 'Isi & Crispy', 'Manis', 'Paket Hemat'] as $n) {
    $t = term_exists($n, 'product_cat'); if ($t) wp_delete_term((int)$t['term_id'], 'product_cat');
}
foreach ([get_page_by_path('sample-page'), get_page_by_path('hello-world', OBJECT, 'post')] as $p) {
    if ($p) wp_delete_post($p->ID, true);
}

// ---------- Beranda ----------
$kat = [['Alkitab','alkitab'],['Buku Rohani','buku-rohani'],['Perhiasan Rohani','perhiasan-rohani'],['Merchandise','merchandise'],['Dekorasi Rumah','dekorasi-rumah'],['Paket Hadiah','paket-hadiah']];
$ikon = function_exists('ak_icons') ? ak_icons() : [];
$tiles = '';
$wakil = ['alkitab' => 'ALK-001', 'buku-rohani' => 'BKU-001', 'perhiasan-rohani' => 'PRH-001', 'merchandise' => 'MRC-003', 'dekorasi-rumah' => 'DKR-002', 'paket-hadiah' => 'PKT-001'];
$illu = function_exists('ak_illu') ? ak_illu() : [];
foreach ($kat as [$n, $slug]) {
    $t = get_term_by('slug', $slug, 'product_cat');
    $jml = $t ? (int)$t->count : 0;
    $gambar = $illu[$wakil[$slug] ?? ''] ?? '';
    $tiles .= '<a class="ak-tile" href="/product-category/' . $slug . '/"><span class="ak-tile__img ak-tile__img--illu">' . $gambar . '</span><span class="ak-tile__label"><strong>' . $n . '</strong><small>' . $jml . ' Produk</small></span></a>';
}
$ic = function ($d) { return '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width=".9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>'; };
$tile = [
    ['Alkitab', 'alkitab', 'linear-gradient(135deg,#efe8d8,#d6c9a8)', $ikon['Alkitab'] ?? ''],
    ['Perhiasan', 'perhiasan-rohani', 'linear-gradient(135deg,#eee6e2,#d6c6c0)', $ikon['Perhiasan Rohani'] ?? ''],
    ['Merchandise', 'merchandise', 'linear-gradient(135deg,#e5eae7,#c9d6cf)', $ikon['Merchandise'] ?? ''],
    ['Hadiah', 'paket-hadiah', 'linear-gradient(135deg,#f1e6d9,#dfc7a8)', $ikon['Paket Hadiah'] ?? ''],
];
$hero4 = '';
foreach ($tile as [$n, $slug, $bg, $path]) {
    $hero4 .= '<a class="ak-ht" href="/product-category/' . $slug . '/" style="background:' . $bg . '"><i class="ak-ht__ico">' . $ic($path) . '</i><span>' . $n . '</span></a>';
}
// Ilustrasi banner (vektor): matahari terbit, bukit, dan salib. Ganti dengan foto lewat editor kapan saja.
$scene = '<svg class="ak-scene" viewBox="0 0 600 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><defs><linearGradient id="sk" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ece6da"/><stop offset=".7" stop-color="#f6e7c4"/><stop offset="1" stop-color="#f3d9a0"/></linearGradient><radialGradient id="sn" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#fffaf0"/><stop offset=".35" stop-color="#fbe9b8" stop-opacity=".85"/><stop offset="1" stop-color="#fbe9b8" stop-opacity="0"/></radialGradient></defs><rect width="600" height="600" fill="url(#sk)"/><circle cx="300" cy="330" r="300" fill="url(#sn)"/><g fill="#fff" opacity=".22"><path d="M300 330L120 0h70z"/><path d="M300 330L250 0h60z"/><path d="M300 330L380 0h60z"/><path d="M300 330L520 0h70z"/><path d="M300 330L0 150v70z"/><path d="M300 330L600 180v70z"/></g><path d="M0 430Q130 380 260 420T600 400V600H0z" fill="#d9c9a2"/><path d="M0 480Q170 430 340 470T600 450V600H0z" fill="#b9a67a"/><path d="M0 540Q200 500 400 530T600 520V600H0z" fill="#8f7d58"/><g fill="#4a402b"><rect x="292" y="262" width="16" height="190" rx="2"/><rect x="256" y="300" width="88" height="15" rx="2"/></g></svg>';

// Adegan ilustrasi untuk banner tambahan: langit gradien, sinar, dan satu simbol besar.
$adegan = function ($n, $c1, $c2, $glow, $path, $stroke) {
    return '<svg class="ak-scene" viewBox="0 0 600 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><defs><linearGradient id="s' . $n . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient><radialGradient id="g' . $n . '" cx="50%" cy="48%" r="50%"><stop offset="0" stop-color="' . $glow . '" stop-opacity=".9"/><stop offset="1" stop-color="' . $glow . '" stop-opacity="0"/></radialGradient></defs><rect width="600" height="600" fill="url(#s' . $n . ')"/><circle cx="300" cy="290" r="300" fill="url(#g' . $n . ')"/><g fill="#fff" opacity=".16"><path d="M300 290L110 0h70z"/><path d="M300 290L400 0h70z"/><path d="M300 290L600 120v80z"/><path d="M300 290L0 210v80z"/></g><circle cx="300" cy="290" r="170" fill="#fff" opacity=".35"/><g transform="translate(138 128) scale(6.75)" fill="none" stroke="' . $stroke . '" stroke-width=".85" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></g></svg>';
};
$scene2 = $adegan(2, '#f3e2d6', '#e6bfa6', '#fff3e6', $ikon['Paket Hadiah'] ?? '', '#8a4b2a');
$scene3 = $adegan(3, '#e1ebe6', '#b9d0c6', '#f2fbf6', 'M7 8h15l19 19-14 14L8 22z M15 15h.01', '#2f6b57');
$banner = function ($judul, $lead, $tombol, $url, $scene) {
    return '<!-- wp:columns {"isStackedOnMobile":true,"className":"ak-banner","style":{"spacing":{"blockGap":{"top":"0","left":"0"}}},"align":"full"} --><div class="wp-block-columns alignfull is-layout-flex ak-banner">'
    . '<!-- wp:column {"className":"ak-banner__text"} --><div class="wp-block-column ak-banner__text"><!-- wp:heading --><h2 class="wp-block-heading">' . $judul . '</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"ak-lead"} --><p class="ak-lead">' . $lead . '</p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"gold","textColor":"white"} --><div class="wp-block-button"><a class="wp-block-button__link has-white-color has-gold-background-color has-text-color has-background wp-element-button" href="' . $url . '">' . $tombol . '</a></div><!-- /wp:button --></div><!-- /wp:buttons --></div><!-- /wp:column -->'
    . '<!-- wp:column {"className":"ak-banner__art"} --><div class="wp-block-column ak-banner__art"><!-- wp:html -->' . $scene . '<!-- /wp:html --></div><!-- /wp:column --></div><!-- /wp:columns -->';
};
$slide2 = $banner('Paket hadiah', 'Untuk baptis, ulang tahun, dan pernikahan. Isi paket sudah dipilihkan dan dikemas dalam satu kotak.', 'Lihat paket hadiah', '/product-category/paket-hadiah/', $scene2);
$slide3 = $banner('Sedang diskon', 'Pilihan Alkitab, perhiasan, dan merchandise dengan potongan harga hingga 18%.', 'Lihat diskon', '#sedang-diskon', $scene3);

$beranda = <<<HTML
<!-- wp:columns {"isStackedOnMobile":true,"className":"ak-banner","style":{"spacing":{"blockGap":{"top":"0","left":"0"}}},"align":"full"} -->
<div class="wp-block-columns alignfull is-layout-flex ak-banner">
<!-- wp:column {"className":"ak-banner__text"} --><div class="wp-block-column ak-banner__text"><!-- wp:heading --><h2 class="wp-block-heading">Perlengkapan rohani</h2><!-- /wp:heading --><!-- wp:paragraph {"className":"ak-lead"} --><p class="ak-lead">Alkitab, buku renungan, perhiasan, merchandise, dan paket hadiah untuk keluarga Kristen.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p><span class="ak-hl">Pesanan masuk sebelum jam 14.00 dikemas pada hari yang sama.</span></p><!-- /wp:paragraph --><!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button {"backgroundColor":"gold","textColor":"white"} --><div class="wp-block-button"><a class="wp-block-button__link has-white-color has-gold-background-color has-text-color has-background wp-element-button" href="/shop/">Belanja sekarang</a></div><!-- /wp:button --></div><!-- /wp:buttons --><!-- wp:paragraph {"className":"ak-contact"} --><p class="ak-contact">WhatsApp [ak_wa_teks] &middot; setiap hari 08.00 - 20.00</p><!-- /wp:paragraph --></div><!-- /wp:column -->
<!-- wp:column {"className":"ak-banner__art"} --><div class="wp-block-column ak-banner__art"><!-- wp:html -->{$scene}<!-- /wp:html --></div><!-- /wp:column -->
</div>
<!-- /wp:columns -->
{$slide2}
{$slide3}

<!-- wp:group {"style":{"spacing":{"padding":{"left":"1.25rem","right":"1.25rem"}}},"layout":{"type":"constrained","contentSize":"1080px"}} -->
<div class="wp-block-group" style="padding-left:1.25rem;padding-right:1.25rem">
<!-- wp:heading {"textAlign":"center","level":3,"className":"ak-title"} --><h3 class="wp-block-heading has-text-align-center ak-title">Renungan Harian</h3><!-- /wp:heading -->
<!-- wp:shortcode -->[renungan_harian]<!-- /wp:shortcode -->

<!-- wp:html --><div class="ak-hero-tiles">{$hero4}</div><!-- /wp:html -->


<!-- wp:heading {"textAlign":"center","level":3,"className":"ak-title"} --><h3 class="wp-block-heading has-text-align-center ak-title">Produk Pilihan</h3><!-- /wp:heading -->
<!-- wp:group {"className":"ak-slide-me"} --><div class="wp-block-group ak-slide-me"><!-- wp:shortcode -->[products limit="12" columns="4" visibility="featured"]<!-- /wp:shortcode --></div><!-- /wp:group -->

<!-- wp:heading {"textAlign":"center","level":3,"className":"ak-title"} --><h3 class="wp-block-heading has-text-align-center ak-title" id="sedang-diskon">Sedang Diskon</h3><!-- /wp:heading -->
<!-- wp:group {"className":"ak-slide-me"} --><div class="wp-block-group ak-slide-me"><!-- wp:shortcode -->[products limit="12" columns="4" on_sale="true"]<!-- /wp:shortcode --></div><!-- /wp:group -->

<!-- wp:heading {"textAlign":"center","level":3,"className":"ak-title"} --><h3 class="wp-block-heading has-text-align-center ak-title">Telusuri Kategori</h3><!-- /wp:heading -->
<!-- wp:html --><div class="ak-cats ak-slide-me">{$tiles}</div><!-- /wp:html -->
</div>
<!-- /wp:group -->
HTML;

$home = get_page_by_path('beranda');
$args = ['post_title' => 'Beranda', 'post_name' => 'beranda', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => $beranda];
if ($home) { $args['ID'] = $home->ID; wp_update_post($args); $home_id = $home->ID; }
else { $home_id = wp_insert_post($args); }
update_option('show_on_front', 'page');
update_option('page_on_front', $home_id);
$shop = get_page_by_path('shop');
if ($shop) { wp_update_post(['ID' => $shop->ID, 'post_title' => 'Toko']); update_option('woocommerce_shop_page_id', $shop->ID); }

// ---------- Halaman pendukung (isi contoh, ganti dengan data toko sebenarnya) ----------
$halaman = [
 'tentang-kami' => ['Tentang Kami', '<!-- wp:paragraph --><p>Anugerah Store menyediakan Alkitab, buku rohani, perhiasan, merchandise, dan paket hadiah untuk keluarga Kristen.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Halaman ini masih berisi teks contoh. Ganti dengan cerita toko Anda: sejak kapan berjualan, siapa yang mengelola, dan bagaimana produk dipilih.</p><!-- /wp:paragraph -->'],
 'faq' => ['FAQ', '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Bagaimana cara memesan?</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Pilih produk, masukkan ke keranjang, isi alamat, lalu bayar lewat transfer bank.</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Berapa ongkos kirimnya?</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Ongkos kirim dihitung dari berat, ukuran, provinsi tujuan, dan ekspedisi yang dipilih. [ak_promo].</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Metode pembayaran apa yang tersedia?</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Transfer bank. Unggah bukti transfer di halaman pesanan dalam 12 jam; pesanan diproses setelah kami verifikasi.</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Bisa memesan dalam jumlah besar untuk gereja?</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Bisa. Hubungi kami lewat WhatsApp untuk harga dan pemesanan khusus.</p><!-- /wp:paragraph -->'],
 'renungan-harian' => ['Renungan Harian', '<!-- wp:shortcode -->[renungan_harian]<!-- /wp:shortcode --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Sepekan ke depan</h3><!-- /wp:heading --><!-- wp:shortcode -->[renungan_pekan]<!-- /wp:shortcode -->'],
 'kontak' => ['Kontak', '<!-- wp:paragraph --><p>Hubungi kami lewat WhatsApp di [ak_wa_link]. Jam layanan setiap hari 08.00 - 20.00.</p><!-- /wp:paragraph -->'],
];
foreach ($halaman as $slug => [$judul, $isi]) {
    $ex = get_page_by_path($slug);
    $a2 = ['post_title' => $judul, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => $isi];
    if ($ex) { $a2['ID'] = $ex->ID; wp_update_post($a2); } else { wp_insert_post($a2); }
}

// ---------- Pengiriman: ekspedisi per berat/ukuran (mu-plugins/toko-ekspedisi.php), gratis ongkir min. Rp300.000 (angka contoh) ----------
$zone = null;
foreach (WC_Shipping_Zones::get_zones() as $z) {
    if (in_array($z['zone_name'], ['Area antar', 'Seluruh Indonesia'], true)) $zone = new WC_Shipping_Zone($z['id']);
}
if (!$zone) { $zone = new WC_Shipping_Zone(); $zone->add_location('ID', 'country'); }
$zone->set_zone_name('Seluruh Indonesia'); $zone->save();
$have = [];
foreach ($zone->get_shipping_methods() as $m) $have[$m->id] = $m->instance_id;
if (isset($have['flat_rate'])) $zone->delete_shipping_method($have['flat_rate']);      // diganti pilihan ekspedisi
if (!isset($have['ak_ekspedisi'])) $zone->add_shipping_method('ak_ekspedisi');
if (!isset($have['free_shipping'])) $have['free_shipping'] = $zone->add_shipping_method('free_shipping');
update_option('woocommerce_free_shipping_' . $have['free_shipping'] . '_settings', ['title' => 'Gratis ongkir', 'requires' => 'min_amount', 'min_amount' => '300000']);

// ---------- Pembayaran: transfer bank (rekening contoh, ganti sebelum dipakai) ----------
update_option('woocommerce_bacs_settings', ['enabled' => 'yes', 'title' => 'Transfer bank', 'description' => 'Transfer ke rekening toko. Pesanan diproses setelah pembayaran diterima.', 'instructions' => 'Mohon transfer sesuai total pesanan, lalu unggah bukti di halaman pesanan dalam 12 jam.']);
update_option('woocommerce_bacs_accounts', [['account_name' => $NAMA, 'account_number' => '0000000000', 'bank_name' => 'Bank (ganti)', 'sort_code' => '', 'iban' => '', 'bic' => '']]);
update_option('woocommerce_cod_settings', ['enabled' => 'no']);


// ---------- Konfigurasi Blocksy: header ala toko (promo, hamburger kiri, logo tengah, ikon kanan) ----------
$row = function ($id, $start = [], $middle = [], $end = []) {
    return ['id' => $id, 'placements' => [
        ['id' => 'start', 'items' => $start], ['id' => 'middle', 'items' => $middle], ['id' => 'end', 'items' => $end],
        ['id' => 'start-middle', 'items' => []], ['id' => 'end-middle', 'items' => []]]];
};
$promo = '<p>[ak_promo]</p>';
$device = function () use ($row) {
    return [
        $row('top-row', [], ['text']),
        $row('middle-row', ['trigger'], ['logo'], ['text~4', 'account', 'cart']),
        $row('bottom-row'),
        ['id' => 'offcanvas', 'placements' => [['id' => 'start', 'items' => ['text~3', 'mobile-menu', 'text~2']]]],
    ];
};
// Menu dropdown ikon akun (pelanggan yang sudah masuk): Dasbor, Pesanan, Alamat, Detail akun. "Keluar" ditambah oleh Blocksy.
$mk = wp_get_nav_menu_object('Menu Akun');
$mk_id = $mk ? $mk->term_id : wp_create_nav_menu('Menu Akun');
if ($mk_id && !is_wp_error($mk_id)) {
    foreach ((array) wp_get_nav_menu_items($mk_id) as $mi) { wp_delete_post($mi->ID, true); }
    $akun_url = wc_get_page_permalink('myaccount');
    foreach ([['Dasbor', $akun_url], ['Pesanan', wc_get_endpoint_url('orders', '', $akun_url)], ['Alamat', wc_get_endpoint_url('edit-address', '', $akun_url)], ['Detail akun', wc_get_endpoint_url('edit-account', '', $akun_url)]] as [$t, $u]) {
        wp_update_nav_menu_item($mk_id, 0, ['menu-item-title' => $t, 'menu-item-url' => $u, 'menu-item-status' => 'publish', 'menu-item-type' => 'custom']);
    }
}
update_option('show_avatars', '0');   // tanpa Gravatar: tidak ada permintaan ke pihak ketiga dan tidak membocorkan hash email pelanggan
set_theme_mod('header_placements', [
    'current_section' => 'type-1',
    'sections' => [[
        'id' => 'type-1', 'mode' => 'placements', 'settings' => [],
        'items' => [
            ['id' => 'text', 'values' => ['header_text' => $promo]],
            ['id' => 'text~4', 'values' => ['header_text' => '[ak_searchdrop]', 'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true]]],
            ['id' => 'text~3', 'values' => ['header_text' => '[ak_sidesearch]', 'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true]]],
            ['id' => 'text~2', 'values' => ['header_text' => '[ak_sidecontact]', 'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true]]],
            ['id' => 'account', 'values' => ['loggedin_media' => 'icon', 'account_loggedin_icon' => 'type-1', 'dropdown_items' => [
                ['id' => 'user_info', 'enabled' => true, 'account_user_info_display_name' => '{first_name} {last_name}', 'account_user_info_additional_fields' => '{user_email}', 'has_account_dropdown_avatar' => 'no'],
                ['id' => 'divider', 'enabled' => true],
                ['id' => 'menu', 'enabled' => true, 'menu' => (string) $mk_id],
                ['id' => 'divider', 'enabled' => true],
                ['id' => 'logout', 'enabled' => true, 'label' => 'Keluar'],
            ]]],
            ['id' => 'offcanvas', 'values' => ['offcanvas_behavior' => 'panel', 'side_panel_position' => 'left', 'side_panel_width' => ['desktop' => '300px', 'tablet' => '300px', 'mobile' => '85vw']]],
        ],
        'desktop' => $device(), 'mobile' => $device(),
    ]],
]);
set_theme_mod('maxSiteWidth', 1080);

// Menu samping (hamburger): judul "Kategori Belanja", kategori, lalu halaman. Dibangun ulang tiap setup.
$menu = wp_get_nav_menu_object('Menu Utama');
$menu_id = $menu ? $menu->term_id : wp_create_nav_menu('Menu Utama');
if ($menu_id && !is_wp_error($menu_id)) {
    foreach ((array) wp_get_nav_menu_items($menu_id) as $mi) { wp_delete_post($mi->ID, true); }
    $add = function ($title, $url, $kelas = '') use ($menu_id) {
        return wp_update_nav_menu_item($menu_id, 0, ['menu-item-title' => $title, 'menu-item-url' => $url[0] === '#' ? $url : home_url($url), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-classes' => $kelas]);
    };
    $add('Kategori Belanja', '#', 'ak-menu-heading');
    foreach ([['Alkitab','alkitab'],['Buku Rohani','buku-rohani'],['Perhiasan Rohani','perhiasan-rohani'],['Merchandise','merchandise'],['Dekorasi Rumah','dekorasi-rumah'],['Paket Hadiah','paket-hadiah']] as [$n, $sl]) { $add($n, '/product-category/' . $sl . '/'); }
    $add('Renungan Harian', '/renungan-harian/'); $add('Tentang Kami', '/tentang-kami/'); $add('FAQ', '/faq/');
}
$locs = get_nav_menu_locations(); $locs['menu_1'] = $menu_id; $locs['menu_mobile'] = $menu_id; set_theme_mod('nav_menu_locations', $locs);


// Footer: tautan kecil + hak cipta (tanpa kredit tema)
$fcols = function ($cols) { return $cols; };
set_theme_mod('footer_placements', [
    'current_section' => 'type-1',
    'sections' => [[
        'id' => 'type-1', 'mode' => 'columns', 'settings' => [],
        'rows' => [
            ['id' => 'top-row', 'columns' => [[], [], []]],
            ['id' => 'middle-row', 'columns' => [[], [], []]],
            ['id' => 'bottom-row', 'columns' => [['menu', 'copyright']]],
        ],
        'items' => [['id' => 'copyright', 'values' => ['copyright_text' => '© {current_year} ' . $NAMA . '. Semua hak dilindungi.']]],
    ]],
]);
$fm = wp_get_nav_menu_object('Menu Footer');
$fm_id = $fm ? $fm->term_id : wp_create_nav_menu('Menu Footer');
if ($fm_id && !is_wp_error($fm_id) && !wp_get_nav_menu_items($fm_id)) {
    foreach ([['Tentang Kami', '/tentang-kami/'], ['FAQ', '/faq/'], ['Kontak', '/kontak/'], ['Semua Produk', '/shop/']] as [$t, $u]) {
        wp_update_nav_menu_item($fm_id, 0, ['menu-item-title' => $t, 'menu-item-url' => home_url($u), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom']);
    }
}
$locs = get_nav_menu_locations(); $locs['footer'] = $fm_id; set_theme_mod('nav_menu_locations', $locs);

// Halaman Beranda: lebar penuh tanpa judul halaman
if (!empty($home_id)) {
    update_post_meta($home_id, 'blocksy_post_meta_options', ['page_structure_type' => 'type-4', 'content_style_source' => 'custom', 'content_style' => 'wide', 'content_area_spacing' => 'none', 'has_hero_section' => 'disabled']);
}


// ---------- Keranjang dan Checkout: versi klasik (shortcode) agar bisa digayakan seperti toko acuan ----------
foreach (['cart' => ['[woocommerce_cart]', 'Keranjang'], 'checkout' => ['[woocommerce_checkout]', 'Pembayaran']] as $k => [$sc, $judul]) {
    $pid = wc_get_page_id($k);
    if ($pid > 0) {
        wp_update_post(['ID' => $pid, 'post_title' => $judul, 'post_content' => '<!-- wp:shortcode -->' . $sc . '<!-- /wp:shortcode -->']);
        update_post_meta($pid, 'blocksy_post_meta_options', ['page_structure_type' => 'type-4', 'has_hero_section' => 'disabled']);
    }
}
update_option('woocommerce_checkout_privacy_policy_text', 'Data pribadi Anda hanya dipakai untuk memproses pesanan dan mendukung pengalaman berbelanja di situs ini, sesuai [privacy_policy].');
update_option('woocommerce_registration_privacy_policy_text', 'Data pribadi Anda dipakai untuk mendukung pengalaman Anda di situs ini dan untuk keperluan yang dijelaskan dalam [privacy_policy].');
// ---------- Pendaftaran pelanggan ----------
update_option('woocommerce_enable_myaccount_registration', 'yes');   // izinkan pelanggan membuat akun
update_option('woocommerce_registration_generate_username', 'yes');  // nama pengguna dibuat otomatis dari email
update_option('woocommerce_registration_generate_password', 'no');   // pelanggan memilih kata sandinya sendiri
update_option('woocommerce_enable_guest_checkout', 'yes');           // tetap boleh belanja tanpa akun
update_option('woocommerce_enable_checkout_login_reminder', 'yes');
$akun_id = wc_get_page_id('myaccount');
if ($akun_id > 0) wp_update_post(['ID' => $akun_id, 'post_title' => 'Akun Saya']);
$daftar = get_page_by_path('daftar');
$dargs = ['post_title' => 'Daftar Akun', 'post_name' => 'daftar', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '<!-- wp:shortcode -->[ak_daftar]<!-- /wp:shortcode -->'];
if ($daftar) { $dargs['ID'] = $daftar->ID; wp_update_post($dargs); $daftar_id = $daftar->ID; } else { $daftar_id = wp_insert_post($dargs); }
update_post_meta($daftar_id, 'blocksy_post_meta_options', ['page_structure_type' => 'type-4', 'has_hero_section' => 'disabled']);
if ($akun_id > 0) update_post_meta($akun_id, 'blocksy_post_meta_options', ['page_structure_type' => 'type-4', 'has_hero_section' => 'disabled']);
update_option('date_format', 'j F Y');   // tanggal gaya Indonesia: 27 Desember 2026
// ---------- Pengelola toko: halaman panel, stok, dan tiga akun ----------
update_option('woocommerce_manage_stock', 'yes');
update_option('woocommerce_notify_low_stock_amount', '5');
// stok contoh untuk produk lama yang belum menghitung stok (sekali saja per produk)
foreach (wc_get_products(['limit' => -1, 'status' => 'publish', 'type' => 'simple']) as $pr) {
    if (!$pr->get_manage_stock() && !get_post_meta($pr->get_id(), '_ak_stok_awal', true)) {
        $pr->set_manage_stock(true); $pr->set_stock_quantity(20 + (crc32((string) $pr->get_sku()) % 31)); $pr->save();
        update_post_meta($pr->get_id(), '_ak_stok_awal', 1);
    }
}

if ($mk2 = wp_get_nav_menu_object('Menu Akun')) update_option('ak_menu_akun_id', (int) $mk2->term_id);
}   // ===== akhir isi awal =====

$pg = get_page_by_path('pengelola');
$pargs = ['post_title' => 'Panel Pengelola', 'post_name' => 'pengelola', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '<!-- wp:shortcode -->[ak_panel_pengelola]<!-- /wp:shortcode -->'];
$pg_id = $pg ? $pg->ID : wp_insert_post($pargs);
update_post_meta($pg_id, 'blocksy_post_meta_options', ['page_structure_type' => 'type-4', 'has_hero_section' => 'disabled']);
update_post_meta($pg_id, '_yoast_wpseo_meta-robots-noindex', '1');

// Tiga akun. Kata sandi ACAK, dibuat sekali, disimpan di berkas lokal yang diabaikan git (bukan di kode dan bukan di chat).
$akun = [
    'pelanggan' => ['role' => 'customer',       'email' => 'pelanggan@anugerah.test', 'nama' => ['Pelanggan', 'Contoh'], 'ket' => 'Pelanggan: belanja, lihat pesanan sendiri'],
    'pengelola' => ['role' => 'pengelola_toko', 'email' => 'pengelola@anugerah.test', 'nama' => ['Pengelola', 'Toko'],    'ket' => 'Pengelola toko: tambah stok dan produk di /pengelola/ (tanpa wp-admin)'],
    'sysadmin'  => ['role' => 'administrator',  'email' => function_exists('ak_email_admin') && is_email(ak_email_admin()) && (!($x = email_exists(ak_email_admin())) || $x === username_exists('sysadmin')) ? ak_email_admin() : 'sysadmin@anugerah.test',  'nama' => ['Admin', 'Sistem'],     'ket' => 'Admin sistem: wp-admin penuh untuk pengaturan dan pemasangan'],
];
$token = get_option('ak_akun_berkas');
if (!$token) { $token = wp_generate_password(12, false); update_option('ak_akun_berkas', $token); }
$berkas = WP_CONTENT_DIR . '/AKUN-LOKAL-' . $token . '.php';
$lama = WP_CONTENT_DIR . '/AKUN-LOKAL-' . $token . '.txt';   // format lama, dipindahkan
if (!file_exists($berkas) && file_exists($lama)) file_put_contents($berkas, "<?php exit; ?>\n" . file_get_contents($lama));
if (file_exists($lama)) @unlink($lama);
$simpan = [];
if (is_readable($berkas)) foreach (file($berkas, FILE_IGNORE_NEW_LINES) as $baris) { $c = array_map('trim', explode('|', $baris)); if (count($c) >= 4 && isset($akun[$c[0]])) $simpan[$c[0]] = $c[1]; }
foreach ($akun as $login => $d) {
    $u = get_user_by('login', $login);
    $pw = $simpan[$login] ?? null;
    if (!$u) {                                                      // akun belum ada: buat dengan kata sandi acak
        $pw = wp_generate_password(18, false);
        $uid = wp_insert_user(['user_login' => $login, 'user_pass' => $pw, 'user_email' => $d['email'], 'first_name' => $d['nama'][0], 'last_name' => $d['nama'][1], 'display_name' => implode(' ', $d['nama']), 'role' => $d['role']]);
        $simpan[$login] = $pw;
    } elseif (!$pw) {                                               // akun ada tetapi berkas hilang: setel kata sandi acak baru
        $pw = wp_generate_password(18, false); $uid = $u->ID; wp_set_password($pw, $uid); $simpan[$login] = $pw;
    } else {
        $uid = $u->ID;
        if ($pw[0] !== '(' && !wp_check_password($pw, $u->user_pass, $u->ID)) $simpan[$login] = '(diubah manual, tidak tercatat)';   // dihormati, tidak ditimpa
    }
    if (!is_wp_error($uid)) {
        $wu = new WP_User($uid);
        if (!in_array($d['role'], (array) $wu->roles, true)) $wu->set_role($d['role']);
        if ($d['role'] === 'customer') foreach (['billing_first_name' => $d['nama'][0], 'billing_last_name' => $d['nama'][1], 'billing_email' => $d['email'], 'billing_country' => 'ID'] as $k => $v) add_user_meta($uid, $k, $v, true);   // hanya bila belum ada
    }
}
$isi = "<?php exit; ?>\nAKUN LOKAL (hanya untuk komputer ini)\n"
     . "Berkas ini berisi kata sandi. JANGAN di-commit ke git dan JANGAN ikut diunggah ke hosting. Ganti semua kata sandi saat situs dipasang sungguhan.\n\n"
     . "Format: nama pengguna | kata sandi | peran | email | keterangan\n\n";
foreach ($akun as $login => $d) $isi .= $login . ' | ' . $simpan[$login] . ' | ' . $d['role'] . ' | ' . $d['email'] . ' | ' . $d['ket'] . "\n";
$isi .= "\nMasuk (semua akun): " . home_url('/my-account/') . "\nPanel pengelola: " . home_url('/pengelola/') . "\nWP-admin (hanya admin sistem): " . home_url('/wp-admin/') . "\n"
      . "Catatan: akun 'admin' (kata sandi bawaan Playground) hanya untuk masuk otomatis di mesin lokal ini. Hapus sebelum situs dipasang sungguhan.\n";
file_put_contents($berkas, $isi);

// Halaman status pembayaran
if (!get_page_by_path('bayar')) wp_insert_post(['post_title' => 'Status Pembayaran', 'post_name' => 'bayar', 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => '<!-- wp:shortcode -->[ak_bayar]<!-- /wp:shortcode -->']);

// Email akun admin sistem mengikuti EMAIL-LOKAL.php (bila ada)
if (function_exists('ak_email_admin') && ($s = get_user_by('login', 'sysadmin')) && $s->user_email !== ak_email_admin() && !email_exists(ak_email_admin())) {
    add_filter('send_email_change_email', '__return_false');
    wp_update_user(['ID' => $s->ID, 'user_email' => ak_email_admin()]);
}

// Akun bawaan Playground memakai kata sandi "password": ganti dengan acak (login otomatis tetap bisa lewat LOGIN_OTOMATIS=1)
if (($a = get_user_by('login', 'admin')) && wp_check_password('password', $a->user_pass, $a->ID)) wp_set_password(wp_generate_password(32), $a->ID);

// ---------- Pembaruan versi 2 (sekali) ----------
if ((int) get_option('ak_setup_versi') < 2) {
    $ganti = [
        'WhatsApp 0812 3456 7890' => 'WhatsApp [ak_wa_teks]',
        'Ongkos kirim Rp15.000 ke seluruh Indonesia. Gratis ongkir untuk pembelian di atas Rp300.000.' => 'Ongkos kirim dihitung dari berat, ukuran, provinsi tujuan, dan ekspedisi yang dipilih. [ak_promo].',
        'Transfer bank. Pesanan diproses setelah bukti pembayaran kami terima.' => 'Transfer bank. Unggah bukti transfer di halaman pesanan dalam 12 jam; pesanan diproses setelah kami verifikasi.',
    ];
    foreach (['beranda', 'faq', 'kontak'] as $slug) {
        if (!($h = get_page_by_path($slug))) continue;
        $isi = strtr($h->post_content, $ganti);
        if ($slug === 'kontak') $isi = preg_replace('#<a href="https://wa\.me/\d+">wa\.me/\d+</a>#', '[ak_wa_link]', str_replace('<!-- wp:paragraph --><p>Nomor di atas masih contoh. Ganti dengan nomor toko Anda.</p><!-- /wp:paragraph -->', '', $isi));
        if ($isi !== $h->post_content) wp_update_post(['ID' => $h->ID, 'post_content' => wp_slash($isi)]);
    }
    $hp = get_theme_mod('header_placements');
    if (!empty($hp['sections'])) {
        foreach ($hp['sections'] as &$sec) foreach ($sec['items'] as &$it) if (($it['id'] ?? '') === 'text') $it['values']['header_text'] = '<p>[ak_promo]</p>';
        unset($sec, $it); set_theme_mod('header_placements', $hp);
    }
    $b = get_option('woocommerce_bacs_settings', []); $b['instructions'] = 'Mohon transfer sesuai total pesanan, lalu unggah bukti di halaman pesanan dalam 12 jam.'; update_option('woocommerce_bacs_settings', $b);
    update_option('ak_ayt_online', 'no');   // teks AYT hanya untuk non-komersial: aktifkan di Pengaturan setelah ada izin

    // Halaman kebijakan (DRAF, tinjau sebelum dipakai)
    $draf = '<!-- wp:paragraph --><p><strong>Draf, belum ditinjau.</strong> Sesuaikan dengan praktik toko Anda.</p><!-- /wp:paragraph -->';
    $p = function (...$x) { $o = ''; foreach ($x as [$j, $t]) $o .= '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">' . $j . '</h3><!-- /wp:heading --><!-- wp:paragraph --><p>' . $t . '</p><!-- /wp:paragraph -->'; return $o; };
    $kebijakan = [
        'syarat-ketentuan' => ['Syarat dan Ketentuan', $p(['Pemesanan', 'Pesanan dicatat setelah Anda menekan Buat pesanan. Stok disisihkan selama 12 jam.'], ['Pembayaran', 'Pembayaran lewat transfer bank dengan unggahan bukti. Tanpa bukti dalam 12 jam, pesanan batal otomatis.'], ['Pengiriman', 'Ongkos kirim dan perkiraan waktu mengikuti ekspedisi yang dipilih. Perkiraan waktu bukan jaminan.'], ['Harga', 'Harga dan ketersediaan dapat berubah sebelum pesanan dibuat.'])],
        'kebijakan-pengembalian' => ['Kebijakan Pengembalian', $p(['Kapan bisa dikembalikan', 'Barang rusak, cacat, atau tidak sesuai pesanan dapat dilaporkan paling lambat 2 x 24 jam setelah diterima, disertai foto atau video saat membuka paket.'], ['Pengembalian dana', 'Setelah disetujui, dana ditransfer ke rekening Anda dalam 7 hari kerja.'], ['Cara melapor', 'Hubungi kami lewat WhatsApp [ak_wa_link] dengan nomor pesanan.'])],
        'kebijakan-privasi' => ['Kebijakan Privasi', $p(['Data yang dikumpulkan', 'Nama, alamat, nomor telepon, email, riwayat pesanan, bukti transfer yang Anda unggah, dan alamat IP.'], ['Penggunaan', 'Untuk memproses dan mengirim pesanan, menghubungi Anda, dan mencegah penyalahgunaan.'], ['Pihak lain', 'Nama, alamat, dan telepon diteruskan ke ekspedisi yang Anda pilih. Email dikirim lewat penyedia email toko. Data tidak dijual.'], ['Hak Anda', 'Anda dapat meminta melihat, memperbaiki, atau menghapus data Anda lewat WhatsApp [ak_wa_link].'])],
    ];
    $footer = wp_get_nav_menu_object('Menu Footer');
    foreach ($kebijakan as $slug => [$judul, $isi]) {
        $h = get_page_by_path($slug);
        $pid = $h ? $h->ID : wp_insert_post(wp_slash(['post_title' => $judul, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => $draf . $isi]));
        if ($footer && !$h) wp_update_nav_menu_item($footer->term_id, 0, ['menu-item-title' => $judul, 'menu-item-url' => home_url("/$slug/"), 'menu-item-status' => 'publish', 'menu-item-type' => 'custom']);
        if ($slug === 'kebijakan-privasi') update_option('wp_page_for_privacy_policy', $pid);
    }
    update_option('ak_setup_versi', 2);
}
flush_rewrite_rules();
echo 'setup selesai';
