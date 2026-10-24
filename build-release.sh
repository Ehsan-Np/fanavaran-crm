#!/bin/bash
# ═══════════════════════════════════════════════════════════════
#  ساخت پکیج انتشار — نسخه از config/version.php خوانده می‌شود
#  خروجی: release/fanavaran-crm-v{VERSION}.zip (+ کپی با نام ثابت)
# ═══════════════════════════════════════════════════════════════
set -e
SRC="$(cd "$(dirname "$0")" && pwd)"
OUT="${1:-$SRC/../release}"
VERSION=$(php -r "echo (require '$SRC/config/version.php')['number'];")
[ -z "$VERSION" ] && { echo "نسخه پیدا نشد!"; exit 1; }

echo "📦 ساخت پکیج نسخه $VERSION ..."
rm -rf /tmp/pkg-build && mkdir -p /tmp/pkg-build
tar -C "$SRC" -cf - \
  --exclude='.env' --exclude='database/database.sqlite' --exclude='database/database.sqlite.old-*' \
  --exclude='storage/installed.lock' --exclude='storage/logs' --exclude='storage/framework/cache' \
  --exclude='storage/framework/sessions' --exclude='storage/framework/views' --exclude='storage/framework/testing' \
  --exclude='storage/app/public' --exclude='storage/app/backups' --exclude='storage/app/updates' \
  --exclude='storage/app/*.xlsx' --exclude='storage/app/resumes' --exclude='storage/app/debt-agreements' \
  --exclude='storage/app/leave-attachments' --exclude='public/storage' --exclude='node_modules' \
  --exclude='tests' --exclude='build-release.sh' --exclude='build-route-urls.php' \
  --exclude='release-package' --exclude='docs' --exclude='.git' --exclude='*.bundle' --exclude='COMMIT-PENDING*' . | tar -C /tmp/pkg-build -xf -

cd /tmp/pkg-build
for d in storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/app/public/branding storage/app/public/signatures storage/app/backups \
         storage/app/resumes storage/app/updates storage/app/debt-agreements storage/app/leave-attachments; do
  mkdir -p "$d"; touch "$d/.gitkeep"
done
rm -f bootstrap/cache/*.php

# نسخه در version.txt — همیشه از config/version.php (منبع واحد)
echo "$VERSION" > version.txt

mkdir -p "$OUT"
# فایل با شماره نسخه + کپی با نام ثابت (برای لینک بروزرسانی پایدار)
rm -f "$OUT/fanavaran-crm-v$VERSION.zip" "$OUT/fanavaran-crm-final.zip"
zip -rq "$OUT/fanavaran-crm-v$VERSION.zip" .
cp "$OUT/fanavaran-crm-v$VERSION.zip" "$OUT/fanavaran-crm-final.zip"
cd / && rm -rf /tmp/pkg-build
echo "✅ ساخته شد:"
ls -lh "$OUT"/fanavaran-crm-v"$VERSION".zip "$OUT"/fanavaran-crm-final.zip | awk '{print "   " $9 " (" $5 ")"}'
