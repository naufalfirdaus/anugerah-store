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


# Renungan harian: (referensi, judul, intisari dalam kata-kata sendiri). Teks ayat resmi dikosongkan:
# isi kolom teks hanya dengan terjemahan yang izin pemakaiannya sudah Anda pastikan.
RENUNGAN = [
 ("Mazmur 23:1-3", "Tuhan Gembalaku", "Tuhan menggembalakan kita seperti gembala yang baik: Ia mencukupi kebutuhan, memberi tempat beristirahat, dan menuntun ke jalan yang benar."),
 ("Yohanes 3:16", "Kasih Allah", "Allah begitu mengasihi dunia sehingga Ia memberikan Anak-Nya, supaya setiap orang yang percaya beroleh hidup yang kekal."),
 ("Filipi 4:6-7", "Damai Sejahtera", "Jangan khawatir. Sampaikan segala hal kepada Allah dengan doa dan ucapan syukur, dan damai-Nya akan menjaga hati dan pikiran kita."),
 ("Amsal 3:5-6", "Percaya Penuh", "Percayalah kepada Tuhan dengan segenap hati dan jangan bersandar pada pengertian sendiri. Akuilah Dia, dan Ia akan meluruskan jalanmu."),
 ("Yosua 1:9", "Kuat dan Berani", "Tuhan menyuruh kita kuat dan berani, tidak takut dan tidak gentar, karena Ia menyertai ke mana pun kita pergi."),
 ("Yesaya 41:10", "Jangan Takut", "Allah menyertai, meneguhkan, menolong, dan memegang umat-Nya dengan tangan-Nya yang kuat."),
 ("Matius 11:28", "Datanglah kepada-Ku", "Yesus mengundang mereka yang letih dan berbeban berat untuk datang kepada-Nya dan mendapat kelegaan."),
 ("Roma 8:28", "Kebaikan dalam Segala Hal", "Bagi orang yang mengasihi Allah, Ia turut bekerja dalam segala sesuatu untuk mendatangkan kebaikan."),
 ("Mazmur 46:2", "Tempat Berlindung", "Allah adalah tempat perlindungan dan kekuatan kita, penolong yang selalu hadir pada waktu kesesakan."),
 ("Yeremia 29:11", "Rancangan Damai", "Allah memiliki rancangan damai sejahtera, bukan kecelakaan, untuk memberikan masa depan yang penuh harapan."),
 ("Matius 6:33", "Utamakan Kerajaan Allah", "Carilah dahulu Kerajaan Allah dan kebenaran-Nya, maka semua yang lain akan ditambahkan kepada kita."),
 ("1 Korintus 13:4-7", "Kasih Itu", "Kasih itu sabar dan murah hati, tidak iri, tidak sombong, tidak mencari keuntungan sendiri, dan menanggung segala sesuatu."),
 ("Galatia 5:22-23", "Buah Roh", "Buah Roh adalah kasih, sukacita, damai sejahtera, kesabaran, kemurahan, kebaikan, kesetiaan, kelemahlembutan, dan penguasaan diri."),
 ("Mazmur 121:1-2", "Pertolongan dari Tuhan", "Pertolongan kita datang dari Tuhan, yang menjadikan langit dan bumi."),
 ("Efesus 2:8-9", "Anugerah", "Kita diselamatkan oleh anugerah melalui iman. Itu bukan hasil usaha kita, sehingga tak seorang pun dapat memegahkan diri."),
 ("2 Timotius 1:7", "Roh Keberanian", "Allah tidak memberi kita roh ketakutan, melainkan roh yang membuat kita berani, penuh kasih, dan mampu menguasai diri."),
 ("Mazmur 119:105", "Firman yang Menerangi", "Firman Tuhan adalah pelita bagi kaki dan terang bagi jalan kita."),
 ("Matius 5:14-16", "Terang Dunia", "Kita adalah terang dunia. Biarlah terang itu bercahaya supaya orang melihat perbuatan baik kita dan memuliakan Bapa di surga."),
 ("Yakobus 1:5", "Meminta Hikmat", "Jika kita kekurangan hikmat, mintalah kepada Allah yang memberi dengan murah hati dan tidak mencela."),
 ("Ibrani 11:1", "Arti Iman", "Iman adalah keyakinan akan hal-hal yang kita harapkan, dan bukti dari hal-hal yang belum kita lihat."),
 ("Mazmur 37:4-5", "Bergembira dalam Tuhan", "Bergembiralah karena Tuhan, serahkan jalanmu kepada-Nya dan percayalah, maka Ia akan bertindak."),
 ("Roma 12:2", "Budi yang Diperbarui", "Jangan mengikuti pola dunia ini. Berubahlah oleh pembaruan budi supaya kita dapat mengenali kehendak Allah."),
 ("1 Petrus 5:7", "Serahkan Kekhawatiran", "Serahkan segala kekhawatiran kita kepada Allah, sebab Ia peduli dan memelihara kita."),
 ("Ratapan 3:22-23", "Setia Setiap Pagi", "Kasih setia Tuhan tidak pernah habis dan rahmat-Nya baru setiap pagi. Besar kesetiaan-Nya."),
 ("Mazmur 27:1", "Terang dan Keselamatan", "Tuhan adalah terang dan keselamatanku. Kepada siapa aku harus takut?"),
 ("Yohanes 14:27", "Damai dari Yesus", "Yesus meninggalkan damai sejahtera-Nya bagi kita, bukan damai seperti yang diberikan dunia, sehingga hati kita tidak gelisah dan takut."),
 ("Matius 28:20", "Aku Menyertai Kamu", "Yesus berjanji menyertai murid-murid-Nya senantiasa sampai akhir zaman."),
 ("Kolose 3:23", "Bekerja untuk Tuhan", "Apa pun yang kita kerjakan, lakukanlah dengan segenap hati seperti untuk Tuhan dan bukan untuk manusia."),
 ("Amsal 16:3", "Serahkan Pekerjaanmu", "Serahkan perbuatan kita kepada Tuhan, maka rencana kita akan terlaksana."),
 ("Mazmur 91:1-2", "Dalam Naungan-Nya", "Orang yang berlindung pada Allah Yang Mahatinggi akan tinggal dalam naungan-Nya, dan berkata: Tuhan tempat perlindunganku."),
 ("Yohanes 15:5", "Tinggal dalam Kristus", "Yesus adalah pokok anggur dan kita rantingnya. Jika kita tinggal di dalam Dia, kita berbuah banyak. Tanpa Dia kita tidak dapat berbuat apa-apa."),
 ("Roma 5:8", "Kasih yang Nyata", "Allah membuktikan kasih-Nya kepada kita: Kristus mati bagi kita ketika kita masih berdosa."),
 ("Mikha 6:8", "Yang Dituntut Tuhan", "Tuhan meminta kita berlaku adil, mencintai kesetiaan, dan hidup dengan rendah hati di hadapan Allah."),
 ("1 Tesalonika 5:16-18", "Sukacita dan Syukur", "Bersukacitalah selalu, berdoalah tanpa henti, dan bersyukurlah dalam segala keadaan."),
 ("Mazmur 34:9", "Kecaplah Kebaikan-Nya", "Rasakan dan lihatlah betapa baiknya Tuhan. Berbahagialah orang yang berlindung pada-Nya."),
 ("Lukas 1:37", "Tidak Ada yang Mustahil", "Bagi Allah tidak ada yang mustahil."),
 ("Matius 7:7-8", "Mintalah, Carilah, Ketoklah", "Mintalah maka akan diberikan, carilah maka akan kita temukan, ketoklah maka pintu akan dibukakan."),
 ("Efesus 4:32", "Saling Mengampuni", "Hendaklah kita ramah dan penuh kasih seorang terhadap yang lain, dan saling mengampuni seperti Allah mengampuni kita di dalam Kristus."),
 ("Pengkhotbah 3:1", "Ada Waktunya", "Untuk segala sesuatu ada masanya, dan untuk setiap kegiatan di bawah langit ada waktunya."),
 ("Mazmur 90:12", "Menghitung Hari", "Ajarlah kami menghitung hari-hari kami sedemikian rupa, sehingga kami beroleh hati yang bijaksana."),
]

# ---------- CSV untuk impor manual ----------
with open(os.path.join(HERE, "..", "produk-woocommerce.csv"), "w", newline="", encoding="utf-8") as f:
    w = csv.writer(f)
    w.writerow(["Type", "SKU", "Name", "Published", "Is featured?", "Short description", "Regular price", "Categories", "In stock?"])
    for sku, n, d, pr, c, e, ft in P:
        w.writerow(["simple", sku, n, 1, ft, d, pr, c, 1])

# ---------- Blueprint ----------
items = [dict(sku=s, name=n, desc=d, price=str(pr), cat=c, feat=bool(ft), sale=str(SALE.get(s, ""))) for s, n, d, pr, c, e, ft in P]
items_json = json.dumps(items, ensure_ascii=False).replace("\\", "\\\\").replace("'", "\\'")
products_php = r"""<?php /* ANUGERAH-PRODUK */
require_once '/wordpress/wp-load.php';
if (!class_exists('WC_Product_Simple')) { echo 'WooCommerce belum aktif'; return; }
$items = json_decode('%s', true);
foreach ($items as $i) {
  $pid = wc_get_product_id_by_sku($i['sku']);
  $term = term_exists($i['cat'], 'product_cat');
  if (!$term) $term = wp_insert_term($i['cat'], 'product_cat');
  $p = $pid ? wc_get_product($pid) : new WC_Product_Simple();
  $p->set_name($i['name']); $p->set_sku($i['sku']);
  $p->set_regular_price($i['price']); $p->set_sale_price($i['sale']); $p->set_short_description($i['desc']);
  $p->set_description($i['desc']); $p->set_featured($i['feat']);
  $p->set_category_ids([(int)$term['term_id']]);
  $p->set_status('publish'); $p->save();
}
""" % items_json

setup = open(os.path.join(HERE, "setup.php"), encoding="utf-8").read()
bp = {
    "$schema": "https://playground.wordpress.net/blueprint-schema.json",
    "landingPage": "/",
    "preferredVersions": {"php": "8.3", "wp": "latest"},
    "login": True,
    "steps": [
        # WooCommerce hanya diunduh saat belum ada di disk, supaya start tidak bergantung pada jaringan
        ({"step": "runPHP", "code": "<?php require_once '/wordpress/wp-load.php'; require_once ABSPATH . 'wp-admin/includes/plugin.php'; if (!is_plugin_active('woocommerce/woocommerce.php')) { activate_plugin('woocommerce/woocommerce.php'); }"}
         if os.path.exists(os.path.join(HERE, "site", "wp-content", "plugins", "woocommerce", "woocommerce.php"))
         else {"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": "woocommerce"}, "options": {"activate": True}}),
        {"step": "runPHP", "code": products_php},
        {"step": "runPHP", "code": "<?php /* ANUGERAH-SETUP */ ?>" + setup},
    ],
}
json.dump(bp, open(os.path.join(HERE, "blueprint.json"), "w"), ensure_ascii=False, indent=1)

# ---------- mu-plugin ilustrasi ----------
cat_php = ",\n".join("        '%s' => ['%s', '%s', '%s']" % (k, *v) for k, v in CATS.items())
emo_php = ",\n".join("        '%s' => '%s'" % (s, e) for s, n, d, pr, c, e, ft in P)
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

function ak_art_html($product, $single = false) {
    if (!$product || !isset(ak_emoji_map()[$product->get_sku()])) return '';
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
""" % (cat_php, emo_php, icon_php)
mp = os.path.join(HERE, "site", "wp-content", "mu-plugins")
os.makedirs(mp, exist_ok=True)
open(os.path.join(mp, "anugerah-ilustrasi.php"), "w", encoding="utf-8").write(mu)
print(len(P), "produk,", len(CATS), "kategori. File dibuat.")


# ---------- mu-plugin Renungan Harian ----------
def php_str(s): return "'" + s.replace("\\", "\\\\").replace("'", "\\'") + "'"
rows = ",\n".join("        [%s, %s, %s, '']" % (php_str(r), php_str(t), php_str(i)) for r, t, i in RENUNGAN)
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
add_shortcode('renungan_harian', function () {
    [$r, $ts] = ak_renungan_item(0);
    [$ref, $judul, $inti, $teks] = $r;
    $quote = $teks ? '<blockquote class="ak-ren__teks">' . esc_html($teks) . '</blockquote>' : '';
    return '<section class="ak-ren" aria-label="Renungan hari ini"><div class="ak-ren__tgl">Renungan hari ini &middot; ' . esc_html(ak_renungan_label($ts)) . '</div>'
        . '<h3 class="ak-ren__ref">' . esc_html($ref) . '</h3><div class="ak-ren__judul">' . esc_html($judul) . '</div>'
        . $quote . '<p class="ak-ren__inti">' . esc_html($inti) . '</p>'
        . '<div class="ak-ren__foot">Ayat berganti setiap hari. <a href="' . esc_url(home_url('/renungan-harian/')) . '">Lihat renungan sepekan</a></div></section>';
});
add_shortcode('renungan_pekan', function () {
    $out = '<div class="ak-ren-list">';
    for ($o = 0; $o < 7; $o++) {
        [$r, $ts] = ak_renungan_item($o);
        $out .= '<article class="ak-ren-row"><div class="ak-ren-row__tgl">' . esc_html(ak_renungan_label($ts)) . '</div><div><h3>' . esc_html($r[0]) . ' &ndash; ' . esc_html($r[1]) . '</h3><p>' . esc_html($r[2]) . '</p></div></article>';
    }
    return $out . '</div>';
});
""" % rows
open(os.path.join(mp, "renungan-harian.php"), "w", encoding="utf-8").write(ren)
print(len(RENUNGAN), "renungan")
