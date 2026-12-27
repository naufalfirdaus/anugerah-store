<?php
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('anugerah-fonts', 'https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap', [], null);
    $file = get_stylesheet_directory() . '/style.css';
    wp_enqueue_style('anugerah-blocksy', get_stylesheet_uri(), ['ct-main-styles'], file_exists($file) ? filemtime($file) : null);
}, 20);

// Tombol WhatsApp mengambang (nomor diatur di setup.php lewat opsi ak_wa)
add_action('wp_footer', function () {
    $wa = preg_replace('/\D/', '', get_option('ak_wa', ''));
    if (!$wa) return;
    echo '<a class="ak-wa" href="https://wa.me/' . esc_attr($wa) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="#fff" aria-hidden="true"><path d="M12 3C7 3 3 6.6 3 11c0 2 .8 3.8 2.2 5.2L4 21l4.2-1.5c1.2.4 2.4.5 3.8.5 5 0 9-3.6 9-8s-4-9-9-9z"/></svg><span>Butuh bantuan?</span></a>';
});

add_action('wp_enqueue_scripts', function () {
    $f = get_stylesheet_directory() . '/slider.js';
    wp_enqueue_script('anugerah-slider', get_stylesheet_directory_uri() . '/slider.js', [], file_exists($f) ? filemtime($f) : null, ['in_footer' => true, 'strategy' => 'defer']);
}, 20);

add_action('wp_enqueue_scripts', function () {
    $f = get_stylesheet_directory() . '/search.js';
    wp_enqueue_script('anugerah-search', get_stylesheet_directory_uri() . '/search.js', [], file_exists($f) ? filemtime($f) : null, ['in_footer' => true, 'strategy' => 'defer']);
}, 20);

add_action('wp_enqueue_scripts', function () {
    $f = get_stylesheet_directory() . '/cartpanel.js';
    wp_enqueue_script('anugerah-cartpanel', get_stylesheet_directory_uri() . '/cartpanel.js', [], file_exists($f) ? filemtime($f) : null, ['in_footer' => true, 'strategy' => 'defer']);
}, 20);



// Muat potongan JS panel Blocksy (berisi logika buka/tutup panel hamburger) sejak awal halaman, bukan menunggu klik pertama.
// Tanpa ini, klik pertama harus mengunduh potongan itu dulu dan, bila server lambat, panel terlihat terbuka tetapi masih terkunci (inert),
// sehingga klik "tembus" dan menu terasa mati. Berkasnya dicari lewat isinya (nomor potongan berubah antar versi) lalu di-cache.
add_action('wp_enqueue_scripts', function () {
    $ver = wp_get_theme('blocksy')->get('Version');
    $files = get_transient('ak_panel_chunks_' . $ver);
    if ($files === false) {
        $files = [];
        $dir = get_template_directory() . '/static/bundle/';
        foreach ((array) glob($dir . '[0-9]*.js') as $file) {
            if (strpos((string) file_get_contents($file), 'shouldBeInert') !== false) $files[] = basename($file);
        }
        set_transient('ak_panel_chunks_' . $ver, $files, WEEK_IN_SECONDS);
    }
    foreach ($files as $i => $name) {
        wp_enqueue_script('ak-panel-chunk-' . $i, get_template_directory_uri() . '/static/bundle/' . $name, ['ct-scripts'], null, ['in_footer' => true, 'strategy' => 'defer']);
    }
}, 30);
