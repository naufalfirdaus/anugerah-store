#!/usr/bin/env python3
"""Sumber tunggal data toko. Jalankan: python3 build.py
Menghasilkan: ../produk-woocommerce.csv, blueprint.json, mu-plugin ilustrasi.
Harga dan nama produk di sini adalah CONTOH, sesuaikan dengan stok asli."""
import csv, json, os

HERE = os.path.dirname(os.path.abspath(__file__))

# kategori: nama -> (emoji, warna gradien awal, akhir)
CATS = {
    "Alkitab":          ("📖", "#2E4A8B", "#1B2A49"),
    "Buku Rohani":      ("📚", "#7A1F2B", "#4A1019"),
    "Perhiasan Rohani": ("✝️", "#C9A24B", "#8E6F25"),
    "Merchandise":      ("☕", "#3E7C74", "#1F4D48"),
    "Dekorasi Rumah":   ("🕊️", "#8C7AA8", "#5B4A78"),
    "Paket Hadiah":     ("🎁", "#B5532F", "#7E3016"),
}

ICONS = {
    "Alkitab": "M10 8h22a4 4 0 0 1 4 4v28H14a4 4 0 0 1-4-4z M10 36a4 4 0 0 1 4-4h22 M24 13v10 M19 17h10",
    "Buku Rohani": "M8 40V10h8v30z M16 40V14h8v26z M26 40l8-26 8 3-8 26z",
    "Perhiasan Rohani": "M12 4c0 9 24 9 24 0 M24 14v28 M14 23h20",
    "Merchandise": "M10 14h22v20a6 6 0 0 1-6 6H16a6 6 0 0 1-6-6z M32 18h4a4 4 0 0 1 0 12h-4 M16 5c0 3 3 3 3 6 M24 5c0 3 3 3 3 6",
    "Dekorasi Rumah": "M8 8h32v32H8z M24 14v20 M16 21h16",
    "Paket Hadiah": "M8 20h32v6H8z M10 26h28v14H10z M24 20v20 M24 20c-6 0-10-8-4-9 4-1 4 5 4 9 M24 20c6 0 10-8 4-9-4-1-4 5-4 9",
}

# (sku, nama, deskripsi, harga, kategori, emoji, unggulan)
P = [
    ("ALK-001", "Alkitab TB Hardcover Sedang", "Terjemahan Baru bersampul keras dengan huruf besar yang nyaman dibaca. Cocok untuk ibadah dan pendalaman pribadi.", 95000, "Alkitab", "📖", 1),
    ("ALK-002", "Alkitab TB Sampul Kulit Resleting", "Sampul kulit sintetis dengan resleting, pita penanda, dan tepi halaman emas. Awet dibawa ke gereja setiap minggu.", 225000, "Alkitab", "📕", 1),
    ("ALK-003", "Perjanjian Baru dan Mazmur Saku", "Ukuran saku, ringan dimasukkan ke tas. Pas untuk dibaca di perjalanan.", 35000, "Alkitab", "📘", 0),
    ("ALK-004", "Alkitab Bahasa Sehari-hari", "Terjemahan dengan bahasa yang mudah dipahami, cocok untuk pembaca baru dan remaja.", 110000, "Alkitab", "📗", 0),
    ("ALK-005", "Alkitab Anak Bergambar", "Kisah-kisah Alkitab dengan ilustrasi berwarna dan huruf besar untuk anak sekolah minggu.", 85000, "Alkitab", "🧒", 0),
    ("ALK-006", "Alkitab Journaling Margin Lebar", "Halaman dengan margin lebar untuk menulis catatan renungan, refleksi, dan doa langsung di samping ayat.", 275000, "Alkitab", "✍️", 1),

    ("BKU-001", "Renungan Harian 2027", "Satu renungan untuk setiap hari sepanjang 2027, lengkap dengan bacaan Alkitab dan doa singkat.", 55000, "Buku Rohani", "🌅", 1),
    ("BKU-002", "Buku Doa Keluarga", "Kumpulan doa untuk pagi, malam, makan bersama, dan berbagai momen keluarga.", 48000, "Buku Rohani", "🙏", 0),
    ("BKU-003", "Buku Lagu Pujian", "Kumpulan lagu pujian dan penyembahan dengan lirik dan not angka.", 60000, "Buku Rohani", "🎶", 0),
    ("BKU-004", "Buku Mewarnai Kisah Alkitab", "Gambar kisah Nuh, Daud, Daniel, dan lainnya untuk diwarnai anak-anak.", 32000, "Buku Rohani", "🖍️", 0),

    ("PRH-001", "Kalung Salib Stainless", "Liontin salib sederhana dari stainless steel, tidak mudah berkarat dan aman untuk kulit sensitif.", 65000, "Perhiasan Rohani", "✝️", 1),
    ("PRH-002", "Cincin Doa Salib", "Cincin stainless dengan ukiran salib di sisi luar. Tersedia ukuran 6 sampai 10.", 45000, "Perhiasan Rohani", "💍", 0),
    ("PRH-003", "Gelang Doa Tali", "Gelang tali dengan manik salib, ukuran bisa disesuaikan. Cocok untuk hadiah kecil.", 25000, "Perhiasan Rohani", "📿", 0),
    ("PRH-004", "Kalung Merpati Damai", "Liontin merpati dengan rantai halus. Simbol damai sejahtera dan Roh Kudus.", 98000, "Perhiasan Rohani", "🕊️", 0),

    ("MRC-001", "Kaos Rohani Katun Premium", "Katun combed 30s dengan sablon ayat di bagian depan. Nyaman dipakai ke persekutuan dan kegiatan pemuda.", 120000, "Merchandise", "👕", 1),
    ("MRC-002", "Totebag Kanvas Ayat", "Totebag kanvas tebal dengan cetakan ayat. Muat Alkitab, buku catatan, dan perlengkapan ibadah.", 55000, "Merchandise", "👜", 0),
    ("MRC-003", "Mug Keramik Ayat", "Mug keramik 330 ml dengan cetakan ayat, aman untuk microwave.", 45000, "Merchandise", "☕", 0),
    ("MRC-004", "Tumbler Stainless 500 ml", "Menjaga minuman tetap hangat atau dingin, dengan ukiran salib di badan tumbler.", 85000, "Merchandise", "🥤", 0),
    ("MRC-005", "Paket Stiker Ayat 20 Lembar", "Stiker vinyl tahan air untuk laptop, botol minum, dan jurnal.", 25000, "Merchandise", "🏷️", 0),
    ("MRC-006", "Notebook Jurnal Doa", "Buku catatan dengan kolom permohonan, ucapan syukur, dan jawaban doa. 120 halaman.", 42000, "Merchandise", "📓", 0),
    ("MRC-007", "Kartu Ayat Harian Isi 52", "Satu kartu ayat untuk setiap minggu dalam setahun, disimpan dalam kotak kecil.", 38000, "Merchandise", "🗂️", 0),

    ("DKR-001", "Hiasan Dinding Kayu Ayat", "Papan kayu dengan tulisan ayat, siap digantung di ruang keluarga atau kamar.", 110000, "Dekorasi Rumah", "🖼️", 0),
    ("DKR-002", "Salib Dinding Kayu Jati", "Salib kayu jati finishing natural, ukuran 30 cm. Bisa digantung atau diletakkan di meja.", 150000, "Dekorasi Rumah", "✝️", 1),
    ("DKR-003", "Kalender Meja Rohani 2027", "Setiap bulan menampilkan satu ayat dan gambar pendukung. Ukuran ringkas untuk meja kerja.", 45000, "Dekorasi Rumah", "📅", 0),

    ("PKT-001", "Paket Hadiah Baptis", "Alkitab TB hardcover, kalung salib, dan kartu ucapan dalam kotak hadiah.", 275000, "Paket Hadiah", "🎁", 1),
    ("PKT-002", "Paket Hadiah Ulang Tahun Rohani", "Mug ayat, notebook jurnal doa, kartu ayat harian, dan stiker dalam satu kotak.", 160000, "Paket Hadiah", "🎀", 0),
    ("PKT-003", "Paket Hadiah Pernikahan", "Dua Alkitab TB, dua mug ayat, dan kartu ucapan. Cocok untuk pasangan baru.", 385000, "Paket Hadiah", "💒", 1),
]

# harga promo CONTOH (sku -> harga diskon); hapus entri untuk menghilangkan diskon
SALE = {"ALK-002": 205000, "ALK-006": 249000, "PRH-001": 55000, "MRC-001": 99000, "MRC-004": 75000,
        "DKR-002": 129000, "PKT-001": 249000, "PKT-003": 349000}


# Daftar referensi untuk Renungan Harian. Teks ayat diambil online dari AYT (api.ayt.co); tidak ada teks buatan sendiri.
# Ayat berganti tiap hari mengikuti urutan daftar ini. Tambah atau ubah referensi di sini.
AYAT_HARIAN = [
    "Mazmur 23:1-3",
    "Yohanes 3:16",
    "Filipi 4:6-7",
    "Amsal 3:5-6",
    "Yosua 1:9",
    "Yesaya 41:10",
    "Matius 11:28",
    "Roma 8:28",
    "Mazmur 46:2",
    "Yeremia 29:11",
    "Matius 6:33",
    "1 Korintus 13:4-7",
    "Galatia 5:22-23",
    "Mazmur 121:1-2",
    "Efesus 2:8-9",
    "2 Timotius 1:7",
    "Mazmur 119:105",
    "Matius 5:14-16",
    "Yakobus 1:5",
    "Ibrani 11:1",
    "Mazmur 37:4-5",
    "Roma 12:2",
    "1 Petrus 5:7",
    "Ratapan 3:22-23",
    "Mazmur 27:1",
    "Yohanes 14:27",
    "Matius 28:20",
    "Kolose 3:23",
    "Amsal 16:3",
    "Mazmur 91:1-2",
    "Yohanes 15:5",
    "Roma 5:8",
    "Mikha 6:8",
    "1 Tesalonika 5:16-18",
    "Mazmur 34:9",
    "Lukas 1:37",
    "Matius 7:7-8",
    "Efesus 4:32",
    "Pengkhotbah 3:1",
    "Mazmur 90:12",
]

# ---------- Berat (gram) dan ukuran kemasan (cm: p, l, t). CONTOH, ukur ulang barang asli. ----------
DIM_KATEGORI = {
    "Alkitab": (700, 22, 15, 5), "Buku Rohani": (350, 21, 14, 3), "Perhiasan Rohani": (100, 10, 8, 4),
    "Merchandise": (250, 20, 15, 5), "Dekorasi Rumah": (900, 35, 25, 6), "Paket Hadiah": (1500, 30, 25, 12),
}

# ---------- CSV untuk impor manual ----------
with open(os.path.join(HERE, "..", "produk-woocommerce.csv"), "w", newline="", encoding="utf-8") as f:
    w = csv.writer(f)
    w.writerow(["Type", "SKU", "Name", "Published", "Is featured?", "Short description", "Regular price", "Categories", "In stock?"])
    for sku, n, d, pr, c, e, ft in P:
        w.writerow(["simple", sku, n, 1, ft, d, pr, c, 1])

# ---------- Blueprint ----------
items = [dict(sku=s, name=n, desc=d, price=str(pr), cat=c, feat=bool(ft), sale=str(SALE.get(s, "")), dim=DIM_KATEGORI[c]) for s, n, d, pr, c, e, ft in P]
items_json = json.dumps(items, ensure_ascii=False).replace("\\", "\\\\").replace("'", "\\'")
products_php = r"""<?php /* ANUGERAH-PRODUK */
require_once '/wordpress/wp-load.php';
if (!class_exists('WC_Product_Simple')) { echo 'WooCommerce belum aktif'; return; }
$items = json_decode('%s', true);
if (get_option('ak_menu_akun_id')) { echo 'produk sudah ada'; return; }   // contoh produk hanya diisi pada pemasangan pertama
if (!defined('AK_SEEDING')) define('AK_SEEDING', true);   // penanda: simpanan ini dari skrip, bukan dari pengguna
foreach ($items as $i) {
  $pid = wc_get_product_id_by_sku($i['sku']);
  if ($pid && ($x = wc_get_product($pid)) && $x->get_weight() === '') {          // lengkapi berat/ukuran yang masih kosong
    $x->set_weight($i['dim'][0] / 1000); $x->set_length($i['dim'][1]); $x->set_width($i['dim'][2]); $x->set_height($i['dim'][3]); $x->save();
  }
  if ($pid && get_post_meta($pid, '_ak_diubah', true)) continue;   // sudah diubah pengelola/admin: jangan ditimpa
  $term = term_exists($i['cat'], 'product_cat');
  if (!$term) $term = wp_insert_term($i['cat'], 'product_cat');
  $p = $pid ? wc_get_product($pid) : new WC_Product_Simple();
  $p->set_name($i['name']); $p->set_sku($i['sku']);
  $p->set_regular_price($i['price']); $p->set_sale_price($i['sale']); $p->set_short_description($i['desc']);
  $p->set_description($i['desc']); $p->set_featured($i['feat']);
  $p->set_category_ids([(int)$term['term_id']]);
  if (!$pid) { $p->set_manage_stock(true); $p->set_stock_quantity(20 + (crc32($i['sku']) %% 31)); }   // stok awal contoh, hanya saat dibuat
  if (!$pid) { $p->set_weight($i['dim'][0] / 1000); $p->set_length($i['dim'][1]); $p->set_width($i['dim'][2]); $p->set_height($i['dim'][3]); }
  $p->set_status('publish'); $p->save();
}
""" % items_json

setup = open(os.path.join(HERE, "setup.php"), encoding="utf-8").read()
bp = {
    "$schema": "https://playground.wordpress.net/blueprint-schema.json",
    "landingPage": "/",
    "preferredVersions": {"php": "8.3", "wp": "latest"},
    "steps": [
        # WooCommerce hanya diunduh saat belum ada di disk, supaya start tidak bergantung pada jaringan
        ({"step": "runPHP", "code": "<?php require_once '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; if (!is_plugin_active('woocommerce/woocommerce.php')) { activate_plugin('woocommerce/woocommerce.php'); }"}
         if os.path.exists(os.path.join(HERE, "site", "wp-content", "plugins", "woocommerce", "woocommerce.php"))
         else {"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": "woocommerce"}, "options": {"activate": True}}),
        {"step": "runPHP", "code": products_php},
        {"step": "runPHP", "code": "<?php /* ANUGERAH-SETUP */ ?>" + setup},
    ],
}
bp["login"] = True                                    # mode biasa: otomatis masuk sebagai admin
json.dump(bp, open(os.path.join(HERE, "blueprint.json"), "w"), ensure_ascii=False, indent=1)
bp_tamu = dict(bp); bp_tamu.pop("login", None)       # mode tamu (TANPA_LOGIN=1): untuk menguji sebagai pengunjung/pelanggan
json.dump(bp_tamu, open(os.path.join(HERE, "blueprint-tamu.json"), "w"), ensure_ascii=False, indent=1)

# ---------- mu-plugin ilustrasi ----------
cat_php = ",\n".join("        '%s' => ['%s', '%s', '%s']" % (k, *v) for k, v in CATS.items())
emo_php = ",\n".join("        '%s' => '%s'" % (s, e) for s, n, d, pr, c, e, ft in P)
import illustrations
illu_php = ",\n".join("        '%s' => '%s'" % (k, v.replace("\\", "\\\\").replace("'", "\\'")) for k, v in illustrations.all_svgs().items())
icon_php = ",\n".join("        '%s' => '%s'" % (k, v) for k, v in ICONS.items())
mu = """<?php
/**
 * Plugin Name: Anugerah - Ilustrasi Produk
 * Description: Menampilkan emoji berlatar gradien sebagai gambar produk yang belum punya foto. Dibuat otomatis oleh build.py.
 */
if (!defined('ABSPATH')) exit;

function ak_cat_style() {
    return [
%s
    ];
}
function ak_emoji_map() {
    return [
%s
    ];
}

function ak_icons() {
    return [
%s
    ];
}

function ak_illu() {
    return [
%s
    ];
}

function ak_art_html($product, $single = false) {
    if (!$product) return '';
    $illu = ak_illu();
    if (isset($illu[$product->get_sku()])) {
        return '<div class="ak-art ak-art--illu' . ($single ? ' ak-art--single' : '') . '" role="img" aria-label="' . esc_attr($product->get_name()) . '">' . $illu[$product->get_sku()] . '</div>';
    }
    $cats = ak_cat_style(); $icons = ak_icons(); $col = '#2E4A8B'; $path = $icons['Alkitab'];
    foreach ($product->get_category_ids() as $cid) {
        $t = get_term($cid, 'product_cat');
        if ($t && isset($cats[$t->name])) { $col = $cats[$t->name][1]; $path = $icons[$t->name]; break; }
    }
    return sprintf(
        '<div class="ak-art%%s" style="color:%%s" role="img" aria-label="%%s"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%%s"/></svg></div>',
        $single ? ' ak-art--single' : '', esc_attr($col), esc_attr($product->get_name()), esc_attr($path)
    );
}

add_filter('woocommerce_product_get_image', function ($image, $product) {
    if ($product && !$product->get_image_id()) { $h = ak_art_html($product); if ($h) return $h; }
    return $image;
}, 10, 2);

// Gambar item di panel keranjang: pakai ilustrasi produk bila belum ada foto
add_filter('woocommerce_cart_item_thumbnail', function ($img, $item) {
    $p = $item['data'] ?? null;
    if ($p && !$p->get_image_id()) { $h = ak_art_html($p); if ($h) return $h; }
    return $img;
}, 99, 2);

add_filter('woocommerce_sale_flash', function ($html, $post, $product) {
    $reg = (float) $product->get_regular_price(); $sale = (float) $product->get_sale_price();
    if ($reg > 0 && $sale > 0 && $sale < $reg) return '<span class="onsale">-' . round((1 - $sale / $reg) * 100) . '%%</span>';
    return $html;
}, 999, 3);

add_action('woocommerce_shop_loop_item_title', function () {
    global $product; if (!$product) return;
    $ids = $product->get_category_ids();
    if ($ids) { $t = get_term($ids[0], 'product_cat'); if ($t && !is_wp_error($t)) echo '<span class="ak-loopcat">' . esc_html($t->name) . '</span>'; }
}, 5);

add_filter('render_block', function ($content, $block) {
    $name = $block['blockName'] ?? '';
    if (!in_array($name, ['woocommerce/product-image', 'woocommerce/product-image-gallery'], true)) return $content;
    $product = wc_get_product(get_the_ID());
    if (!$product) return $content;
    $single = $name === 'woocommerce/product-image-gallery';
    if (!$product->get_image_id()) { $h = ak_art_html($product, $single); if ($h) $content = $h; }
    if (!$single && $product->is_on_sale()) {
        $reg = (float) $product->get_regular_price(); $sale = (float) $product->get_sale_price();
        if ($reg > 0 && $sale > 0 && $sale < $reg) {
            $content = '<div class="ak-artwrap">' . $content . '<span class="onsale">-' . round((1 - $sale / $reg) * 100) . '%%</span></div>';
        }
    }
    return $content;
}, 10, 2);
""" % (cat_php, emo_php, icon_php, illu_php)
mp = os.path.join(HERE, "site", "wp-content", "mu-plugins")
os.makedirs(mp, exist_ok=True)
open(os.path.join(mp, "anugerah-ilustrasi.php"), "w", encoding="utf-8").write(mu)
print(len(P), "produk,", len(CATS), "kategori. File dibuat.")


# ---------- mu-plugin Renungan Harian ----------
def php_str(s): return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"
rows = ",\n".join("        %s" % php_str(r) for r in AYAT_HARIAN)
ren = r"""<?php
/**
 * Plugin Name: Renungan Harian
 * Description: Shortcode [renungan_harian] dan [renungan_pekan]. Ayat berganti setiap hari (zona waktu situs). Dibuat otomatis oleh build.py.
 * Kolom ke-4 (teks) sengaja kosong: isi dengan teks ayat dari terjemahan yang izin pemakaiannya sudah Anda pastikan.
 */
if (!defined('ABSPATH')) exit;

function ak_renungan_data() {
    return [
%s
    ];
}
/* ---- Teks ayat dari AYT (Alkitab Yang Terbuka, Yayasan Lembaga SABDA) lewat https://api.ayt.co ----
 * Lisensi AYT: pemakaian NON-KOMERSIAL bebas; turunan CC BY-NC-SA. Situs toko bersifat komersial,
 * jadi mintalah izin tertulis ke YLSA (ylsa@sabda.org) sebelum dipakai sungguhan. Wajib mencantumkan sumber.
 * Matikan pengambilan online: update_option('ak_ayt_online', 'no') atau ubah setup.php.
 */
function ak_ayt_kitab() {
    $n = ['Kejadian','Keluaran','Imamat','Bilangan','Ulangan','Yosua','Hakim-hakim','Rut','1 Samuel','2 Samuel','1 Raja-raja','2 Raja-raja','1 Tawarikh','2 Tawarikh','Ezra','Nehemia','Ester','Ayub','Mazmur','Amsal','Pengkhotbah','Kidung Agung','Yesaya','Yeremia','Ratapan','Yehezkiel','Daniel','Hosea','Yoel','Amos','Obaja','Yunus','Mikha','Nahum','Habakuk','Zefanya','Hagai','Zakharia','Maleakhi','Matius','Markus','Lukas','Yohanes','Kisah Para Rasul','Roma','1 Korintus','2 Korintus','Galatia','Efesus','Filipi','Kolose','1 Tesalonika','2 Tesalonika','1 Timotius','2 Timotius','Titus','Filemon','Ibrani','Yakobus','1 Petrus','2 Petrus','1 Yohanes','2 Yohanes','3 Yohanes','Yudas','Wahyu'];
    return array_flip($n);
}
function ak_ayt_teks($ref) {
    if (get_option('ak_ayt_online', 'yes') !== 'yes') return '';
    $key = 'ak_ayt_' . md5($ref);
    $cache = get_transient($key);
    if ($cache !== false) return $cache;
    if (!preg_match('/^(.+?)\s+(\d+):(\d+)(?:-(\d+))?$/u', $ref, $m)) return '';
    $kitab = ak_ayt_kitab();
    if (!isset($kitab[$m[1]])) return '';
    $book = $kitab[$m[1]] + 1; $ch = (int) $m[2]; $v1 = (int) $m[3]; $v2 = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : $v1;
    $url = add_query_arg(['book' => $book, 'chapter' => $ch, 'source' => wp_parse_url(home_url(), PHP_URL_HOST)], 'https://api.ayt.co/v1/bible.php');
    $res = wp_remote_get($url, ['timeout' => 6, 'user-agent' => 'toko-renungan/1.0', 'headers' => ['Accept' => 'application/json']]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) { set_transient($key, '', 10 * MINUTE_IN_SECONDS); return ''; }
    $d = json_decode(wp_remote_retrieve_body($res), true);
    $buku = is_array($d) ? reset($d) : null;
    $rows = $buku['data'][(string) $ch] ?? null;
    if (!is_array($rows)) { set_transient($key, '', 10 * MINUTE_IN_SECONDS); return ''; }
    $out = [];
    foreach ($rows as $row) {
        $v = (int) ($row['verse'] ?? 0);
        if ($v >= $v1 && $v <= $v2) $out[] = trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($row['text'] ?? ''), ENT_QUOTES, 'UTF-8')));
    }
    $teks = trim(implode(' ', array_filter($out)));
    if (mb_strlen($teks) > 380) $teks = rtrim(mb_substr($teks, 0, 380), " ,;:") . '...';
    set_transient($key, $teks, $teks ? 30 * DAY_IN_SECONDS : 10 * MINUTE_IN_SECONDS);
    return $teks;
}

function ak_renungan_label($ts) {
    $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $hari[(int) wp_date('w', $ts)] . ', ' . wp_date('j', $ts) . ' ' . $bulan[(int) wp_date('n', $ts)] . ' ' . wp_date('Y', $ts);
}
function ak_renungan_item($offset = 0) {
    $d = ak_renungan_data();
    $ts = current_time('timestamp') + $offset * DAY_IN_SECONDS;
    $i = ((int) floor(strtotime(wp_date('Y-m-d', $ts) . ' UTC') / 86400)) %% count($d);
    return [$d[$i], $ts];
}
function ak_renungan_blok($ref, $ts = null) {
    $ts = $ts ?: current_time('timestamp');
    $milik = function_exists('ak_renungan_toko') ? ak_renungan_toko($ts) : null;
    if ($milik) return ($milik['judul'] !== '' ? '<h4>' . esc_html($milik['judul']) . '</h4>' : '') . '<div class="ak-ren__isi">' . wpautop(esc_html($milik['isi'])) . '</div>';
    $teks = ak_ayt_teks($ref);
    if ($teks) {
        return '<blockquote class="ak-ren__teks">&ldquo;' . esc_html($teks) . '&rdquo;</blockquote>'
            . '<div class="ak-ren__sumber">' . esc_html($ref) . ' &middot; AYT &copy; YLSA (<a href="https://ayt.co" target="_blank" rel="noopener">ayt.co</a>)</div>';
    }
    return '<p class="ak-ren__inti">Baca ' . esc_html($ref) . ' di Alkitab Anda.</p>' . (function_exists('ak_renungan_tanya') ? '<p class="ak-ren__inti"><em>' . esc_html(ak_renungan_tanya($ts)) . '</em></p>' : '');
}
add_shortcode('renungan_harian', function () {
    [$ref, $ts] = ak_renungan_item(0);
    return '<section class="ak-ren" aria-label="Renungan hari ini"><div class="ak-ren__tgl">Renungan hari ini &middot; ' . esc_html(ak_renungan_label($ts)) . '</div>'
        . '<h3 class="ak-ren__ref">' . esc_html($ref) . '</h3>'
        . ak_renungan_blok($ref, $ts)
        . '<div class="ak-ren__foot">Ayat berganti setiap hari. <a href="' . esc_url(home_url('/renungan-harian/')) . '">Lihat ayat sepekan</a></div></section>';
});
add_shortcode('renungan_pekan', function () {
    $out = '<div class="ak-ren-list">';
    for ($o = 0; $o < 7; $o++) {
        [$ref, $ts] = ak_renungan_item($o);
        $teks = ak_ayt_teks($ref);
        $out .= '<article class="ak-ren-row"><div class="ak-ren-row__tgl">' . esc_html(ak_renungan_label($ts)) . '</div><div><h3>' . esc_html($ref) . '</h3>'
            . ($teks ? '<p>&ldquo;' . esc_html($teks) . '&rdquo;</p>' : '') . '</div></article>';
    }
    return $out . (get_option('ak_ayt_online', 'no') === 'yes' ? '<p class="ak-ren__sumber">Teks Alkitab: AYT &copy; YLSA (<a href="https://ayt.co" target="_blank" rel="noopener">ayt.co</a>)</p>' : '') . '</div>';
});
""" % rows
open(os.path.join(mp, "renungan-harian.php"), "w", encoding="utf-8").write(ren)
print(len(AYAT_HARIAN), "referensi renungan")
