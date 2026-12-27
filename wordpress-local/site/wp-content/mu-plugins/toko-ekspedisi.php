<?php
/**
 * Plugin Name: Toko - Ekspedisi (JNE, J&T, Lion Parcel, TIKI)
 * Description: Pilihan ekspedisi dengan ongkir otomatis dari berat dan ukuran produk. Tarif bawaan adalah CONTOH,
 *              ubah di WooCommerce > Pengaturan > Pengiriman > zona > Ekspedisi.
 */
if (!defined('ABSPATH')) exit;

const AK_PEMBAGI_VOLUME = 6000;                 // cm3 per kg
const AK_DIMENSI_BAWAAN = [0.5, 20, 15, 5];     // kg, p, l, t: dipakai bila produk belum diisi

function ak_kurir() {
    // kode => nama, tarif per kg untuk zona 1..6, berat maks (kg), sisi terpanjang maks (cm)
    return [
        'jne'  => ['JNE REG',              '11000,19000,32000,45000,62000,105000', 50, 100],
        'jnt'  => ['J&T Express',          '11000,20000,33000,46000,64000,110000', 50, 100],
        'lion' => ['Lion Parcel REGPACK',  '9000,16000,27000,38000,52000,90000',  100, 150],
        'tiki' => ['TIKI REG',             '10000,18000,30000,43000,60000,100000', 50, 100],
    ];
}
/* Zona dihitung dari Jakarta (asumsi lokasi toko). Provinsi yang tidak dikenal masuk zona termahal. */
function ak_zona($prov) {
    $z = [
        1 => ['JK', 'JB', 'BT'], 2 => ['JT', 'JI', 'YO'],
        3 => ['AC', 'SU', 'SB', 'RI', 'KR', 'JA', 'SS', 'BB', 'BE', 'LA', 'BA'],
        4 => ['KB', 'KT', 'KI', 'KS', 'KU', 'SA', 'ST', 'SG', 'SR', 'SN', 'GO'],
        5 => ['NB', 'NT', 'MA', 'MU'],
    ];
    foreach ($z as $n => $daftar) if (in_array($prov, $daftar, true)) return $n;
    return 6;
}
function ak_estimasi($zona) { return [1 => '1-2 hari', 2 => '2-3 hari', 3 => '3-5 hari', 4 => '3-6 hari', 5 => '4-7 hari', 6 => '6-10 hari'][$zona]; }

/* Berat (kg) dan ukuran (cm) satu produk */
function ak_dimensi($p) {
    $v = [
        (float) wc_get_weight((float) $p->get_weight(), 'kg'),
        (float) wc_get_dimension((float) $p->get_length(), 'cm'),
        (float) wc_get_dimension((float) $p->get_width(), 'cm'),
        (float) wc_get_dimension((float) $p->get_height(), 'cm'),
    ];
    foreach ($v as $i => $n) if ($n <= 0) $v[$i] = AK_DIMENSI_BAWAAN[$i];
    return $v;
}
/* Ringkasan paket dari isi keranjang */
function ak_paket($isi) {
    $berat = 0; $volume = 0; $sisi = 0;
    foreach ($isi as $item) {
        $p = $item['data'] ?? null; $q = (int) ($item['quantity'] ?? 0);
        if (!$p || !$p->needs_shipping() || $q < 1) continue;
        [$kg, $pj, $lb, $tg] = ak_dimensi($p);
        $berat += $kg * $q; $volume += $pj * $lb * $tg * $q; $sisi = max($sisi, $pj, $lb, $tg);
    }
    $vol_kg = $volume / AK_PEMBAGI_VOLUME;
    // pembulatan lazim ekspedisi: kelebihan sampai 0,3 kg tidak dihitung, minimal 1 kg
    $tagih = max(1, (int) ceil(round(max($berat, $vol_kg), 3) - 0.3));
    return ['berat' => $berat, 'volume' => $vol_kg, 'sisi' => $sisi, 'tagih' => $tagih];
}

add_action('woocommerce_shipping_init', function () {
    if (class_exists('AK_Shipping_Ekspedisi')) return;
    class AK_Shipping_Ekspedisi extends WC_Shipping_Method {
        public function __construct($instance_id = 0) {
            $this->id = 'ak_ekspedisi';
            $this->instance_id = absint($instance_id);
            $this->method_title = 'Ekspedisi (JNE, J&T, Lion, TIKI)';
            $this->method_description = 'Ongkir per kg menurut zona tujuan. Zona: 1 Jakarta/Jabar/Banten, 2 Jateng/Jatim/DIY, 3 Sumatra/Bali, 4 Kalimantan/Sulawesi, 5 Nusa Tenggara/Maluku, 6 Papua.';
            $this->supports = ['shipping-zones', 'instance-settings'];
            $this->title = 'Ekspedisi';
            foreach (ak_kurir() as $k => [$nama, $tarif, $maks, $sisi]) {
                $this->instance_form_fields[$k . '_aktif'] = ['title' => $nama, 'type' => 'checkbox', 'label' => 'Tawarkan ' . $nama, 'default' => 'yes'];
                $this->instance_form_fields[$k . '_tarif'] = ['title' => 'Tarif per kg zona 1-6', 'type' => 'text', 'default' => $tarif, 'description' => 'Enam angka Rupiah dipisah koma.'];
                $this->instance_form_fields[$k . '_maks']  = ['title' => 'Berat maksimal (kg)', 'type' => 'number', 'default' => (string) $maks];
                $this->instance_form_fields[$k . '_sisi']  = ['title' => 'Sisi terpanjang maksimal (cm)', 'type' => 'number', 'default' => (string) $sisi];
            }
            add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
        }
        public function calculate_shipping($package = []) {
            $prov = $package['destination']['state'] ?? '';
            if ($prov === '') return;                                   // provinsi belum dipilih
            $pk = ak_paket($package['contents']); $zona = ak_zona($prov);
            foreach (ak_kurir() as $k => [$nama, $tarif, $maks, $sisi]) {
                if ($this->get_instance_option($k . '_aktif', 'yes') !== 'yes') continue;
                if ($pk['tagih'] > (float) $this->get_instance_option($k . '_maks', $maks)) continue;
                if ($pk['sisi'] > (float) $this->get_instance_option($k . '_sisi', $sisi)) continue;
                $harga = array_map('intval', explode(',', (string) $this->get_instance_option($k . '_tarif', $tarif)));
                if (count($harga) !== 6 || $harga[$zona - 1] <= 0) $harga = array_map('intval', explode(',', $tarif));
                $this->add_rate([
                    'id'    => $this->id . ':' . $this->instance_id . ':' . $k,
                    'label' => $nama . ' (' . ak_estimasi($zona) . ')',
                    'cost'  => $harga[$zona - 1] * $pk['tagih'],
                    'package' => $package,
                    'meta_data' => ['Berat ditagih' => $pk['tagih'] . ' kg'],
                ]);
            }
        }
    }
});
add_filter('woocommerce_shipping_methods', function ($m) { $m['ak_ekspedisi'] = 'AK_Shipping_Ekspedisi'; return $m; });

/* Agar ongkir dihitung ulang saat berat/ukuran produk diubah (WooCommerce menyimpan hasil hitungan) */
add_filter('woocommerce_cart_shipping_packages', function ($paket) {
    foreach ($paket as &$pk) {
        $sidik = [];
        foreach ($pk['contents'] as $item) if (!empty($item['data'])) $sidik[] = ak_dimensi($item['data']);
        $pk['ak_dimensi'] = md5(wp_json_encode($sidik));
    }
    return $paket;
});

/* Rincian berat di atas pilihan ekspedisi */
function ak_baris_berat() {
    if (!WC()->cart || !WC()->cart->needs_shipping()) return;
    $pk = ak_paket(WC()->cart->get_cart());
    $f = fn($n) => number_format($n, 2, ',', '.');
    echo '<tr class="ak-berat"><th>Berat paket</th><td><strong>' . (int) $pk['tagih'] . ' kg</strong><small>Asli ' . esc_html($f($pk['berat'])) . ' kg, volume ' . esc_html($f($pk['volume'])) . ' kg. Dipakai yang lebih besar.</small></td></tr>';
}
add_action('woocommerce_review_order_before_shipping', 'ak_baris_berat');
add_action('woocommerce_cart_totals_before_shipping', 'ak_baris_berat');

/* Pesan yang tepat bila provinsi sudah diisi tetapi tidak ada ekspedisi yang sanggup membawa paket */
function ak_pesan_tanpa_ekspedisi($html) {
    if (!WC()->customer || WC()->customer->get_shipping_state() === '') return $html;
    return 'Paket ini melebihi batas berat atau ukuran semua ekspedisi. Kurangi jumlah barang, atau <a href="https://wa.me/' . esc_attr(get_option('ak_wa')) . '">hubungi kami lewat WhatsApp</a> untuk pengiriman kargo.';
}
add_filter('woocommerce_no_shipping_available_html', 'ak_pesan_tanpa_ekspedisi');
add_filter('woocommerce_cart_no_shipping_available_html', 'ak_pesan_tanpa_ekspedisi');
add_filter('woocommerce_shipping_may_be_available_html', 'ak_pesan_tanpa_ekspedisi');
add_filter('gettext', function ($t, $text) { return strpos($text, 'No shipping method has been selected') === 0 ? 'Belum ada ekspedisi yang dipilih. Periksa provinsi, atau hubungi kami bila paket terlalu besar.' : $t; }, 32, 2);
