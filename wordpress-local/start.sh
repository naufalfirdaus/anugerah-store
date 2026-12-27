#!/bin/bash
# Jalankan WordPress lokal. Database, plugin, dan unggahan tersimpan di ./site/wp-content
cd "$(dirname "$0")"
mkdir -p site/wp-content
exec npx --no-install wp-playground-cli server \
  --port 9400 \
  --mount-before-install "$PWD/site/wp-content:/wordpress/wp-content" \
  --blueprint blueprint.json \
  --login
