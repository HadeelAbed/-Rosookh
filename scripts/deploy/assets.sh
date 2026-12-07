#!/usr/bin/env bash
#
# رفع ملفات Vite (manifest + كل ملفات build/assets) إلى السيرفر.
# كان خطأ سابقاً أن يُرفع manifest.json فقط بينما ملف CSS الجديد لم يُرفع،
# فتظهر الصفحة بلا تنسيق. هذا السكربت يرفع الاثنين معاً دائماً.
#
#   bash scripts/deploy/assets.sh          # كل الملفات ما عدا .wasm الكبيرة
#   bash scripts/deploy/assets.sh --all    # مع ملفات wasm أيضاً
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
CURLRC="$ROOT/var/deploy/curlrc"
FTP="ftp://ftpupload.net/htdocs/public"
WITH_WASM=0
[ "${1:-}" = "--all" ] && WITH_WASM=1

[ -f "$CURLRC" ] || { echo "✗ لا يوجد $CURLRC" >&2; exit 1; }

upload() {
    local rel="$1"
    local code
    code="$(curl -sS -K "$CURLRC" -T "$ROOT/public/$rel" "$FTP/$rel" -w '%{http_code}' -o /dev/null)"
    printf '%s %s\n' "$code" "public/$rel"
    [ "$code" = "226" ] || [ "$code" = "200" ] || return 1
}

upload "build/manifest.json"

for file in "$ROOT"/public/build/assets/*; do
    name="$(basename "$file")"

    if [ "$WITH_WASM" = "0" ] && [[ "$name" == *.wasm ]]; then
        continue
    fi

    upload "build/assets/$name"
done

echo "تم رفع ملفات الواجهة."
