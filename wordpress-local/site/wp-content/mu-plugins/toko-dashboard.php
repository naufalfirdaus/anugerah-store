<?php
/**
 * Plugin Name: Toko - Dashboard dan mode staf
 * Description: Menu Ringkasan/Pesanan/Produk dan grafik penjualan di /pengelola/. Akun pengelola dan admin
 *              melihat toko tanpa keranjang dan tombol beli.
 */
if (!defined('ABSPATH')) exit;

function ak_staf() { return is_user_logged_in() && current_user_can('kelola_toko_depan'); }

/* ================= Mode staf: hanya melihat toko ================= */
add_filter('woocommerce_is_purchasable', function ($v) { return (ak_staf() && (!is_admin() || wp_doing_ajax())) ? false : $v; }, 99);
add_filter('woocommerce_product_add_to_cart_text', function ($t) { return ak_staf() ? 'Lihat produk' : $t; }, 99);
add_filter('body_class', function ($c) { if (ak_staf()) $c[] = 'ak-staf'; return $c; });
add_action('template_redirect', function () {
    if (ak_staf() && (is_cart() || (is_checkout() && !is_wc_endpoint_url('order-received')))) { wp_safe_redirect(home_url('/pengelola/')); exit; }
}, 1);
add_filter('woocommerce_account_menu_items', function ($i) { if (ak_staf()) unset($i['orders'], $i['edit-address'], $i['downloads']); return $i; }, 99);

/* Menu akun di header untuk staf: Dasbor membuka dashboard toko, tanpa Pesanan dan Alamat */
add_filter('wp_nav_menu_objects', function ($items, $args) {
    $id = (int) get_option('ak_menu_akun_id');
    if (!$id || !ak_staf() || (int) ($args->menu->term_id ?? $args->menu) !== $id) return $items;
    $akun = untrailingslashit(wc_get_page_permalink('myaccount'));
    foreach ($items as $k => $it) {
        if (preg_match('#/(orders|edit-address)/?$#', $it->url)) unset($items[$k]);
        elseif (untrailingslashit($it->url) === $akun) $it->url = home_url('/pengelola/');
    }
    return $items;
}, 20, 2);
/* Halaman dasbor, pesanan, dan alamat di Akun Saya tidak dipakai staf */
add_action('template_redirect', function () {
    if (ak_staf() && is_account_page() && (!is_wc_endpoint_url() || is_wc_endpoint_url('orders') || is_wc_endpoint_url('view-order') || is_wc_endpoint_url('edit-address'))) { wp_safe_redirect(home_url('/pengelola/')); exit; }
}, 2);

/* ================= Menu dashboard ================= */
function ak_tab_nav() {
    $h = '<nav class="ak-tabnav" aria-label="Menu dashboard">';
    foreach (['ringkasan' => 'Ringkasan', 'pesanan' => 'Pesanan', 'produk' => 'Produk', 'konten' => 'Konten', 'pengaturan' => 'Pengaturan'] as $k => $v) $h .= '<a href="#' . $k . '" data-ke="' . $k . '">' . $v . '</a>';
    return $h . '<span class="ak-tabnav__akun"><a href="' . esc_url(wc_get_endpoint_url('edit-account', '', wc_get_page_permalink('myaccount'))) . '">Detail akun</a><a href="' . esc_url(wc_logout_url()) . '">Keluar</a></span></nav>';
}
function ak_tab_js() {
    // dijalankan sebelum skrip produk; tautan lama (#stok, #tambah-produk, ?ubah=) diarahkan ke menu yang tepat
    return '<script>(function(){
var p=document.querySelector(".ak-panel");if(!p)return;
var nav=p.querySelectorAll(".ak-tabnav a[data-ke]"),isi=p.querySelectorAll(".ak-tab");
function dari(){var h=location.hash.slice(1),q=new URLSearchParams(location.search);
if(h==="ringkasan"||h==="pesanan"||h==="produk"||h==="konten"||h==="pengaturan")return h;
if(h==="stok"||h==="tambah-produk"||h==="ubah-produk")return "produk";
if(q.has("ubah"))return "produk";if(q.has("pesanan"))return "pesanan";return "ringkasan";}
function atur(){var t=dari();isi.forEach(function(e){e.classList.toggle("is-aktif",e.dataset.tab===t);});
nav.forEach(function(a){var y=a.dataset.ke===t;a.classList.toggle("is-aktif",y);if(y)a.setAttribute("aria-current","page");else a.removeAttribute("aria-current");});}
p.addEventListener("submit",function(e){var t=e.target.getAttribute("data-tanya");if(t&&!window.confirm(t))e.preventDefault();});
p.classList.add("ak-panel--tab");atur();window.addEventListener("hashchange",atur);
})();</script>';
}

/* ================= Ringkasan penjualan ================= */
/* Penjualan = pesanan yang sudah dibayar (diproses atau selesai), nilai barang tanpa ongkir */
function ak_batang_mendatar($judul, $data, $satuan) {
    if (!$data) return '<section class="ak-panel__kartu"><h3>' . $judul . '</h3><p class="ak-panel__bantu">Belum ada data.</p></section>';
    arsort($data); $data = array_slice($data, 0, 6, true); $maks = max($data) ?: 1;
    $h = '<section class="ak-panel__kartu"><h3>' . $judul . '</h3><ul class="ak-bar">';
    foreach ($data as $nama => $n) $h .= '<li><span class="ak-bar__nama">' . esc_html($nama) . '</span><span class="ak-bar__jalur"><i style="width:' . max(1, round($n / $maks * 100)) . '%"></i></span><b>' . esc_html($satuan === 'Rp' ? ak_rp($n) : $n . ' ' . $satuan) . '</b></li>';
    return $h . '</ul></section>';
}
add_filter('ak_panel_ringkasan', function () {
    $zona = wp_timezone(); $hari = [];
    for ($i = 29; $i >= 0; $i--) $hari[(new DateTime("-$i days", $zona))->format('Y-m-d')] = 0;
    $hari_ini = array_key_last($hari);
    $total = 0; $jumlah = 0; $produk = []; $kategori = [];
    foreach (wc_get_orders(['status' => ['processing', 'completed'], 'type' => 'shop_order', 'limit' => -1, 'date_created' => '>' . (time() - 31 * DAY_IN_SECONDS)]) as $o) {
        $d = $o->get_date_created()->setTimezone($zona)->format('Y-m-d');
        if (!isset($hari[$d])) continue;
        $nilai = (float) $o->get_total() - (float) $o->get_shipping_total();
        $hari[$d] += $nilai; $total += $nilai; $jumlah++;
        foreach ($o->get_items() as $it) {
            $produk[$it->get_name()] = ($produk[$it->get_name()] ?? 0) + $it->get_quantity();
            $t = get_the_terms($it->get_product_id(), 'product_cat');
            $nama = ($t && !is_wp_error($t)) ? $t[0]->name : 'Lainnya';
            $kategori[$nama] = ($kategori[$nama] ?? 0) + (float) $it->get_total();
        }
    }
    $perlu = ['bukti' => 0, 'kemas' => 0, 'belum' => 0];
    foreach (wc_get_orders(['status' => ['on-hold', 'pending', 'processing'], 'type' => 'shop_order', 'limit' => -1]) as $o) {
        if ($o->get_status() === 'processing') { if (ak_kirim($o)['tahap'] !== 'dikirim') $perlu['kemas']++; }
        elseif ($o->get_meta('_ak_bukti')) $perlu['bukti']++; else $perlu['belum']++;
    }
    $menipis = 0;
    foreach (wc_get_products(['limit' => -1, 'status' => 'publish']) as $p) if ($p->get_manage_stock() && (int) $p->get_stock_quantity() <= 5) $menipis++;

    $kartu = function ($label, $nilai, $ke = '') { $isi = '<span>' . $label . '</span><strong>' . $nilai . '</strong>'; return $ke ? '<a class="ak-kpi" href="#' . $ke . '">' . $isi . '</a>' : '<div class="ak-kpi">' . $isi . '</div>'; };
    $h = '<div class="ak-kpis">' . $kartu('Penjualan hari ini', ak_rp($hari[$hari_ini])) . $kartu('Penjualan 30 hari', ak_rp($total)) . $kartu('Pesanan dibayar (30 hari)', $jumlah) . $kartu('Rata-rata per pesanan', ak_rp($jumlah ? $total / $jumlah : 0)) . '</div>'
        . '<div class="ak-kpis">' . $kartu('Bukti perlu dicek', $perlu['bukti'], 'pesanan') . $kartu('Perlu dikemas / dikirim', $perlu['kemas'], 'pesanan') . $kartu('Belum dibayar', $perlu['belum'], 'pesanan') . $kartu('Stok menipis atau habis', $menipis, 'produk') . '</div>';

    // grafik kolom harian: satu seri, satu sumbu
    $maks = max($hari); $skala = $maks > 0 ? ceil($maks / pow(10, floor(log10($maks)))) * pow(10, floor(log10($maks))) : 100000;
    $h .= '<section class="ak-panel__kartu"><h3>Penjualan per hari, 30 hari terakhir</h3><p class="ak-panel__bantu">Pesanan yang sudah dibayar, tanpa ongkir, menurut tanggal pesanan. Arahkan ke batang untuk melihat angkanya.</p>'
        . '<div class="ak-kolom"><div class="ak-kolom__sumbu"><span>' . ak_rp($skala) . '</span><span>' . ak_rp($skala / 2) . '</span><span>Rp0</span></div><div class="ak-kolom__area">';
    $tabel = ''; $n = 0;
    foreach ($hari as $d => $v) {
        $tgl = wp_date('j M', (new DateTime($d . ' 12:00', $zona))->getTimestamp());
        $h .= '<span class="ak-kolom__b' . ($n < 8 ? ' is-kiri' : ($n > 21 ? ' is-kanan' : '')) . '" tabindex="0" data-tip="' . esc_attr($tgl . ': ' . ak_rp($v)) . '" aria-label="' . esc_attr($tgl . ': ' . ak_rp($v)) . '"><i style="height:' . ($v > 0 ? max(1.5, round($v / $skala * 100, 1)) : 0) . '%"></i>' . ($n % 7 === 1 ? '<em>' . esc_html($tgl) . '</em>' : '') . '</span>';
        if ($v > 0) $tabel .= '<tr><td>' . esc_html($tgl) . '</td><td>' . ak_rp($v) . '</td></tr>';
        $n++;
    }
    $h .= '</div></div><details class="ak-riwayat"><summary>Lihat sebagai tabel</summary><div class="ak-panel__tabel"><table><tbody>' . ($tabel ?: '<tr><td>Belum ada penjualan.</td></tr>') . '</tbody></table></div></details></section>';
    return $h . '<div class="ak-duakolom">' . ak_batang_mendatar('Produk terlaris', $produk, 'terjual') . ak_batang_mendatar('Penjualan per kategori', $kategori, 'Rp') . '</div>';
});
