#!/bin/sh
# Jalankan RuangKelas di http://localhost:8150 (+ Mailpit di http://localhost:8025 untuk email lokal)
cd "$(dirname "$0")"
[ -f public/build/manifest.json ] || (NODE_ENV=development npm install --include=dev && npm run build)
if command -v mailpit >/dev/null 2>&1 && ! lsof -iTCP:1025 -sTCP:LISTEN >/dev/null 2>&1; then
    nohup mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025 > storage/logs/mailpit.log 2>&1 &
fi
# penjadwal (hapus foto otomatis tiap hari 02.00)
pgrep -f "artisan schedule:work" >/dev/null 2>&1 || nohup php artisan schedule:work > storage/logs/schedule.log 2>&1 &
exec php artisan serve --host=127.0.0.1 --port=8150
