#!/bin/sh
# Rode antes de cada commit que mude o index.html: os celulares abertos se atualizam sozinhos.
cd "$(dirname "$0")"
V=$(date +%Y%m%d%H%M%S)
printf '{"v":"%s"}\n' "$V" > version.json
sed -i "s/const APP_VERSION = '[0-9]*'/const APP_VERSION = '$V'/; s/config.js?v=[0-9]*/config.js?v=$V/; s/sfx.js?v=[0-9]*/sfx.js?v=$V/" index.html
echo "versão $V"
