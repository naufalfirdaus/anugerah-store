#!/bin/bash
# Uji otomatis pada SALINAN data (port 9411). Situs asli tidak diubah.
cd "$(dirname "$0")"
D="$(mktemp -d)"; export PORT=9411 WP_CONTENT="$D/wp-content"
cp -R site/wp-content "$WP_CONTENT"
rm -rf "$WP_CONTENT"/EMAIL-LOKAL* "$WP_CONTENT"/bukti-transfer "$WP_CONTENT"/debug.log   # tanpa sandi: tidak ada email terkirim
python3 -I tes/uji.py "$WP_CONTENT"; H=$?
pkill -f "wp-playground-cli server --port $PORT"
rm -rf "$D"; exit $H
