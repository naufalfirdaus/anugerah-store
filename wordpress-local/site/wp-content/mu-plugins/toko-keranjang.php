<?php
/**
 * Plugin Name: Toko - Keranjang pilihan
 * Description: Maksimal 99 barang di keranjang, dan pelanggan bisa mencentang barang mana yang dilanjutkan ke pesanan.
 *              Barang yang tidak dicentang disisihkan selama pembayaran, lalu dikembalikan ke keranjang.
 */
if (!defined('ABSPATH')) exit;

const AK_MAKS_BARANG = 99;

/* ---------- Batas 99 barang (dihitung dari jumlah, termasuk yang sedang disisihkan) ---------- */
function ak_jumlah_keranjang() {
    $n = WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
    foreach ((array) (WC()->session ? WC()->session->get('ak_sisih', []) : []) as $i) $n += (int) $i['quantity'];
    return $n;
}
function ak_pesan_maks() { wc_add_notice('Keranjang maksimal ' . AK_MAKS_BARANG . ' barang. Kurangi jumlahnya atau selesaikan pesanan lebih dulu.', 'error'); }
add_filter('woocommerce_add_to_cart_validation', function ($ok, $pid, $qty) {
    if ($ok && ak_jumlah_keranjang() + (int) $qty > AK_MAKS_BARANG) { ak_pesan_maks(); return false; }
    return $ok;
}, 20, 3);
add_filter('woocommerce_update_cart_validation', function ($ok, $key, $item, $qty) {
    if ($ok && ak_jumlah_keranjang() - (int) $item['quantity'] + (int) $qty > AK_MAKS_BARANG) { ak_pesan_maks(); return false; }
    return $ok;
}, 20, 4);

/* ---------- Simpan barang yang TIDAK dicentang (barang baru otomatis ikut tercentang) ---------- */
function ak_tidak_dipilih() { return WC()->session ? (array) WC()->session->get('ak_tidak', []) : []; }
add_action('wc_ajax_ak_pilih', function () {
    check_ajax_referer('ak_pilih', 'nonce');
    $tidak = isset($_POST['tidak']) ? array_map('sanitize_key', (array) wp_unslash($_POST['tidak'])) : [];
    WC()->session->set('ak_tidak', array_values(array_filter($tidak)));
    wp_send_json_success();
});

/* ---------- Sisihkan saat pembayaran, kembalikan setelahnya ---------- */
function ak_sisihkan() {
    if (!WC()->cart || !WC()->session) return;
    $tidak = ak_tidak_dipilih(); $sisih = (array) WC()->session->get('ak_sisih', []); $ubah = false;
    foreach (WC()->cart->get_cart() as $key => $item) {
        if (!in_array($key, $tidak, true)) continue;
        $sisih[$key] = ['product_id' => $item['product_id'], 'variation_id' => $item['variation_id'], 'variation' => $item['variation'], 'quantity' => $item['quantity']];
        WC()->cart->remove_cart_item($key); $ubah = true;
    }
    if ($ubah) { WC()->session->set('ak_sisih', $sisih); WC()->cart->calculate_totals(); }
}
function ak_kembalikan() {
    if (!WC()->cart || !WC()->session) return;
    $sisih = (array) WC()->session->get('ak_sisih', []);
    if (!$sisih) return;
    WC()->session->set('ak_sisih', []);
    $GLOBALS['ak_kembalikan'] = true;
    foreach ($sisih as $i) WC()->cart->add_to_cart($i['product_id'], $i['quantity'], $i['variation_id'], $i['variation']);
    $GLOBALS['ak_kembalikan'] = false;
}
add_action('template_redirect', function () {
    if (!function_exists('is_checkout')) return;
    if (is_checkout() && !is_wc_endpoint_url('order-received') && !is_wc_endpoint_url('order-pay')) ak_sisihkan();
    // hanya di halaman toko yang jelas, agar permintaan berkas yang hilang (404) tidak mengembalikan barang di tengah pembayaran
    elseif (is_cart() || is_shop() || is_product() || is_product_category() || is_front_page() || is_account_page() || is_page('bayar')) ak_kembalikan();
}, 30);
add_action('woocommerce_checkout_update_order_review', 'ak_sisihkan', 1);
add_action('woocommerce_before_checkout_process', 'ak_sisihkan', 1);

/* ---------- Tampilan keranjang ---------- */
// bukan lewat filter nama produk: templat keranjang membuang elemen input dari sana
add_action('woocommerce_after_cart_item_name', function ($item, $key) {
    echo '<label class="ak-pilih"><input type="checkbox" class="ak-pilih__kotak" value="' . esc_attr($key) . '" data-jumlah="' . (int) $item['quantity'] . '" data-subtotal="' . esc_attr((float) $item['line_subtotal']) . '"' . (in_array($key, ak_tidak_dipilih(), true) ? '' : ' checked') . '> Ikut dipesan</label>';
}, 10, 2);

add_action('init', function () { remove_action('woocommerce_proceed_to_checkout', 'woocommerce_button_proceed_to_checkout', 20); });
add_action('woocommerce_proceed_to_checkout', function () {
    echo '<div class="ak-ringkas-pilih" data-nonce="' . esc_attr(wp_create_nonce('ak_pilih')) . '" data-url="' . esc_url(WC_AJAX::get_endpoint('ak_pilih')) . '">'
        . '<label class="ak-pilih ak-pilih--semua"><input type="checkbox" class="ak-pilih__semua"> Pilih semua</label>'
        . '<p><span class="ak-ringkas-pilih__n"></span><strong class="ak-ringkas-pilih__total"></strong></p>'
        . '<small>Ongkos kirim dihitung di halaman pembayaran. Maksimal ' . AK_MAKS_BARANG . ' barang per keranjang.</small>'
        . '<a class="checkout-button button alt wc-forward" href="' . esc_url(wc_get_checkout_url()) . '">Lanjut ke pembayaran</a></div>';
}, 20);

add_action('wp_footer', function () {
    if (!is_cart()) return; ?>
<script>(function(){
var rp=function(n){return "Rp"+Math.round(n).toLocaleString("id-ID");};
function kotak(){return Array.prototype.slice.call(document.querySelectorAll(".ak-pilih__kotak"));}
function hitung(){
  var k=kotak(),n=0,t=0,dipilih=0;
  k.forEach(function(c){if(c.checked){dipilih++;n+=+c.dataset.jumlah;t+=+c.dataset.subtotal;}});
  var w=document.querySelector(".ak-ringkas-pilih");if(!w)return;
  w.querySelector(".ak-ringkas-pilih__n").textContent=n+" barang dipilih";
  w.querySelector(".ak-ringkas-pilih__total").textContent=rp(t);
  w.querySelector(".ak-pilih__semua").checked=dipilih===k.length;
  var b=w.querySelector(".checkout-button");b.classList.toggle("disabled",!dipilih);b.setAttribute("aria-disabled",dipilih?"false":"true");
}
var antre=Promise.resolve();
function simpan(){
  var w=document.querySelector(".ak-ringkas-pilih");if(!w)return antre;
  var d=new URLSearchParams();d.append("nonce",w.dataset.nonce);
  kotak().forEach(function(c){if(!c.checked)d.append("tidak[]",c.value);});
  antre=antre.then(function(){return fetch(w.dataset.url,{method:"POST",credentials:"same-origin",body:d});}).catch(function(){});
  return antre;
}
document.addEventListener("change",function(e){
  if(e.target.classList.contains("ak-pilih__semua"))kotak().forEach(function(c){c.checked=e.target.checked;});
  else if(!e.target.classList.contains("ak-pilih__kotak"))return;
  hitung();simpan();
});
document.addEventListener("click",function(e){
  var a=e.target.closest&&e.target.closest(".ak-ringkas-pilih .checkout-button");if(!a)return;
  e.preventDefault();e.stopPropagation();
  if(a.classList.contains("disabled"))return;
  simpan().then(function(){location.href=a.href;});
},true);
if(window.jQuery)jQuery(document.body).on("updated_cart_totals updated_wc_div",hitung);
hitung();
})();</script>
<?php });
