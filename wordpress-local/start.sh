#!/bin/bash
# Jalankan WordPress lokal. Database, plugin, dan unggahan tersimpan di ./site/wp-content
cd "$(dirname "$0")"
mkdir -p site/wp-content
# Biasanya tanpa login otomatis. Untuk masuk otomatis sebagai admin saat mengembangkan: LOGIN_OTOMATIS=1 ./start.sh
BP="blueprint-tamu.json"; [ -n "$LOGIN_OTOMATIS" ] && BP="blueprint.json"
PORT="${PORT:-9400}"; SITE="${WP_CONTENT:-$PWD/site/wp-content}"
# penjaga.cjs: hanya bisa diakses dari komputer ini, berkas sensitif ditolak
# Di jaringan lambat Node menyerah terlalu cepat ("fetch failed"): beri waktu lebih lama per alamat
export NODE_OPTIONS="${NODE_OPTIONS:-} --require=./penjaga.cjs --network-family-autoselection-attempt-timeout=5000"
# Saat menyala, Playground menghubungi wordpress.org; bila jaringan putus sesaat ("fetch failed"), coba lagi
for coba in 1 2 3 4; do
  mulai=$(date +%s)
  npx --no-install wp-playground-cli server \
    --port "$PORT" \
    --mount-before-install "$SITE:/wordpress/wp-content" \
    --blueprint "$BP"
  hasil=$?
  [ $(( $(date +%s) - mulai )) -gt 120 ] && exit $hasil   # sudah sempat berjalan: jangan diulang
  echo "Server berhenti saat menyala (percobaan $coba). Mencoba lagi..."; sleep 5
done
exit $hasil
