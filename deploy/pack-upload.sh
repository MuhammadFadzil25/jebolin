#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"

OUT_FILE="deploy/jebolin-upload.tar.gz"

echo "==> [1/3] Membangun aset frontend (Vite) untuk production..."
if [ ! -f public/build/manifest.json ]; then
    npm run build
else
    echo "    public/build/manifest.json sudah ada (lewati rebuild; hapus public/build bila ingin build ulang)."
fi

echo "==> [2/3] Mengemas project ke ${OUT_FILE}..."
rm -f "$OUT_FILE"
COPYFILE_DISABLE=1 tar -czf "$OUT_FILE" \
    --exclude='.git' \
    --exclude='.github' \
    --exclude='.env' \
    --exclude='.env.backup' \
    --exclude='.env.production' \
    --exclude='node_modules' \
    --exclude='vendor' \
    --exclude='.phpunit.result.cache' \
    --exclude='.phpunit.cache' \
    --exclude='.DS_Store' \
    --exclude='._*' \
    --exclude='public/hot' \
    --exclude='public/storage' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/data/*' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/views/*' \
    --exclude='deploy/*.tar.gz' \
    .

echo "==> [3/3] Selesai!"
ls -lh "$OUT_FILE"
