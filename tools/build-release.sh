#!/usr/bin/env bash
# يبني حزمة إنتاج جاهزة للرفع: dist/makamin-release.zip (+ sha256).
# المتطلبات: composer, node/npm, php 8.2+. لا يتضمن .env ولا حزم التطوير ولا الأسرار.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAGE="${STAGE:-/tmp/makamin-release-stage}"
export COMPOSER_ALLOW_SUPERUSER=1
rm -rf "$STAGE" && mkdir -p "$STAGE/app"
cd "$ROOT"
npm run build >/dev/null
for d in app bootstrap config database public routes artisan composer.json composer.lock; do cp -a "$d" "$STAGE/app/"; done
mkdir -p "$STAGE/app/resources" && cp -a resources/views "$STAGE/app/resources/views"
rm -rf "$STAGE/app/database/"*.sqlite "$STAGE/app/public/storage" "$STAGE/app/public/hot"
mkdir -p "$STAGE/app/storage/app/private" "$STAGE/app/storage/app/public" "$STAGE/app/storage/framework/"{cache/data,sessions,views,testing} "$STAGE/app/storage/logs" "$STAGE/app/bootstrap/cache"
cd "$STAGE/app"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist 2>&1 | tail -n 3
# تقليص: مستودعات git والاختبارات والوثائق
find vendor -type d \( -name .git -o -name .github \) -prune -exec rm -rf {} + 2>/dev/null || true
find vendor -type d \( -name tests -o -name Tests -o -name test -o -name docs -o -name examples \) -prune -exec rm -rf {} + 2>/dev/null || true
find vendor -type f \( -name '*.md' -o -name 'phpunit*.xml*' -o -name '.gitattributes' -o -name '.editorconfig' \) -delete 2>/dev/null || true
# خطوط mPDF: نبقي ما تحتاجه العربية واللاتينية فقط
T=vendor/mpdf/mpdf/ttfonts
if [ -d "$T" ]; then
  find "$T" -type f ! \( -iname 'XB*' -o -iname 'DejaVuSans.ttf' -o -iname 'DejaVuSans-Bold.ttf' -o -iname 'DejaVuSansCondensed*.ttf' -o -iname 'FreeSerif*.ttf' \) -delete
fi
rm -rf bootstrap/cache/*.php storage/framework/views/* 2>/dev/null || true
cd "$STAGE/app" && rm -f "$ROOT/dist/makamin-release.zip" && zip -q -r -9 "$ROOT/dist/makamin-release.zip" . -x '*.DS_Store'
sha256sum "$ROOT/dist/makamin-release.zip" | awk '{print $1}' > "$ROOT/dist/makamin-release.sha256"
ls -la "$ROOT/dist"; cat "$ROOT/dist/makamin-release.sha256"
