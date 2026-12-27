#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.prod ]; then
    echo "File .env.prod belum ditemukan."
    echo "Jalankan dulu: cp .env.prod.example .env.prod && nano .env.prod"
    exit 1
fi

if grep -q "domainanda.com" .env.prod || grep -q "GANTI_DENGAN_PASSWORD_KUAT" .env.prod; then
    echo "Harap ubah nilai DOMAIN, APP_URL, APP_KEY, dan DB_PASSWORD di .env.prod terlebih dahulu."
    exit 1
fi

if ! grep -q "^APP_KEY=base64:" .env.prod; then
    echo "APP_KEY di .env.prod belum terisi dengan format base64:..."
    exit 1
fi

if [ -d .git ]; then
    echo "Menarik update terbaru dari GitHub (branch main)..."
    git pull origin main
fi

echo "Membangun dan menjalankan container produksi..."
docker compose --env-file .env.prod -f docker-compose.prod.yml up -d --build

echo ""
echo "Status container:"
docker compose --env-file .env.prod -f docker-compose.prod.yml ps

echo ""
echo "Selesai! Pantau log startup aplikasi dengan:"
echo "  docker compose --env-file .env.prod -f docker-compose.prod.yml logs -f app"
