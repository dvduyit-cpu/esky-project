#!/usr/bin/env bash
set -euo pipefail
src="$(cd "$(dirname "$0")" && pwd)"
target="$(dirname "$src")/esky-web"
[ ! -e "$target" ] || { echo 'esky-web already exists'; exit 1; }
composer create-project laravel/laravel "$target" '^12.0' --no-interaction
for dir in app routes resources database public; do cp -R "$src/$dir/." "$target/$dir/"; done
mkdir -p "$target/storage/app/private/templates"
cp "$src/templates/phieu.docx" "$target/storage/app/private/templates/phieu.docx"
cd "$target"
composer require phpoffice/phpword --no-interaction
