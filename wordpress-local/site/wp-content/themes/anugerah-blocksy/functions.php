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
