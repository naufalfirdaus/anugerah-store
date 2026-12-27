<?php
// Tema blok tidak memuat style.css otomatis di front end, jadi dimuat di sini.
add_action('wp_enqueue_scripts', function () {
    $file = get_stylesheet_directory() . '/style.css';
    wp_enqueue_style('anugerah-store', get_stylesheet_uri(), [], file_exists($file) ? filemtime($file) : null);
});
add_action('after_setup_theme', function () {
    add_editor_style('style.css');
});
