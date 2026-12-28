"""Uji asap dan keamanan. Dipanggil oleh ../tes.sh dengan alamat salinan wp-content."""
import glob, html, http.cookiejar, json, os, re, socket, sqlite3, struct, subprocess, sys, time, urllib.error, urllib.parse, urllib.request, zlib

WPC = sys.argv[1]; PORT = int(os.environ['PORT']); U = f'http://127.0.0.1:{PORT}'
AKAR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
gagal = []

def cek(nama, ok, info=''):
    print(('  lolos  ' if ok else '  GAGAL  ') + nama + ('' if ok else f'  -> {info}'))
    if not ok: gagal.append(nama)

def nyalakan():
    subprocess.run(['pkill', '-f', f'wp-playground-cli server --port {PORT}']); time.sleep(2)
    log = open(WPC + '/../server.log', 'w')
    subprocess.Popen(['./start.sh'], cwd=AKAR, stdout=log, stderr=log, start_new_session=True)
    for _ in range(200):
        t = open(log.name).read()
        if 'WordPress is running' in t: return
        if 'percobaan 4' in t: break
        time.sleep(3)
    sys.exit('server tidak menyala:\n' + open(log.name).read()[-2000:])

def klien(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def minta(o, jalur, data=None, header={}):
    url = jalur if jalur.startswith('http') else U + jalur
    try:
        r = o.open(urllib.request.Request(url, data=data, headers=header), timeout=180)
        return r.status, r.read().decode('utf-8', 'replace'), r.geturl()
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace'), url
def kirim(o, jalur, d): return minta(o, jalur, urllib.parse.urlencode(d).encode())
def berkas_db():   # versi baru Playground memindahkan database ke folder acak
    return (glob.glob(WPC + '/database/.ht.*/.ht.sqlite') + [WPC + '/database/.ht.sqlite'])[0]
def db(q, *a):
    c = sqlite3.connect(berkas_db(), timeout=60)
    try: r = c.execute(q, a).fetchall(); c.commit(); return r
    finally: c.close()
def nilai(q, *a):
    r = db(q, *a); return r[0][0] if r else None
def opsi(n): return nilai('select option_value from wp_options where option_name=?', n)
def produk(sku): return nilai("select post_id from wp_postmeta where meta_key='_sku' and meta_value=?", sku)
def meta(i, k): return nilai('select meta_value from wp_postmeta where post_id=? and meta_key=?', i, k)
def set_meta(i, k, v): db('update wp_postmeta set meta_value=? where post_id=? and meta_key=?', v, i, k)
def status(i): return nilai('select post_status from wp_posts where ID=?', i)
def stok(sku): return float(meta(produk(sku), '_stock'))

def sandi():
    f = glob.glob(WPC + '/AKUN-LOKAL-*.php')[0]
    return {c[0]: c[1] for c in ([x.strip() for x in l.split('|')] for l in open(f)) if len(c) >= 5}
def masuk(nama, kata=None):
    o = klien(); t = minta(o, '/my-account/')[1]
    n = re.search(r'name="woocommerce-login-nonce" value="(\w+)"', t).group(1)
    _, isi, _ = kirim(o, '/my-account/', {'username': nama, 'password': kata or sandi()[nama], 'woocommerce-login-nonce': n, 'login': 'Masuk'})
    return o, isi
def isian(f):
    d = dict(re.findall(r'type="hidden"[^>]*?name="([^"]+)" value="([^"]*)"', f))
    d.update(re.findall(r'name="(ak_nonce)" value="(\w+)"', f))
    return {k: html.unescape(v) for k, v in d.items()}
def aksi(o, oid, nama, tambah={}):
    p = minta(o, '/pengelola/')[1]
    for f in re.findall(r'<form method="post".*?</form>', p, re.S):
        d = isian(f)
        if d.get('pesanan') == str(oid) and d.get('aksi') == nama:
            d.update(tambah); return kirim(o, '/wp-admin/admin-post.php', d)[1]
    return None

def pesan(o, sku, qty, email, prov='JK'):
    """Checkout halaman biasa. Mengembalikan (id pesanan atau None, pesan galat)."""
    minta(o, f'/cart/?add-to-cart={produk(sku)}&quantity={qty}')
    t = minta(o, '/checkout/')[1]
    n = re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"', t)
    if not n: return None, 'checkout tidak terbuka'
    kurir = re.search(r'value="(ak_ekspedisi:\d+:jne)"', t)
    d = {'billing_first_name': 'Tes', 'billing_country': 'ID', 'billing_address_1': 'Jl. Uji 1', 'billing_city': 'Kota', 'billing_state': prov,
         'billing_email': email, 'billing_phone': '0812' + str(abs(hash(email)) % 10**7), 'payment_method': 'bacs',
         'woocommerce-process-checkout-nonce': n.group(1), '_wp_http_referer': '/checkout/'}
    if kurir: d['shipping_method[0]'] = kurir.group(1)
    else: d['shipping_method[0]'] = 'ak_ekspedisi:' + str(nilai("select instance_id from wp_woocommerce_shipping_zone_methods where method_id='ak_ekspedisi'")) + ':jne'
    r = kirim(o, '/?wc-ajax=checkout', d)[1]
    j = json.loads(r[r.index('{'):])
    if j.get('result') == 'success':
        return int(re.search(r'pesanan=(\d+)', j['redirect']).group(1)), ''
    return None, re.sub(r'\s+', ' ', re.sub('<[^>]+>', ' ', j.get('messages', ''))).strip()

def png(w, h):
    raw = b''.join(b'\0' + b'\x55' * (w * 3) for _ in range(h))
    k = lambda t, d: struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d))
    return b'\x89PNG\r\n\x1a\n' + k(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + k(b'IDAT', zlib.compress(raw)) + k(b'IEND', b'')
def unggah(o, oid, kunci, nama, isi, tipe):
    url = f'/bayar/?pesanan={oid}&kunci={kunci}'
    f = re.search(r'<form[^>]*class="ak-bayar__form".*?</form>', minta(o, url)[1], re.S).group(0)
    b = 'xx-batas'; body = b''
    for k, v in isian(f).items(): body += f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    body += f'--{b}\r\nContent-Disposition: form-data; name="bukti"; filename="{nama}"\r\nContent-Type: {tipe}\r\n\r\n'.encode() + isi + f'\r\n--{b}--\r\n'.encode()
    return minta(o, '/wp-admin/admin-post.php', body, {'Content-Type': 'multipart/form-data; boundary=' + b})[2]

nyalakan()
print('== Akses dan berkas')
tamu = klien()
for p in ['/wp-content/database/.ht.sqlite', '/wp-content/%64atabase/.ht.sqlite', '//wp-content//debug.log', '/wp-content/' + os.path.basename(glob.glob(WPC + '/AKUN-LOKAL-*')[0]), '/wp-content/EMAIL-LOKAL.php', '/wp-content/bukti-transfer/x.php']:
    cek('ditolak: ' + p[:40], minta(tamu, p)[0] == 403, minta(tamu, p)[0])
cek('ditolak: database di folder acak', minta(tamu, berkas_db().replace(WPC, '/wp-content'))[0] == 403)
cek('Host asing ditolak', minta(tamu, '/', header={'Host': 'jahat.example'})[0] == 403)
dengar = subprocess.run(['lsof', '-nP', f'-iTCP:{PORT}', '-sTCP:LISTEN'], capture_output=True, text=True).stdout
cek('hanya mendengarkan di 127.0.0.1', f'127.0.0.1:{PORT}' in dengar and f'*:{PORT}' not in dengar, dengar)
cek('admin/password tidak bisa masuk', 'customer-logout' not in masuk('admin', 'password')[1])
for i in range(6): _, t = masuk('korban@example.test', f'salah{i}')
cek('login dikunci setelah 5x salah', 'Terlalu banyak percobaan' in t)
cek('daftar pengguna tidak publik', minta(tamu, '/wp-json/wp/v2/users')[0] in (401, 404))
cek('checkout lewat API ditutup', minta(tamu, '/wp-json/wc/store/v1/checkout', b'{}', {'Content-Type': 'application/json'})[0] == 404)
for p in ['/', '/shop/', '/faq/', '/kontak/', '/daftar/', '/syarat-ketentuan/', '/kebijakan-privasi/', '/kebijakan-pengembalian/']:
    s, t, _ = minta(tamu, p); cek('halaman ' + p, s == 200 and not re.search(r'Fatal error|<b>Warning</b>|\[ak_\w+\]', t), s)

print('== Email')
open(WPC + '/uji-smtp.php', 'w').write('''<?php require __DIR__ . '/../wp-load.php'; require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php'; require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php'; require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
$m = new PHPMailer\\PHPMailer\\PHPMailer(true); $atur = ak_email_setel(); add_filter('uji', '__return_true');
do_action_ref_array('phpmailer_init', [&$m]); if (!$m->SMTPOptions) $m->SMTPOptions = ['ssl' => ['cafile' => ABSPATH . WPINC . '/certificates/ca-bundle.crt']];
$m->isSMTP(); $m->Host = 'smtp.gmail.com'; $m->Port = 587; $m->SMTPSecure = 'tls'; $m->SMTPAuth = false; $m->Timeout = 30;
try { echo $m->smtpConnect() ? 'TLS OK' : 'gagal'; } catch (Exception $e) { echo $e->getMessage(); }''')
r = minta(tamu, '/wp-content/uji-smtp.php')[1]; os.remove(WPC + '/uji-smtp.php')
cek('sambungan terenkripsi ke server email', 'TLS OK' in r, r[:200])

print('== Stok dan batas pesanan')
set_meta(produk('PRH-001'), '_stock', '500'); set_meta(produk('PRH-001'), '_stock_status', 'instock')
a = klien(); s0 = stok('PRH-001'); o1, g = pesan(a, 'PRH-001', 2, 'a@example.test')
cek('pesanan tamu bisa dibuat', o1, g)
cek('punya batas 12 jam', o1 and meta(o1, '_ak_batas'))
cek('stok berkurang', stok('PRH-001') == s0 - 2, stok('PRH-001'))
o2, _ = pesan(a, 'PRH-001', 1, 'a@example.test'); o3, _ = pesan(a, 'PRH-001', 1, 'a@example.test')
o4, g = pesan(a, 'PRH-001', 1, 'a@example.test')
cek('pesanan ke-4 belum dibayar ditolak', not o4 and 'belum dibayar' in g, g)

print('== Pembayaran, pengiriman, refund')
kunci = meta(o1, '_order_key')
cek('berkas palsu ditolak', 'galat=jenis' in unggah(a, o1, kunci, 'x.png', b'bukan gambar', 'image/png'))
cek('gambar asli diterima', 'terkirim=1' in unggah(a, o1, kunci, 'bukti.png', png(300, 400), 'image/png'))
adm, _ = masuk('pengelola')
for n, tambah, harap in [('terima', {}, 'wc-processing'), ('kemas', {}, 'wc-processing'), ('kirim', {'resi': 'JNE123456789'}, 'wc-processing')]:
    cek('aksi ' + n, aksi(adm, o1, n, tambah) is not None and status(o1) == harap, status(o1))
s1 = stok('PRH-001'); aksi(adm, o1, 'refund'); cek('refund tanpa centang ditolak', status(o1) == 'wc-processing')
aksi(adm, o1, 'refund', {'yakin': '1'}); cek('refund penuh', status(o1) == 'wc-refunded', status(o1))
cek('stok kembali setelah refund', stok('PRH-001') == s1 + 2, (s1, stok('PRH-001')))
s2 = stok('PRH-001'); set_meta(o2, '_ak_batas', str(int(time.time()) - 60)); db("delete from wp_options where option_name like '%transient%ak_cek_batas%'")
minta(tamu, '/shop/'); time.sleep(2); cek('batal otomatis lewat 12 jam', status(o2) == 'wc-cancelled', status(o2)); cek('stok kembali setelah batal', stok('PRH-001') == s2 + 1)

print('== Ongkir')
b = klien(); o5, g = pesan(b, 'ALK-002', 2, 'papua@example.test', 'PA')   # > Rp300.000
kg_tarif = 105000 * 2
ongkir = float(meta(o5, '_order_shipping') or -1) if o5 else -1
cek('potongan ongkir dibatasi (Papua tetap bayar)', ongkir == kg_tarif - 30000, ongkir)

print('== Pengaturan tidak ditimpa')
sa, _ = masuk('sysadmin')
f = re.search(r'<section id="pengaturan".*?</form>', minta(sa, '/pengelola/')[1], re.S).group(0)
d = isian(f); d.update({'action': 'ak_setelan', 'wa': '081299990000', 'subsidi': '25000', 'bank': 'Bank Uji', 'rekening': '1234567890', 'atas_nama': 'Pemilik Uji',
          'grosir': '12:5,50:10', 'kado': '1', 'kado_biaya': '5000', 'hari_selesai': '7', 'hari_retur': '2'})
kirim(sa, '/wp-admin/admin-post.php', d)
db("update wp_posts set post_content=post_content || '<!-- ubahan-pemilik -->' where post_name='faq' and post_type='page'")
nyalakan()
cek('rekening bertahan setelah restart', '1234567890' in (opsi('woocommerce_bacs_accounts') or ''))
cek('nomor WA bertahan', opsi('ak_wa') == '6281299990000', opsi('ak_wa'))
cek('isi halaman bertahan', 'ubahan-pemilik' in nilai("select post_content from wp_posts where post_name='faq' and post_type='page'"))
cek('pesanan bertahan', status(o1) == 'wc-refunded')

print('== Operasional')
def berkala():   # dua kali: proses lain bisa lebih dulu mengambil giliran tugas berkala
    for _ in range(2):
        db("delete from wp_options where option_name like '%transient%ak_cek_batas%'"); minta(klien(), '/shop/'); time.sleep(3)
def opsi_set(n, v):
    if opsi(n) is None: db("insert into wp_options(option_name,option_value,autoload) values(?,?,'yes')", n, v)
    else: db('update wp_options set option_value=? where option_name=?', v, n)
def kotak(): return open(WPC + '/EMAIL-LOKAL-kotak.php', errors='replace').read() if os.path.exists(WPC + '/EMAIL-LOKAL-kotak.php') else ''
db("delete from wp_options where option_name like '%transient%ak_b_%'")   # kosongkan pembatas
adm, _ = masuk('pengelola'); sa, _ = masuk('sysadmin')
panel = minta(adm, '/pengelola/')[1]
for nama, tanda in [('saringan pesanan', 'ak-saring__status'), ('riwayat stok', 'id="riwayat-stok"'), ('menu konten', 'data-ke="konten"'), ('statistik', 'Dilihat dibanding terjual')]:
    cek('dashboard memuat ' + nama, tanda in panel)
cek('tanpa galat PHP di dashboard', not re.search(r'Fatal error|<b>Warning</b>', panel))
cek('staf tersembunyi untuk pengelola', 'id="staf"' not in panel)
log_stok = db('select sebab from wp_ak_stok_log')
cek('riwayat stok terisi dari pesanan', any('Pesanan #' in r[0] for r in log_stok), log_stok[:3])
f = re.search(r'<section id="staf".*?</section>', minta(sa, '/pengelola/')[1], re.S).group(0)
d = isian(re.findall(r'<form method="post".*?</form>', f, re.S)[-1]); d.update({'action': 'ak_staf', 'nama': 'Staf Baru', 'email': 'staf.baru@example.test'})
kirim(sa, '/wp-admin/admin-post.php', d)
cek('staf baru ditambahkan', nilai("select ID from wp_users where user_email='staf.baru@example.test'") and 'Akun pengelola toko Anda' in kotak())

print('== Layanan pembeli')
for sku in ('PRH-001', 'ALK-002'): set_meta(produk(sku), '_stock', '300'); set_meta(produk(sku), '_stock_status', 'instock')
c = klien(); o6, g = pesan(c, 'PRH-001', 1, 'c@example.test'); set_meta(o6, '_ak_batas', str(int(time.time()) + 3600)); berkala()
cek('pengingat bayar dikirim', meta(o6, '_ak_diingatkan') and f'Pesanan #{o6} menunggu' in kotak())
url6 = f"/bayar/?pesanan={o6}&kunci={meta(o6, '_order_key')}"
t = minta(c, url6)[1]; f = [x for x in re.findall(r'<form method="post".*?</form>', t, re.S) if 'ak_batal_saya' in x]
cek('ada tombol batal untuk pembeli', f)
kirim(c, '/wp-admin/admin-post.php', {**isian(f[0]), 'action': 'ak_batal_saya'}); cek('pembeli membatalkan sendiri', status(o6) == 'wc-cancelled', status(o6))

d_ = klien(); minta(d_, f"/cart/?add-to-cart={produk('PRH-001')}&quantity=12")
harga = float(meta(produk('PRH-001'), '_price')); t = minta(d_, '/cart/')[1]
cek('harga grosir 12 barang', format(round(harga * .95) * 12, ',').replace(',', '.') in t and 'Harga grosir' in t)
minta(d_, '/checkout/'); db("delete from wp_options where option_name like '%transient%ak_b_%'")
e = klien(); minta(e, f"/cart/?add-to-cart={produk('PRH-001')}&quantity=1"); t = minta(e, '/checkout/')[1]
cek('pilihan bungkus kado tampil', 'name="ak_kado"' in t, re.sub(r'\s+', ' ', re.sub('<[^>]+>', ' ', t[t.find('<main'):]))[:300])
n = re.search(r'name="woocommerce-process-checkout-nonce" value="(\w+)"', t).group(1)
r = kirim(e, '/?wc-ajax=checkout', {'billing_first_name': 'Kado', 'billing_country': 'ID', 'billing_address_1': 'Jl. Kado', 'billing_city': 'Kota', 'billing_state': 'JK', 'billing_email': 'kado@example.test', 'billing_phone': '08129999111',
    'payment_method': 'bacs', 'woocommerce-process-checkout-nonce': n, 'shipping_method[0]': re.search(r'value="(ak_ekspedisi:\d+:jne)"', t).group(1) if 'ak_ekspedisi' in t else 'ak_ekspedisi:%s:jne' % nilai("select instance_id from wp_woocommerce_shipping_zone_methods where method_id='ak_ekspedisi'"),
    'ak_kado': '1', 'ak_kartu': 'Selamat ulang tahun'})[1]
o7 = int(re.search(r'pesanan=(\d+)', json.loads(r[r.index('{'):])['redirect']).group(1))
cek('biaya kado dan kartu tersimpan', 'Selamat ulang tahun' in (meta(o7, '_ak_kado') or '') and nilai("select count(*) from wp_woocommerce_order_items where order_id=? and order_item_type='fee'", o7) == 1)

# pengiriman, selesai otomatis, retur
kunci7 = meta(o7, '_order_key'); aksi(adm, o7, 'terima'); aksi(adm, o7, 'kemas'); aksi(adm, o7, 'kirim', {'resi': 'RESI1234567'})
opsi_set('ak_hari_selesai', '1')
k = meta(o7, '_ak_kirim'); set_meta(o7, '_ak_kirim', re.sub(r's:7:"dikirim";i:\d+', 's:7:"dikirim";i:%d' % (time.time() - 3 * 86400), k)); berkala()
cek('selesai otomatis setelah lewat batas hari', status(o7) == 'wc-completed', (status(o7), opsi('ak_hari_selesai'), meta(o7, '_ak_kirim'), meta(o7, '_ak_retur'), [l for l in open(WPC + '/debug.log', errors='replace').read().splitlines() if 'Fatal' in l][-2:] if os.path.exists(WPC + '/debug.log') else 'tanpa log'))
url7 = f'/bayar/?pesanan={o7}&kunci={kunci7}'; t = minta(e, url7)[1]
f = [x for x in re.findall(r'<form method="post".*?</form>', t, re.S) if 'ak_retur' in x]
cek('form retur tersedia', f)
b_ = 'xx-batas'; body = b''
for kk, v in {**isian(f[0]), 'action': 'ak_retur', 'alasan': 'Barang datang dalam keadaan rusak'}.items(): body += f'--{b_}\r\nContent-Disposition: form-data; name="{kk}"\r\n\r\n{v}\r\n'.encode()
body += f'--{b_}\r\nContent-Disposition: form-data; name="foto"; filename="r.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + png(200, 200) + f'\r\n--{b_}--\r\n'.encode()
minta(e, '/wp-admin/admin-post.php', body, {'Content-Type': 'multipart/form-data; boundary=' + b_})
cek('retur tercatat', 'diajukan' in (meta(o7, '_ak_retur') or ''))
p_ = minta(adm, '/pengelola/')[1]; f = [x for x in re.findall(r'<form method="post".*?</form>', p_, re.S) if 'ak_retur_putus' in x]
cek('retur muncul di dashboard', f)
kirim(adm, '/wp-admin/admin-post.php', {**isian(f[0]), 'putus': 'setuju', 'catatan': 'ok'}); cek('retur disetujui', 'disetujui' in meta(o7, '_ak_retur'))
minta(e, '/wp-admin/admin-post.php', b'action=ak_retur_putus&putus=tolak&pesanan=%d' % o7)
cek('pembeli tidak bisa memutus retur', 'disetujui' in meta(o7, '_ak_retur'))

# kabar stok
h = produk('ALK-002'); set_meta(h, '_stock', '0'); set_meta(h, '_stock_status', 'outofstock'); db('delete from wp_wc_product_meta_lookup where product_id=?', h)
link = minta(klien(), f'/?p={h}&post_type=product'); t = link[1]
cek('form kabari saat stok habis', 'name="action" value="ak_kabari"' in t)
kirim(klien(), '/wp-admin/admin-post.php', {'action': 'ak_kabari', 'produk': h, 'email': 'tunggu@example.test'})
cek('permintaan kabar tersimpan', 'tunggu@example.test' in (meta(h, '_ak_kabari') or ''))
ed = minta(adm, f'/pengelola/?ubah={h}')[1]; f = [x for x in re.findall(r'<form method="post".*?</form>', ed, re.S) if 'ak_produk_ubah' in x][0]
kat = re.search(r'<select id="ub_kat".*?<option value="(\d+)" selected', f, re.S).group(1)
d = isian(f); d.update({'action': 'ak_produk_ubah', 'id': h, 'nama': 'Alkitab Uji', 'sku': 'ALK-002', 'harga': '225000', 'diskon': '', 'stok': '9', 'status': 'publish', 'kategori': kat, 'deskripsi': 'x', 'berat': '500', 'panjang': '10', 'lebar': '10', 'tinggi': '5'})
kirim(adm, '/wp-admin/admin-post.php', d)
cek('email kabar stok dikirim', 'tersedia lagi' in kotak())

print('== Konten dan statistik')
p_ = minta(adm, '/pengelola/')[1]
fs = [x for x in re.findall(r'<form method="post".*?</form>', p_, re.S) if 'value="ak_konten"' in x]
d = isian(fs[0]); 
for i, m in enumerate(re.findall(r'name="banner\[(\d)\]\[(\w+)\]" maxlength="200" value="([^"]*)"', fs[0])): d[f'banner[{m[0]}][{m[1]}]'] = html.unescape(m[2])
d['banner[0][judul]'] = 'Judul Uji Banner'; kirim(adm, '/wp-admin/admin-post.php', d)
t = minta(klien(), '/')[1]; cek('banner beranda berubah', 'Judul Uji Banner' in t)
cek('diskon dihitung dari harga', '{diskon}' not in t and re.search(r'potongan harga hingga \d+%', t))
d = isian(fs[1]); d.update({'tanggal': time.strftime('%Y-%m-%d'), 'judul': 'Renungan Uji', 'isi': 'Isi renungan uji.'}); kirim(adm, '/wp-admin/admin-post.php', d)
cek('renungan milik toko tampil', 'Isi renungan uji.' in minta(klien(), '/renungan-harian/')[1] or 'Isi renungan uji.' in minta(klien(), '/')[1])
minta(klien(), f"/?p={produk('PRH-001')}&post_type=product")
cek('kunjungan produk tercatat', nilai('select sum(lihat) from wp_ak_statistik') >= 1)

log = WPC + '/debug.log'
n = open(log, errors='replace').read().count('WordPress database error') if os.path.exists(log) else 0
cek('tidak ada galat database', n == 0, f'{n} galat')
print(f'\n{len(gagal)} gagal' if gagal else '\nSemua lolos')
sys.exit(1 if gagal else 0)
