#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
composer install --no-interaction
[ -f .env ] || cp .env.example .env
if ! grep -q '^APP_KEY=.' .env; then php artisan key:generate; fi
php artisan migrate
php artisan security:encrypt-files
php artisan db:seed --class=EskySeeder
mkdir -p storage/app/private/templates
cp -n templates/phieu.docx storage/app/private/templates/phieu.docx
