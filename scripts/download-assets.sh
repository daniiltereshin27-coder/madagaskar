#!/usr/bin/env bash
# Скачивает макеты и картинки по списку assets.tsv (путь<TAB>URL).
# Запуск из корня проекта: bash scripts/download-assets.sh
set -e
cd "$(dirname "$0")/.."
while IFS=$'\t' read -r path url; do
  [ -z "$path" ] && continue
  mkdir -p "$(dirname "$path")"
  if [ -s "$path" ]; then echo "есть: $path"; continue; fi
  echo "качаю: $path"
  curl -fsSL --retry 3 -o "$path" "$url"
done < assets.tsv
echo "Готово."
