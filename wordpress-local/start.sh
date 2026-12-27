#!/bin/bash
# Jalankan WordPress lokal. Database, plugin, dan unggahan tersimpan di ./site/wp-content
cd "$(dirname "$0")"
mkdir -p site/wp-content
# Biasanya masuk otomatis sebagai admin. Untuk menguji sebagai pengunjung/pelanggan: TANPA_LOGIN=1 ./start.sh
BP="blueprint.json"; [ -n "$TANPA_LOGIN" ] && BP="blueprint-tamu.json"
exec npx --no-install wp-playground-cli server \
  --port 9400 \
  --mount-before-install "$PWD/site/wp-content:/wordpress/wp-content" \
  --blueprint "$BP"
