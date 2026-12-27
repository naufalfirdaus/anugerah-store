<?php
/**
 * Plugin Name: Renungan Harian
 * Description: Shortcode [renungan_harian] dan [renungan_pekan]. Ayat berganti setiap hari (zona waktu situs). Dibuat otomatis oleh build.py.
 * Kolom ke-4 (teks) sengaja kosong: isi dengan teks ayat dari terjemahan yang izin pemakaiannya sudah Anda pastikan.
 */
if (!defined('ABSPATH')) exit;

function ak_renungan_data() {
    return [
        ['Mazmur 23:1-3', 'Tuhan Gembalaku', 'Tuhan menggembalakan kita seperti gembala yang baik: Ia mencukupi kebutuhan, memberi tempat beristirahat, dan menuntun ke jalan yang benar.', ''],
        ['Yohanes 3:16', 'Kasih Allah', 'Allah begitu mengasihi dunia sehingga Ia memberikan Anak-Nya, supaya setiap orang yang percaya beroleh hidup yang kekal.', ''],
        ['Filipi 4:6-7', 'Damai Sejahtera', 'Jangan khawatir. Sampaikan segala hal kepada Allah dengan doa dan ucapan syukur, dan damai-Nya akan menjaga hati dan pikiran kita.', ''],
        ['Amsal 3:5-6', 'Percaya Penuh', 'Percayalah kepada Tuhan dengan segenap hati dan jangan bersandar pada pengertian sendiri. Akuilah Dia, dan Ia akan meluruskan jalanmu.', ''],
        ['Yosua 1:9', 'Kuat dan Berani', 'Tuhan menyuruh kita kuat dan berani, tidak takut dan tidak gentar, karena Ia menyertai ke mana pun kita pergi.', ''],
        ['Yesaya 41:10', 'Jangan Takut', 'Allah menyertai, meneguhkan, menolong, dan memegang umat-Nya dengan tangan-Nya yang kuat.', ''],
        ['Matius 11:28', 'Datanglah kepada-Ku', 'Yesus mengundang mereka yang letih dan berbeban berat untuk datang kepada-Nya dan mendapat kelegaan.', ''],
        ['Roma 8:28', 'Kebaikan dalam Segala Hal', 'Bagi orang yang mengasihi Allah, Ia turut bekerja dalam segala sesuatu untuk mendatangkan kebaikan.', ''],
        ['Mazmur 46:2', 'Tempat Berlindung', 'Allah adalah tempat perlindungan dan kekuatan kita, penolong yang selalu hadir pada waktu kesesakan.', ''],
        ['Yeremia 29:11', 'Rancangan Damai', 'Allah memiliki rancangan damai sejahtera, bukan kecelakaan, untuk memberikan masa depan yang penuh harapan.', ''],
        ['Matius 6:33', 'Utamakan Kerajaan Allah', 'Carilah dahulu Kerajaan Allah dan kebenaran-Nya, maka semua yang lain akan ditambahkan kepada kita.', ''],
        ['1 Korintus 13:4-7', 'Kasih Itu', 'Kasih itu sabar dan murah hati, tidak iri, tidak sombong, tidak mencari keuntungan sendiri, dan menanggung segala sesuatu.', ''],
        ['Galatia 5:22-23', 'Buah Roh', 'Buah Roh adalah kasih, sukacita, damai sejahtera, kesabaran, kemurahan, kebaikan, kesetiaan, kelemahlembutan, dan penguasaan diri.', ''],
        ['Mazmur 121:1-2', 'Pertolongan dari Tuhan', 'Pertolongan kita datang dari Tuhan, yang menjadikan langit dan bumi.', ''],
        ['Efesus 2:8-9', 'Anugerah', 'Kita diselamatkan oleh anugerah melalui iman. Itu bukan hasil usaha kita, sehingga tak seorang pun dapat memegahkan diri.', ''],
        ['2 Timotius 1:7', 'Roh Keberanian', 'Allah tidak memberi kita roh ketakutan, melainkan roh yang membuat kita berani, penuh kasih, dan mampu menguasai diri.', ''],
        ['Mazmur 119:105', 'Firman yang Menerangi', 'Firman Tuhan adalah pelita bagi kaki dan terang bagi jalan kita.', ''],
        ['Matius 5:14-16', 'Terang Dunia', 'Kita adalah terang dunia. Biarlah terang itu bercahaya supaya orang melihat perbuatan baik kita dan memuliakan Bapa di surga.', ''],
        ['Yakobus 1:5', 'Meminta Hikmat', 'Jika kita kekurangan hikmat, mintalah kepada Allah yang memberi dengan murah hati dan tidak mencela.', ''],
        ['Ibrani 11:1', 'Arti Iman', 'Iman adalah keyakinan akan hal-hal yang kita harapkan, dan bukti dari hal-hal yang belum kita lihat.', ''],
        ['Mazmur 37:4-5', 'Bergembira dalam Tuhan', 'Bergembiralah karena Tuhan, serahkan jalanmu kepada-Nya dan percayalah, maka Ia akan bertindak.', ''],
        ['Roma 12:2', 'Budi yang Diperbarui', 'Jangan mengikuti pola dunia ini. Berubahlah oleh pembaruan budi supaya kita dapat mengenali kehendak Allah.', ''],
        ['1 Petrus 5:7', 'Serahkan Kekhawatiran', 'Serahkan segala kekhawatiran kita kepada Allah, sebab Ia peduli dan memelihara kita.', ''],
        ['Ratapan 3:22-23', 'Setia Setiap Pagi', 'Kasih setia Tuhan tidak pernah habis dan rahmat-Nya baru setiap pagi. Besar kesetiaan-Nya.', ''],
        ['Mazmur 27:1', 'Terang dan Keselamatan', 'Tuhan adalah terang dan keselamatanku. Kepada siapa aku harus takut?', ''],
        ['Yohanes 14:27', 'Damai dari Yesus', 'Yesus meninggalkan damai sejahtera-Nya bagi kita, bukan damai seperti yang diberikan dunia, sehingga hati kita tidak gelisah dan takut.', ''],
        ['Matius 28:20', 'Aku Menyertai Kamu', 'Yesus berjanji menyertai murid-murid-Nya senantiasa sampai akhir zaman.', ''],
        ['Kolose 3:23', 'Bekerja untuk Tuhan', 'Apa pun yang kita kerjakan, lakukanlah dengan segenap hati seperti untuk Tuhan dan bukan untuk manusia.', ''],
        ['Amsal 16:3', 'Serahkan Pekerjaanmu', 'Serahkan perbuatan kita kepada Tuhan, maka rencana kita akan terlaksana.', ''],
        ['Mazmur 91:1-2', 'Dalam Naungan-Nya', 'Orang yang berlindung pada Allah Yang Mahatinggi akan tinggal dalam naungan-Nya, dan berkata: Tuhan tempat perlindunganku.', ''],
        ['Yohanes 15:5', 'Tinggal dalam Kristus', 'Yesus adalah pokok anggur dan kita rantingnya. Jika kita tinggal di dalam Dia, kita berbuah banyak. Tanpa Dia kita tidak dapat berbuat apa-apa.', ''],
        ['Roma 5:8', 'Kasih yang Nyata', 'Allah membuktikan kasih-Nya kepada kita: Kristus mati bagi kita ketika kita masih berdosa.', ''],
        ['Mikha 6:8', 'Yang Dituntut Tuhan', 'Tuhan meminta kita berlaku adil, mencintai kesetiaan, dan hidup dengan rendah hati di hadapan Allah.', ''],
        ['1 Tesalonika 5:16-18', 'Sukacita dan Syukur', 'Bersukacitalah selalu, berdoalah tanpa henti, dan bersyukurlah dalam segala keadaan.', ''],
        ['Mazmur 34:9', 'Kecaplah Kebaikan-Nya', 'Rasakan dan lihatlah betapa baiknya Tuhan. Berbahagialah orang yang berlindung pada-Nya.', ''],
        ['Lukas 1:37', 'Tidak Ada yang Mustahil', 'Bagi Allah tidak ada yang mustahil.', ''],
        ['Matius 7:7-8', 'Mintalah, Carilah, Ketoklah', 'Mintalah maka akan diberikan, carilah maka akan kita temukan, ketoklah maka pintu akan dibukakan.', ''],
        ['Efesus 4:32', 'Saling Mengampuni', 'Hendaklah kita ramah dan penuh kasih seorang terhadap yang lain, dan saling mengampuni seperti Allah mengampuni kita di dalam Kristus.', ''],
        ['Pengkhotbah 3:1', 'Ada Waktunya', 'Untuk segala sesuatu ada masanya, dan untuk setiap kegiatan di bawah langit ada waktunya.', ''],
        ['Mazmur 90:12', 'Menghitung Hari', 'Ajarlah kami menghitung hari-hari kami sedemikian rupa, sehingga kami beroleh hati yang bijaksana.', '']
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
    $i = ((int) floor(strtotime(wp_date('Y-m-d', $ts) . ' UTC') / 86400)) % count($d);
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
