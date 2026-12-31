#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

echo "==> [1/5] Menarik commit terbaru dari origin/main..."
if [ -f "$HOME/.ssh/jebolin_deploy" ]; then
    export GIT_SSH_COMMAND="ssh -i $HOME/.ssh/jebolin_deploy -o StrictHostKeyChecking=accept-new"
fi
git fetch origin main
git reset --hard origin/main

echo "==> [2/5] Memastikan dataset SSCASN 2026 tersedia..."
if [ -f database/data/sscasn_2026/sscasn_2026.tar.gz ] && [ ! -f database/data/sscasn_2026/seleksi_casn_nasional_2026.json ]; then
    tar -xzf database/data/sscasn_2026/sscasn_2026.tar.gz -C database/data/sscasn_2026
fi

echo "==> [3/5] Membangun ulang image produksi (Vite + PHP 8.4)..."
docker compose -f docker-compose.prod.yml build app

echo "==> [4/5] Memperbarui container app, queue, scheduler, dan caddy..."
docker compose -f docker-compose.prod.yml up -d caddy app queue scheduler

echo "==> [5/5] Menjalankan migrasi & refresh cache Laravel..."
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan view:cache
docker image prune -f >/dev/null 2>&1 || true

echo "==> Auto-deploy jebolin.com selesai!"
docker compose -f docker-compose.prod.yml ps
