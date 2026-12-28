<?php
/**
 * Plugin Name: Toko - Keranjang dan Checkout
 * Description: Penanda 3 langkah, tombol "Lanjut belanja", kolom checkout ringkas untuk Indonesia, dan terjemahan teks.
 */
if (!defined('ABSPATH')) exit;

// ---- Penanda langkah: 1 Keranjang > 2 Detail Pembayaran > 3 Pesanan Selesai ----
function ak_steps($aktif) {
    $langkah = ['Keranjang', 'Detail Pembayaran', 'Pesanan Selesai'];
    $out = '<nav class="ak-steps-bar" aria-label="Langkah pemesanan"><ol>';
    foreach ($langkah as $i => $nama) {
        $n = $i + 1;
        $kelas = $n === $aktif ? 'is-current' : ($n < $aktif ? 'is-done' : '');
        $tautan = $n === 1 ? wc_get_cart_url() : ($n === 2 ? wc_get_checkout_url() : '');
        $isi = '<span class="ak-steps-bar__no">' . $n . '</span><span class="ak-steps-bar__nm">' . esc_html($nama) . '</span>';
        $out .= '<li class="' . $kelas . '"' . ($n === $aktif ? ' aria-current="step"' : '') . '>' . ($tautan && $n < $aktif ? '<a href="' . esc_url($tautan) . '">' . $isi . '</a>' : $isi) . '</li>';
    }
    return $out . '</ol></nav>';
}
add_action('woocommerce_before_cart', function () { echo ak_steps(1); }, 5);
add_action('woocommerce_before_checkout_form', function () { echo ak_steps(2); }, 5);
add_action('woocommerce_before_thankyou', function () { echo ak_steps(3); }, 5);

add_action('woocommerce_after_cart_table', function () {
    echo '<a class="ak-btn-outline" href="' . esc_url(wc_get_page_permalink('shop')) . '">&larr; Lanjut belanja</a>';
});

// ---- Checkout ringkas untuk Indonesia ----
add_filter('woocommerce_countries_allowed_countries', function () { return ['ID' => 'Indonesia']; });
// "Kirim ke alamat lain" otomatis tercentang bila alamat pengiriman tersimpan berbeda dari alamat penagihan
add_filter('woocommerce_ship_to_different_address_checked', function () {
    $c = WC()->customer;
    if (!$c || $c->get_shipping_address_1() === '') return false;
    foreach (['first_name', 'last_name', 'address_1', 'city', 'state', 'postcode'] as $k)
        if (trim($c->{"get_shipping_$k"}()) !== trim($c->{"get_billing_$k"}())) return 1;
    return false;
});
add_filter('woocommerce_checkout_fields', function ($f) {
    unset($f['billing']['billing_company'], $f['billing']['billing_address_2']);
    $b = &$f['billing'];
    $b['billing_first_name'] = array_merge($b['billing_first_name'], ['label' => 'Nama depan', 'priority' => 10, 'class' => ['form-row-first']]);
    $b['billing_last_name']  = array_merge($b['billing_last_name'], ['label' => 'Nama belakang', 'required' => false, 'priority' => 20, 'class' => ['form-row-last']]);
    $b['billing_address_1']  = array_merge($b['billing_address_1'], ['label' => 'Alamat lengkap', 'type' => 'textarea', 'placeholder' => 'Nama jalan, nomor rumah, RT/RW', 'priority' => 30, 'class' => ['form-row-wide']]);
    $b['billing_state']      = array_merge($b['billing_state'], ['label' => 'Provinsi', 'required' => true, 'priority' => 35, 'class' => ['form-row-wide', 'address-field', 'update_totals_on_change']]);
    $b['billing_city']       = array_merge($b['billing_city'], ['label' => 'Kota / Kabupaten', 'placeholder' => 'Contoh: Surabaya', 'priority' => 40, 'class' => ['form-row-first']]);
    $b['billing_postcode']   = array_merge($b['billing_postcode'], ['label' => 'Kode pos', 'required' => false, 'priority' => 50, 'class' => ['form-row-last']]);
    $b['billing_email']      = array_merge($b['billing_email'], ['label' => 'Email', 'priority' => 60, 'class' => ['form-row-wide']]);
    $b['billing_phone']      = array_merge($b['billing_phone'], ['label' => 'Telepon / WhatsApp', 'priority' => 70, 'class' => ['form-row-wide']]);
    // alamat pengiriman: susunan yang sama dengan alamat penagihan
    unset($f['shipping']['shipping_company'], $f['shipping']['shipping_address_2']);
    foreach (['first_name', 'last_name', 'address_1', 'state', 'city', 'postcode'] as $k) {
        foreach (['label', 'type', 'placeholder', 'priority', 'class', 'required'] as $x)
            if (isset($b["billing_$k"][$x])) $f['shipping']["shipping_$k"][$x] = $b["billing_$k"][$x];
    }
    $f['shipping']['shipping_phone'] = ['label' => 'Telepon penerima', 'type' => 'tel', 'required' => false, 'priority' => 70, 'class' => ['form-row-wide'], 'validate' => ['phone']];
    $f['order']['order_comments']['label'] = 'Catatan pesanan';
    $f['order']['order_comments']['placeholder'] = 'Contoh: tolong dikemas sebagai kado';
    return $f;
});
add_filter('woocommerce_order_button_text', function () { return 'Buat pesanan'; });
add_filter('woocommerce_cart_item_remove_link', function ($html) { return str_replace('&times;', '&times;', $html); });

// ---- Terjemahan teks WooCommerce yang tampil di keranjang dan checkout ----
add_filter('gettext', function ($t, $text) {
    static $m = [
        'Product' => 'Produk', 'Price' => 'Harga', 'Quantity' => 'Jumlah', 'Cart totals' => 'Total keranjang',
        'Subtotal' => 'Subtotal', 'Total' => 'Total', 'Shipping' => 'Pengiriman', 'Proceed to checkout' => 'Lanjut ke pembayaran',
        'Coupon:' => 'Kupon:', 'Coupon code' => 'Kode kupon', 'Apply coupon' => 'Pakai kupon', 'Coupon' => 'Kupon',
        'Update cart' => 'Perbarui keranjang', 'Remove' => 'Hapus', 'Your order' => 'Pesanan Anda', 'Place order' => 'Buat pesanan',
        'Billing details' => 'Detail pembayaran', 'Billing &amp; Shipping' => 'Detail pembayaran dan pengiriman', 'Billing & Shipping' => 'Detail pembayaran dan pengiriman',
        'Additional information' => 'Informasi tambahan', 'Order notes' => 'Catatan pesanan', 'Have a coupon?' => 'Punya kupon?',
        'Click here to enter your code' => 'Klik di sini untuk memasukkan kode', 'If you have a coupon code, please apply it below.' => 'Jika punya kode kupon, masukkan di bawah ini.',
        'Your cart is currently empty.' => 'Keranjang Anda masih kosong.', 'Return to shop' => 'Kembali ke toko',
        'Remove this item' => 'Hapus item ini', 'Cart updated.' => 'Keranjang diperbarui.',
        'Thank you. Your order has been received.' => 'Terima kasih. Pesanan Anda sudah kami terima.',
        'Order number:' => 'Nomor pesanan:', 'Date:' => 'Tanggal:', 'Email:' => 'Email:', 'Total:' => 'Total:', 'Payment method:' => 'Metode pembayaran:',
        'Order details' => 'Detail pesanan', 'Order received' => 'Pesanan diterima', 'Billing address' => 'Alamat penagihan',
        'Direct bank transfer' => 'Transfer bank', 'Make your payment directly into our bank account. Please use your Order ID as the payment reference. Your order will not be shipped until the funds have cleared in our account.' => 'Transfer ke rekening kami dan tuliskan nomor pesanan sebagai berita transfer. Pesanan dikirim setelah pembayaran kami terima.',
        'Our bank details' => 'Rekening kami', 'Bank:' => 'Bank:', 'Account number:' => 'Nomor rekening:', 'Account name:' => 'Atas nama:',
        'Shipping costs are calculated during checkout.' => 'Ongkos kirim dihitung saat pembayaran.',
        'Enter your address to view shipping options.' => 'Isi alamat untuk melihat pilihan pengiriman.',
        'There are no shipping options available. Please ensure that your address has been entered correctly, or contact us if you need any help.' => 'Belum ada pilihan pengiriman. Periksa alamat Anda atau hubungi kami.',
        'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our %s.' => 'Data pribadi Anda hanya dipakai untuk memproses pesanan dan mendukung pengalaman berbelanja di situs ini, sesuai %s.',
        'privacy policy' => 'kebijakan privasi', 'Create an account?' => 'Buat akun?', 'Create account password' => 'Kata sandi akun',
        'Returning customer?' => 'Sudah punya akun?', 'Click here to login' => 'Klik di sini untuk masuk',
        'Update totals' => 'Perbarui total', 'Free shipping' => 'Gratis ongkir', 'required' => 'wajib', 'Required' => 'Wajib',
        'Country / Region' => 'Negara', 'Street address' => 'Alamat lengkap', 'Town / City' => 'Kota / Kabupaten', 'Postcode / ZIP' => 'Kode pos',
        'Phone' => 'Telepon / WhatsApp', 'Email address' => 'Email', 'First name' => 'Nama depan', 'Last name' => 'Nama belakang', 'optional' => 'opsional',
        'Shipment' => 'Pengiriman', 'Shipping to %s.' => 'Dikirim ke %s.', 'Change address' => 'Ubah alamat', 'Calculate shipping' => 'Hitung ongkir',
        'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our [privacy_policy].' => 'Data pribadi Anda hanya dipakai untuk memproses pesanan dan mendukung pengalaman berbelanja di situs ini, sesuai [privacy_policy].',
        'Order notes' => 'Catatan pesanan', 'Notes about your order, e.g. special notes for delivery.' => 'Catatan untuk pesanan Anda, misalnya permintaan khusus pengiriman.',
        'Choose an option' => 'Pilih opsi', 'Ship to a different address?' => 'Kirim ke alamat yang berbeda?', 'Province' => 'Provinsi', 'Select an option&hellip;' => 'Pilih provinsi&hellip;', 'State / County' => 'Provinsi', 'View cart' => 'Lihat keranjang', 'Checkout' => 'Pembayaran', 'Cart' => 'Keranjang',
    ];
    return $m[$text] ?? $t;
}, 30, 2);
add_filter('gettext_with_context', function ($t, $text, $ctx) {
    if ($ctx === 'Product subtotal') return 'Subtotal';
    return $t;
}, 30, 3);

// ---- Sisa teks yang tidak lewat gettext biasa ----
add_filter('woocommerce_shipping_package_name', function () { return 'Pengiriman'; }, 20);
add_filter('wp_date', function ($d) {
    static $m = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'October' => 'Oktober', 'December' => 'Desember', 'Aug' => 'Agu', 'Oct' => 'Okt', 'Dec' => 'Des',
                 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    return strtr($d, $m);
}, 10);
add_filter('gettext', function ($t, $text) {
    static $m = ['Postcode / ZIP:' => 'Kode pos:', 'Town / City:' => 'Kota / Kabupaten:', 'Postcode' => 'Kode pos', 'Update' => 'Perbarui', 'Shipping:' => 'Pengiriman:', 'Account number' => 'Nomor rekening', 'Account name' => 'Atas nama', 'Bank name' => 'Nama bank', 'Account Number' => 'Nomor rekening'];
    return $m[$text] ?? $t;
}, 31, 2);


// ---- Aturan alamat Indonesia (skrip bawaan WooCommerce menimpa label di atas tanpa ini) ----
add_filter('woocommerce_get_country_locale', function ($l) {
    $l['ID']['address_1']['placeholder'] = 'Nama jalan, nomor rumah, RT/RW';
    $l['ID']['postcode']['required'] = false;
    $l['ID']['state']['label'] = 'Provinsi';
    return $l;
});

// ---- Pesan keranjang yang masih berbahasa Inggris ----
add_filter('wc_add_to_cart_message_html', function ($m, $produk) {
    $nama = [];
    foreach ((array) $produk as $id => $n) $nama[] = '&ldquo;' . esc_html(get_the_title($id)) . '&rdquo;';
    return '<a href="' . esc_url(wc_get_cart_url()) . '" class="button wc-forward">Lihat keranjang</a> ' . implode(', ', $nama) . ' sudah masuk keranjang.';
}, 20, 2);
add_filter('gettext', function ($t, $text) {
    static $m = [
        '%s removed.' => '%s dihapus.', 'Undo?' => 'Batalkan?', 'Add to cart' => 'Tambah ke keranjang', 'Read more' => 'Lihat produk',
        'Sorry, we do not have enough "%1$s" in stock to fulfill your order (%2$s available). We apologize for any inconvenience caused.' => 'Stok "%1$s" tidak cukup (tersedia %2$s).',
        'You cannot add that amount to the cart &mdash; we have %1$s in stock and you already have %2$s in your cart.' => 'Jumlah melebihi stok: tersedia %1$s, di keranjang sudah %2$s.',
        'Sorry, "%s" is not in stock. Please edit your cart and try again. We apologize for any inconvenience caused.' => '"%s" sedang habis. Ubah keranjang lalu coba lagi.',
        'Out of stock' => 'Stok habis', '%s in stock' => 'Stok %s', 'SKU:' => 'SKU:', 'Category:' => 'Kategori:', 'Related products' => 'Produk terkait', 'Description' => 'Deskripsi', 'Additional information' => 'Informasi tambahan',
        'Default sorting' => 'Urutan bawaan', 'Sort by popularity' => 'Terlaris', 'Sort by latest' => 'Terbaru', 'Sort by price: low to high' => 'Harga terendah', 'Sort by price: high to low' => 'Harga tertinggi', 'Sale!' => 'Diskon',
    ];
    return $m[$text] ?? $t;
}, 36, 2);
