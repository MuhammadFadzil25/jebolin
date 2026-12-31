#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

echo "==> [1/6] Mengecek instalasi Docker di Ubuntu 24.04..."
if ! command -v docker >/dev/null 2>&1; then
    echo "    Docker belum terpasang. Memasang Docker CE & Compose plugin..."
    apt-get update -y
    apt-get install -y ca-certificates curl gnupg
    install -m 0755 -d /etc/apt/keyrings
    curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
    chmod a+r /etc/apt/keyrings/docker.asc
    . /etc/os-release
    echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" > /etc/apt/sources.list.d/docker.list
    apt-get update -y
    apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
    systemctl enable --now docker
fi

echo "==> [2/6] Mengonfigurasi firewall UFW (port 22, 80, 443)..."
if command -v ufw >/dev/null 2>&1; then
    ufw allow 22/tcp >/dev/null 2>&1 || true
    ufw allow 80/tcp >/dev/null 2>&1 || true
    ufw allow 443/tcp >/dev/null 2>&1 || true
    ufw allow 443/udp >/dev/null 2>&1 || true
fi

echo "==> [3/6] Menyiapkan file .env production & secret acak..."
if [ ! -f .env ]; then
    cp .env.production.example .env
    APP_KEY_VAL="base64:$(openssl rand -base64 32)"
    DB_PASS_VAL="$(openssl rand -hex 20)"
    DB_ROOT_VAL="$(openssl rand -hex 24)"
    REDIS_PASS_VAL="$(openssl rand -hex 20)"
    PUBLIC_IP="$(curl -4fsS --max-time 5 https://api.ipify.org 2>/dev/null || echo 'IP-VPS-ANDA')"

    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY_VAL}|" .env
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS_VAL}|" .env
    sed -i "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=${DB_ROOT_VAL}|" .env
    sed -i "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=${REDIS_PASS_VAL}|" .env
    sed -i "s|^APP_URL=.*|APP_URL=http://${PUBLIC_IP}|" .env
    echo "    .env baru dibuat dengan password acak aman (APP_URL=http://${PUBLIC_IP})."
else
    echo "    .env sudah ada, tidak ditimpa."
fi

echo "==> [4/6] Menyiapkan direktori storage Laravel..."
mkdir -p storage/app/public storage/app/private \
    storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache
chown -R 33:33 storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

echo "==> [5/6] Membangun & menjalankan seluruh container production..."
docker compose -f docker-compose.prod.yml up -d --build

echo "    Menunggu MySQL 8.4 siap menerima koneksi..."
for i in $(seq 1 30); do
    if docker compose -f docker-compose.prod.yml exec -T mysql sh -c 'mysqladmin ping -h localhost -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" --silent' >/dev/null 2>&1; then
        echo "    MySQL sudah sehat!"
        break
    fi
    sleep 3
done

echo "==> [6/6] Menjalankan migrasi, seeder, impor 30.695 formasi SSCASN 2026 & pemanasan cache..."
if [ -f database/data/sscasn_2026/sscasn_2026.tar.gz ] && [ ! -f database/data/sscasn_2026/seleksi_casn_nasional_2026.json ]; then
    echo "    Mengekstrak dataset SSCASN 2026 dari sscasn_2026.tar.gz..."
    tar -xzf database/data/sscasn_2026/sscasn_2026.tar.gz -C database/data/sscasn_2026
fi
docker compose -f docker-compose.prod.yml exec -T app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec -T app php artisan db:seed --force
if [ -d database/data/sscasn_2026 ]; then
    docker cp database/data/sscasn_2026/. jebolin-app:/var/www/html/database/data/sscasn_2026/
    docker compose -f docker-compose.prod.yml exec -T app php artisan jebolin:import-sscasn-json --nonaktifkan-lama
fi
docker compose -f docker-compose.prod.yml exec -T app php artisan jebolin:siap-produksi --force
docker compose -f docker-compose.prod.yml exec -T app php artisan storage:link || true
docker compose -f docker-compose.prod.yml exec -T app php artisan config:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan route:cache
docker compose -f docker-compose.prod.yml exec -T app php artisan view:cache

echo ""
echo "=========================================================="
echo " DEPLOY PRODUCTION jebolin.com SELESAI!"
echo "=========================================================="
docker compose -f docker-compose.prod.yml ps
echo ""
echo "Langkah wajib berikutnya:"
echo "  1. Segera ganti password akun Admin IT & Admin Konten di dashboard."
echo "  2. Isi SMTP (Brevo/Resend), Tripay/Midtrans, & Google OAuth di file .env."
echo "  3. Setelah DNS domain mengarah ke IP VPS, ubah di .env:"
echo "       SITE_ADDRESS=\"jebolin.com, www.jebolin.com\""
echo "       APP_URL=https://jebolin.com"
echo "       SESSION_SECURE_COOKIE=true"
echo "     lalu jalankan:"
echo "       docker compose -f docker-compose.prod.yml up -d caddy app queue scheduler"
echo "=========================================================="
