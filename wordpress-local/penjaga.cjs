/* Dimuat sebelum server Playground (lihat start.sh).
 * 1) Server hanya mendengarkan di 127.0.0.1 (bawaannya semua jaringan).
 * 2) Berkas sensitif ditolak, karena Playground menyajikan seluruh wp-content apa adanya.
 * 3) Header Host selain lokal ditolak (mencegah DNS rebinding). */
const net = require('net');
const http = require('http');

const listen = net.Server.prototype.listen;
net.Server.prototype.listen = function (...a) {
  if (typeof a[0] === 'number' && typeof a[1] !== 'string') a.splice(1, 0, '127.0.0.1');
  else if (a[0] && typeof a[0] === 'object' && a[0].port !== undefined && !a[0].host) a[0] = { ...a[0], host: '127.0.0.1' };
  return listen.apply(this, a);
};

const RAHASIA = /(\.sqlite|\.log($|\?)|\.sql($|\?)|\/wp-content\/database|\/wp-content\/bukti-transfer|akun-lokal|email-lokal|\/\.ht|\/\.git|\/\.env)/i;
const emit = http.Server.prototype.emit;
http.Server.prototype.emit = function (nama, req, res) {
  if (nama === 'request') {
    let jalur = (req.url || '').split('?')[0];
    try { jalur = decodeURIComponent(jalur); } catch { jalur = '/.ht'; }
    jalur = jalur.replace(/\\/g, '/').replace(/\/{2,}/g, '/');
    const host = String(req.headers.host || '').replace(/:\d+$/, '');
    if (RAHASIA.test(jalur) || !['127.0.0.1', 'localhost'].includes(host)) {
      res.writeHead(403, { 'Content-Type': 'text/plain' }); res.end('Ditolak'); return true;
    }
  }
  return emit.apply(this, arguments);
};
