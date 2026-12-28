<?php
/**
 * Plugin Name: Renungan Harian
 * Description: Shortcode [renungan_harian] dan [renungan_pekan]. Ayat berganti setiap hari (zona waktu situs). Dibuat otomatis oleh build.py.
 * Kolom ke-4 (teks) sengaja kosong: isi dengan teks ayat dari terjemahan yang izin pemakaiannya sudah Anda pastikan.
 */
if (!defined('ABSPATH')) exit;

function ak_renungan_data() {
    return [
        'Mazmur 23:1-3',
        'Yohanes 3:16',
        'Filipi 4:6-7',
        'Amsal 3:5-6',
        'Yosua 1:9',
        'Yesaya 41:10',
        'Matius 11:28',
        'Roma 8:28',
        'Mazmur 46:2',
        'Yeremia 29:11',
        'Matius 6:33',
        '1 Korintus 13:4-7',
        'Galatia 5:22-23',
        'Mazmur 121:1-2',
        'Efesus 2:8-9',
        '2 Timotius 1:7',
        'Mazmur 119:105',
        'Matius 5:14-16',
        'Yakobus 1:5',
        'Ibrani 11:1',
        'Mazmur 37:4-5',
        'Roma 12:2',
        '1 Petrus 5:7',
        'Ratapan 3:22-23',
        'Mazmur 27:1',
        'Yohanes 14:27',
        'Matius 28:20',
        'Kolose 3:23',
        'Amsal 16:3',
        'Mazmur 91:1-2',
        'Yohanes 15:5',
        'Roma 5:8',
        'Mikha 6:8',
        '1 Tesalonika 5:16-18',
        'Mazmur 34:9',
        'Lukas 1:37',
        'Matius 7:7-8',
        'Efesus 4:32',
        'Pengkhotbah 3:1',
        'Mazmur 90:12'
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
    $i = ((int) floor(strtotime(wp_date('Y-m-d', $ts) . ' UTC') / 86400)) % count($d);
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
