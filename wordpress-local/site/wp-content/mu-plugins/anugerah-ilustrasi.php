<?php
/**
 * Plugin Name: Anugerah - Ilustrasi Produk
 * Description: Menampilkan emoji berlatar gradien sebagai gambar produk yang belum punya foto. Dibuat otomatis oleh build.py.
 */
if (!defined('ABSPATH')) exit;

function ak_cat_style() {
    return [
        'Alkitab' => ['📖', '#2E4A8B', '#1B2A49'],
        'Buku Rohani' => ['📚', '#7A1F2B', '#4A1019'],
        'Perhiasan Rohani' => ['✝️', '#C9A24B', '#8E6F25'],
        'Merchandise' => ['☕', '#3E7C74', '#1F4D48'],
        'Dekorasi Rumah' => ['🕊️', '#8C7AA8', '#5B4A78'],
        'Paket Hadiah' => ['🎁', '#B5532F', '#7E3016']
    ];
}
function ak_emoji_map() {
    return [
        'ALK-001' => '📖',
        'ALK-002' => '📕',
        'ALK-003' => '📘',
        'ALK-004' => '📗',
        'ALK-005' => '🧒',
        'ALK-006' => '✍️',
        'BKU-001' => '🌅',
        'BKU-002' => '🙏',
        'BKU-003' => '🎶',
        'BKU-004' => '🖍️',
        'PRH-001' => '✝️',
        'PRH-002' => '💍',
        'PRH-003' => '📿',
        'PRH-004' => '🕊️',
        'MRC-001' => '👕',
        'MRC-002' => '👜',
        'MRC-003' => '☕',
        'MRC-004' => '🥤',
        'MRC-005' => '🏷️',
        'MRC-006' => '📓',
        'MRC-007' => '🗂️',
        'DKR-001' => '🖼️',
        'DKR-002' => '✝️',
        'DKR-003' => '📅',
        'PKT-001' => '🎁',
        'PKT-002' => '🎀',
        'PKT-003' => '💒'
    ];
}

function ak_icons() {
    return [
        'Alkitab' => 'M10 8h22a4 4 0 0 1 4 4v28H14a4 4 0 0 1-4-4z M10 36a4 4 0 0 1 4-4h22 M24 13v10 M19 17h10',
        'Buku Rohani' => 'M8 40V10h8v30z M16 40V14h8v26z M26 40l8-26 8 3-8 26z',
        'Perhiasan Rohani' => 'M12 4c0 9 24 9 24 0 M24 14v28 M14 23h20',
        'Merchandise' => 'M10 14h22v20a6 6 0 0 1-6 6H16a6 6 0 0 1-6-6z M32 18h4a4 4 0 0 1 0 12h-4 M16 5c0 3 3 3 3 6 M24 5c0 3 3 3 3 6',
        'Dekorasi Rumah' => 'M8 8h32v32H8z M24 14v20 M16 21h16',
        'Paket Hadiah' => 'M8 20h32v6H8z M10 26h28v14H10z M24 20v20 M24 20c-6 0-10-8-4-9 4-1 4 5 4 9 M24 20c6 0 10-8 4-9-4-1-4 5-4 9'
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
        '<div class="ak-art%s" style="color:%s" role="img" aria-label="%s"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg></div>',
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
    if ($reg > 0 && $sale > 0 && $sale < $reg) return '<span class="onsale">-' . round((1 - $sale / $reg) * 100) . '%</span>';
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
            $content = '<div class="ak-artwrap">' . $content . '<span class="onsale">-' . round((1 - $sale / $reg) * 100) . '%</span></div>';
        }
    }
    return $content;
}, 10, 2);
