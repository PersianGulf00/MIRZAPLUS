#!/usr/bin/env bash
set -Eeuo pipefail
IFS=$'\n\t'

APP_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
INSTALL_DIR="${1:-/var/www/mirza-plus-builder}"

fail() { printf '\033[31mخطا:\033[0m %s\n' "$*" >&2; exit 1; }
info() { printf '\033[36m%s\033[0m\n' "$*"; }
ask() { local prompt="$1" default="${2:-}" value; if [[ -n "$default" ]]; then read -r -p "$prompt [$default]: " value; printf '%s' "${value:-$default}"; else read -r -p "$prompt: " value; printf '%s' "$value"; fi; }
ask_secret() { local prompt="$1" first second; read -r -s -p "$prompt: " first; printf '\n' >&2; read -r -s -p 'تکرار رمز: ' second; printf '\n' >&2; [[ "$first" == "$second" ]] || fail 'دو مقدار رمز یکسان نیستند.'; printf '%s' "$first"; }

[[ "$INSTALL_DIR" != "/" && "$INSTALL_DIR" != "/var" && "$INSTALL_DIR" != "/var/www" ]] || fail 'مسیر نصب ناامن است.'
[[ "$INSTALL_DIR" != *$'\n'* && "$INSTALL_DIR" != *' '* ]] || fail 'مسیر نصب نباید فاصله یا خط جدید داشته باشد.'
if [[ -f "$INSTALL_DIR/config.php" ]]; then
  fail 'در این مسیر نصب قبلی پیدا شد. برای جلوگیری از ازدست‌رفتن کلید رمزنگاری، نصب‌کننده تنظیمات قبلی را بازنویسی نمی‌کند؛ برای ارتقا راهنمای README را دنبال کنید.'
fi
PHP_BIN="${MIRZA_PHP_BIN:-php}"
if [[ "$PHP_BIN" != */* ]]; then PHP_BIN="$(command -v "$PHP_BIN" 2>/dev/null || true)"; fi
[[ -n "$PHP_BIN" && -x "$PHP_BIN" ]] || fail 'PHP نصب نیست. PHP 8.2 یا جدیدتر لازم است.'
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || fail 'نسخهٔ PHP باید 8.2 یا جدیدتر باشد.'
"$PHP_BIN" -r '$required=["pdo_mysql","curl","openssl","mbstring","iconv"]; $missing=array_filter($required, fn($e)=>!extension_loaded($e)); if ($missing) {fwrite(STDERR, "Missing PHP extensions: ".implode(", ",$missing)."\n"); exit(1);}' || fail 'افزونه‌های PHP لازم را نصب کنید.'
command -v openssl >/dev/null 2>&1 || fail 'openssl برای ساخت کلید رمزنگاری لازم است.'

printf '\n%s\n' '— نصب ربات‌ساز MIRZA PLUS —'
printf '%s\n' 'این اسکریپت برنامه و ساختار پایگاه‌داده را نصب می‌کند؛ سرور وب و دیتابیس باید از قبل آماده باشند.'

APP_URL="${MIRZA_APP_URL:-$(ask 'آدرس HTTPS این پنل (مثال https://bots.example.com)' '')}"
[[ "$APP_URL" =~ ^https://[A-Za-z0-9.-]+(:[0-9]+)?(/[A-Za-z0-9._~/-]*)?$ ]] || fail 'آدرس باید HTTPS معتبر و بدون query string باشد.'
APP_URL="${APP_URL%/}"

DB_HOST="${MIRZA_DB_HOST:-$(ask 'میزبان دیتابیس' '127.0.0.1')}"
DB_PORT="${MIRZA_DB_PORT:-$(ask 'پورت دیتابیس' '3306')}"
DB_NAME="${MIRZA_DB_NAME:-$(ask 'نام دیتابیس از پیش ساخته‌شده' 'mirza_plus_builder')}"
DB_USER="${MIRZA_DB_USER:-$(ask 'کاربر دیتابیس' 'mirza_builder')}"
[[ "$DB_HOST" =~ ^[A-Za-z0-9._:-]{1,120}$ ]] || fail 'میزبان دیتابیس نامعتبر است.'
[[ "$DB_PORT" =~ ^[0-9]{1,5}$ ]] && ((DB_PORT > 0 && DB_PORT < 65536)) || fail 'پورت دیتابیس نامعتبر است.'
[[ "$DB_NAME" =~ ^[A-Za-z0-9_]{1,64}$ ]] || fail 'نام دیتابیس فقط می‌تواند شامل حروف لاتین، عدد و زیرخط باشد.'
[[ "$DB_USER" =~ ^[A-Za-z0-9_]{1,64}$ ]] || fail 'نام کاربر دیتابیس نامعتبر است.'
DB_PASS="${MIRZA_DB_PASSWORD:-}"
if [[ -z "$DB_PASS" ]]; then read -r -s -p 'رمز کاربر دیتابیس: ' DB_PASS; printf '\n' >&2; fi
[[ -n "$DB_PASS" && ${#DB_PASS} -le 200 ]] || fail 'رمز دیتابیس خالی یا بیش از حد طولانی است.'

ADMIN_USER="${MIRZA_ADMIN_USER:-$(ask 'نام کاربری مدیر پنل' 'admin')}"
[[ "$ADMIN_USER" =~ ^[A-Za-z0-9_.-]{3,80}$ ]] || fail 'نام کاربری مدیر باید ۳ تا ۸۰ نویسه و از حروف/عدد/._- باشد.'
ADMIN_PASS="${MIRZA_ADMIN_PASSWORD:-}"
if [[ -z "$ADMIN_PASS" ]]; then ADMIN_PASS="$(ask_secret 'رمز مدیر (حداقل ۱۲ نویسه)')"; fi
[[ ${#ADMIN_PASS} -ge 12 && ${#ADMIN_PASS} -le 200 ]] || fail 'رمز مدیر باید حداقل ۱۲ نویسه باشد.'

mkdir -p "$INSTALL_DIR"
if [[ "$INSTALL_DIR" != "$APP_DIR" ]]; then
  tar -C "$APP_DIR" --exclude='./.git' --exclude='./config.php' --exclude='./var' --exclude='./var/*' -cf - . | tar -C "$INSTALL_DIR" -xf -
fi

if [[ -f "$INSTALL_DIR/config.php" ]]; then
  backup="$INSTALL_DIR/config.php.backup.$(date -u +%Y%m%d%H%M%S)"
  cp -p "$INSTALL_DIR/config.php" "$backup"
  printf 'نسخهٔ قبلی تنظیمات در %s نگهداری شد.\n' "$backup"
fi

CONFIG_PATH="$INSTALL_DIR/config.php" \
MIRZA_APP_URL="$APP_URL" \
MIRZA_DB_HOST="$DB_HOST" \
MIRZA_DB_PORT="$DB_PORT" \
MIRZA_DB_NAME="$DB_NAME" \
MIRZA_DB_USER="$DB_USER" \
MIRZA_DB_PASSWORD="$DB_PASS" \
MIRZA_ENCRYPTION_KEY="$(openssl rand -hex 32)" \
"$PHP_BIN" -r '
$path = getenv("CONFIG_PATH");
$dsn = "mysql:host=" . getenv("MIRZA_DB_HOST") . ";port=" . getenv("MIRZA_DB_PORT") . ";dbname=" . getenv("MIRZA_DB_NAME") . ";charset=utf8mb4";
$config = [
    "app" => ["name" => "MIRZA PLUS Bot Builder", "url" => rtrim(getenv("MIRZA_APP_URL"), "/"), "timezone" => "UTC"],
    "db" => ["dsn" => $dsn, "username" => getenv("MIRZA_DB_USER"), "password" => getenv("MIRZA_DB_PASSWORD")],
    "encryption_key" => getenv("MIRZA_ENCRYPTION_KEY"),
    "session_name" => "MIRZAPLUS_BUILDER",
];
$content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($path, $content, LOCK_EX) === false) { fwrite(STDERR, "Cannot write config.php\n"); exit(1); }
' || fail 'ساخت فایل تنظیمات ناموفق بود.'
chmod 640 "$INSTALL_DIR/config.php"

MIRZA_ADMIN_USER="$ADMIN_USER" MIRZA_ADMIN_PASSWORD="$ADMIN_PASS" "$PHP_BIN" "$INSTALL_DIR/scripts/initialize.php" || fail 'آماده‌سازی دیتابیس ناموفق بود؛ دسترسی دیتابیس و پیام خطا را بررسی کنید.'

if [[ "$EUID" -eq 0 ]] && id www-data >/dev/null 2>&1; then
  chown -R root:www-data "$INSTALL_DIR"
  find "$INSTALL_DIR" -type d -exec chmod 750 {} \;
  find "$INSTALL_DIR" -type f -exec chmod 640 {} \;
  chmod 750 "$INSTALL_DIR/install.sh" "$INSTALL_DIR/scripts/initialize.php" "$INSTALL_DIR/scripts/expire.php"
  chmod 640 "$INSTALL_DIR/config.php"
fi

if [[ "$EUID" -eq 0 && "${MIRZA_AUTOMATED_INSTALL:-0}" != '1' ]] && command -v crontab >/dev/null 2>&1 && id www-data >/dev/null 2>&1; then
  php_bin="$PHP_BIN"
  cron_marker="# mirza-plus-builder-expiry"
  current_cron="$(crontab -u www-data -l 2>/dev/null || true)"
  if ! grep -Fq "$cron_marker" <<<"$current_cron"; then
    { printf '%s\n' "$current_cron"; printf '*/10 * * * * %s %s/scripts/expire.php >/dev/null 2>&1 %s\n' "$php_bin" "$INSTALL_DIR" "$cron_marker"; } | crontab -u www-data -
  fi
fi

unset DB_PASS ADMIN_PASS
if [[ "${MIRZA_AUTOMATED_INSTALL:-0}" == '1' ]]; then
  info 'هسته و دیتابیس آماده شد؛ نصب‌کنندهٔ مرحله‌ای، وب‌سرور و HTTPS را ادامه می‌دهد.'
else
  info 'نصب اولیه انجام شد.'
  printf 'مسیر برنامه: %s\n' "$INSTALL_DIR"
  printf 'DocumentRoot وب‌سرور را روی این مسیر قرار بده: %s/public\n' "$INSTALL_DIR"
  printf 'آدرس تنظیم‌شده: %s\n' "$APP_URL"
  printf '\n%s\n' 'گام‌های بعدی:'
  printf '  ۱) دامنه را با TLS معتبر (HTTPS) به همین مسیر وصل کن.\n'
  printf '  ۲) فقط پوشهٔ public را از وب قابل‌دسترسی کن؛ config.php و src/ نباید public باشند.\n'
  printf '  ۳) با نام کاربری مدیر وارد پنل شو و قیمت/مدت محصول MIRZA PLUS را تنظیم کن.\n'
  printf '  ۴) در تنظیمات، لینک پرداخت Wise و راهنمای واریز را قرار بده.\n'
  printf '  ۵) برای ثبت ربات، مالک باید در ربات خودش /start و سپس /verify را انجام دهد.\n'
  printf '\n%s\n' 'پیش‌نمایش محلی در نصب تازه، دادهٔ نمونه است؛ برای استفادهٔ واقعی باید همین API و دیتابیس نصب‌شده در دسترس باشند.'
fi
