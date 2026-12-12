#!/usr/bin/env bash
#
# رفع «رُسوخ» إلى استضافة Byet/InfinityFree بلا SSH.
#
#   bash scripts/deploy/deploy.sh upload    # يرفع ZIP وفكّ الضغط (طويل: 10–30 دقيقة)
#   bash scripts/deploy/deploy.sh env       # يرفع .env و .htaccess إلى السيرفر
#   bash scripts/deploy/deploy.sh clean     # يحذف ZIP وملف فكّ الضغط من السيرفر
#   bash scripts/deploy/deploy.sh status    # حالة الموقع وإصدار PHP
#
# الأسرار تُقرأ من ملفات محلية غير متتبَّعة داخل var/deploy/ ولا تُطبع أبداً.
set -euo pipefail

PHP="${PHP:-/c/xampp/php/php.exe}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DEPLOY_DIR="$ROOT/var/deploy"
ZIP_DIR="$ROOT/var/releases"
PASS_FILE="$DEPLOY_DIR/password.txt"
CURLRC="$DEPLOY_DIR/curlrc"

FTP_HOST="${FTP_HOST:-ftpupload.net}"
FTP_PORT="${FTP_PORT:-21}"
FTP_USER="${FTP_USER:-b5_43618615}"
FTP_ROOT="${FTP_ROOT:-htdocs}"
SITE_URL="${SITE_URL:-https://rosookh.byethost5.com}"
CHUNK="${CHUNK:-400}"

die() { echo "✗ $*" >&2; exit 1; }
info() { echo "• $*"; }

mkdir -p "$DEPLOY_DIR"
[ -f "$PASS_FILE" ] || die "ضع كلمة مرور اللوحة في: $PASS_FILE ثم أعد المحاولة."

# إعدادات curl في ملف: كلمة المرور لا تظهر في سطر الأوامر ولا في ps
PASS="$("$PHP" -r '$p=trim(file_get_contents($argv[1])); if($p===""||str_starts_with($p,"PASTE")){fwrite(STDERR,"x");exit(1);} echo $p;' "$PASS_FILE")" \
  || die "ملف كلمة المرور فارغ أو ما زال يحتوي النص المؤقت."
{
  printf 'user = "%s:%s"\n' "$FTP_USER" "$PASS"
  printf 'ftp-port = "%s"\n' "$FTP_PORT"
  printf 'ssl-reqd\nftp-pasv\ndisable-epsv\n'
  printf 'connect-timeout = 30\nmax-time = 7200\n'
  printf 'silent\nshow-error\nfail\n'
} > "$CURLRC"
chmod 600 "$CURLRC" 2>/dev/null || true
unset PASS

ftp_put() { # $1=local file  $2=remote path relative to FTP_ROOT
  curl -K "$CURLRC" --ftp-create-dirs -T "$1" "ftp://$FTP_HOST/$FTP_ROOT/$2" || return 1
}

ftp_cmd() { # $1=FTP command (e.g. "DELE /htdocs/rosookh.zip")
  curl -K "$CURLRC" -Q "$1" "ftp://$FTP_HOST/" >/dev/null 2>&1 || true
}

latest_zip() { ls -t "$ZIP_DIR"/rosookh-free-*.zip 2>/dev/null | head -1; }

deploy_token() {
  [ -s "$DEPLOY_DIR/token.txt" ] || "$PHP" -r 'echo bin2hex(random_bytes(16));' > "$DEPLOY_DIR/token.txt"
  tr -d '\r\n' < "$DEPLOY_DIR/token.txt"
}

# قبل رفع .htaccess الجذري يكون المسار /public/_deploy.php، وبعده /_deploy.php
remote() { # $1=query string
  local q="$1" body
  for base in "$SITE_URL/public/_deploy.php" "$SITE_URL/_deploy.php"; do
    body="$(curl -sS --max-time 300 -w '\n%{http_code}' "$base?$q" 2>/dev/null || true)"
    local code="${body##*$'\n'}"
    local json="${body%$'\n'*}"
    if [ "$code" = "200" ]; then printf '%s' "$json"; return 0; fi
  done
  return 1
}

json_get() { "$PHP" -r '$j=json_decode(stream_get_contents(STDIN),true);$k=$argv[1];echo $j[$k]??"";' "$1"; }

cmd_upload() {
  local zip token offset=0 response done
  zip="$(latest_zip)"
  [ -n "$zip" ] || die "لا توجد حزمة في $ZIP_DIR — شغّل: php scripts/build-release.php"
  token="$(deploy_token)"

  info "الحزمة: $(basename "$zip") — $(du -h "$zip" | cut -f1)"
  info "1/3 رفع الأرشيف (قد يستغرق 10–30 دقيقة حسب سرعة الرفع) ..."
  ftp_put "$zip" "rosookh.zip"

  info "2/3 رفع ملف فكّ الضغط ..."
  "$PHP" -r '$t=trim(file_get_contents($argv[1]));$s=file_get_contents($argv[2]);file_put_contents($argv[3],str_replace("__DEPLOY_TOKEN__",$t,$s));' \
    "$DEPLOY_DIR/token.txt" "$ROOT/scripts/deploy/extract.php" "$DEPLOY_DIR/extract.php"
  ftp_put "$DEPLOY_DIR/extract.php" "public/_deploy.php"

  info "3/3 فكّ الضغط على السيرفر ..."
  while true; do
    response="$(remote "t=$token&o=$offset&n=$CHUNK")" \
      || die "تعذّر الوصول إلى /public/_deploy.php — تأكد أن النطاق يفتح وأن المجلد public يعمل."
    case "$response" in \{*) ;; *) die "رد غير متوقع: ${response:0:200}" ;; esac
    offset="$(printf '%s' "$response" | json_get next)"
    done="$(printf '%s' "$response" | json_get done)"
    [ -n "$offset" ] || die "رد بلا next: ${response:0:200}"
    info "  … $offset / $(printf '%s' "$response" | json_get total)"
    [ "$done" = "1" ] && break
    [ "$done" = "true" ] && break
  done
  info "تم فكّ الضغط بالكامل."

  cmd_env
  info "التالي: افتح $SITE_URL/install?token=<INSTALL_TOKEN من var/deploy/.env>"
}

cmd_env() {
  [ -f "$DEPLOY_DIR/.env" ] || die "لا يوجد $DEPLOY_DIR/.env — شغّل: php scripts/deploy/make-env.php"
  info "رفع .env ..."
  ftp_put "$DEPLOY_DIR/.env" ".env"
  info "رفع .htaccess الجذري ..."
  ftp_put "$ROOT/.htaccess" ".htaccess"
  for d in storage storage/app storage/app/public storage/framework storage/framework/cache \
           storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; do
    ftp_cmd "SITE CHMOD 755 /$FTP_ROOT/$d"
  done
  info "تم رفع الإعدادات."
}

cmd_clean() {
  info "حذف ملف فكّ الضغط ..."
  ftp_cmd "DELE /$FTP_ROOT/public/_deploy.php"
  ftp_cmd "DELE /$FTP_ROOT/_deploy.php"
  info "حذف الأرشيف ..."
  ftp_cmd "DELE /$FTP_ROOT/rosookh.zip"
  info "تم التنظيف."
}

cmd_status() {
  local body code
  body="$(curl -sS --max-time 60 -w '\n%{http_code}' "$SITE_URL/" 2>/dev/null || true)"
  code="${body##*$'\n'}"
  echo "الموقع: HTTP $code — $SITE_URL"
  printf '%s' "${body%$'\n'*}" | head -c 300
  echo
  local token; token="$(deploy_token)"
  curl -sS --max-time 60 "$SITE_URL/_deploy.php?t=$token&o=999999999&n=1" \
    || curl -sS --max-time 60 "$SITE_URL/public/_deploy.php?t=$token&o=999999999&n=1" \
    || echo "(ملف فكّ الضغط غير مرفوع بعد)"
  echo
}

case "${1:-}" in
  upload) cmd_upload ;;
  env) cmd_env ;;
  clean) cmd_clean ;;
  status) cmd_status ;;
  *) die "استخدام: bash scripts/deploy/deploy.sh {upload|env|clean|status}" ;;
esac
