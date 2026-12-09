#!/usr/bin/env bash
set -Eeuo pipefail
IFS=$'\n\t'

REPO_URL='https://github.com/PersianGulf00/MIRZAPLUS.git'
REPO_BRANCH='arena/43ed8dea-mirzaplus'
TMP_ROOT=''
APT_UPDATED=0
SYSTEM_CHANGES_MAY_EXIST=0
CERTIFICATE_MAY_EXIST=0
MYSQL_BIN=''
MYSQL_ARGS=()
MYSQL_OPT_FILE=''
PHP_BIN='/usr/bin/php8.2'
PREVIOUS_PHP_BIN=''
WEB_SERVER=''
INSTALL_DIR='/var/www/mirza-plus-builder'
DOMAIN=''
EMAIL=''
DB_NAME='mirza_plus_builder'
DB_USER='mirza_builder'
DB_APP_PASSWORD=''
ADMIN_USER='admin'
ADMIN_PASSWORD=''
DB_CREATED=0
DB_USER_CREATED=0
APP_INSTALL_STARTED=0
VHOST_FILE_CREATED=0
VHOST_LINK_CREATED=0
APACHE_PHP82_CONF_ADDED=0
APACHE_PHP82_CONF_WAS_ENABLED=0
PHP_PACKAGE_INSTALL_STARTED=0
APACHE_CONFIG_MAY_HAVE_CHANGED=0
APACHE_MODULES_BEFORE=()
APACHE_PHP_MODULES_ADDED=()
APACHE_MODULES_ADDED=()
APACHE_MODULES_TO_ENABLE=()
KEEP_INSTALL=0

fail() { printf '\033[31mخطا:\033[0m %s\n' "$*" >&2; exit 1; }
info() { printf '\033[36m%s\033[0m\n' "$*"; }
warn() { printf '\033[33mهشدار:\033[0m %s\n' "$*" >&2; }
cleanup() {
  local result=$? module idx
  trap - EXIT
  if (( result != 0 && KEEP_INSTALL == 0 )); then
    restore_php_cli_default || warn 'نسخهٔ پیش‌فرض CLI PHP به نسخهٔ قبلی برنگشت؛ `update-alternatives --config php` را بررسی کنید.'
    if (( PHP_PACKAGE_INSTALL_STARTED == 1 )); then
      restore_php_apache_integration || warn 'تنظیم خودکار PHP-FPM در Apache را نتوانستم کامل برگردانم؛ آن را دستی بررسی کنید.'
      for module in proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite; do
        if ! apache_module_was_enabled_before_php "$module" && apache_module_enabled "$module"; then APACHE_PHP_MODULES_ADDED+=("$module"); fi
      done
    fi
    if (( VHOST_LINK_CREATED == 1 || VHOST_FILE_CREATED == 1 )); then
      rm -f -- "${SITE_LINK:-}" "${SITE_FILE:-}" || warn 'فایل‌های تازهٔ VirtualHost را نتوانستم کامل پاک کنم؛ مسیرهای آن‌ها را دستی بررسی کنید.'
    fi
    if (( APACHE_PHP82_CONF_ADDED == 1 )); then a2disconf php8.2-fpm >/dev/null 2>&1 || warn 'Apache PHP 8.2-FPM config را پس از rollback نتوانستم غیرفعال کنم.'; fi
    for ((idx=${#APACHE_PHP_MODULES_ADDED[@]}-1; idx>=0; idx--)); do
      module="${APACHE_PHP_MODULES_ADDED[$idx]}"
      if apache_module_enabled "$module"; then a2dismod "$module" >/dev/null 2>&1 || warn "ماژول Apache ($module) را پس از rollback نتوانستم غیرفعال کنم."; fi
    done
    for ((idx=${#APACHE_MODULES_ADDED[@]}-1; idx>=0; idx--)); do
      module="${APACHE_MODULES_ADDED[$idx]}"
      if command -v a2query >/dev/null 2>&1 && a2query -m "$module" >/dev/null 2>&1; then a2dismod "$module" >/dev/null 2>&1 || warn "ماژول Apache ($module) را پس از rollback نتوانستم غیرفعال کنم."; fi
    done
    if [[ "${WEB_SERVER:-}" == 'nginx' ]] && (( VHOST_LINK_CREATED == 1 || VHOST_FILE_CREATED == 1 )); then
      if nginx -t >/dev/null 2>&1; then systemctl reload nginx >/dev/null 2>&1 || warn 'Nginx را پس از rollback نتوانستم reload کنم؛ وضعیت سرویس را بررسی کنید.'; fi
    fi
    if { [[ "${WEB_SERVER:-}" == 'apache' ]] && (( VHOST_LINK_CREATED == 1 || VHOST_FILE_CREATED == 1 || ${#APACHE_MODULES_ADDED[@]} > 0 )); } || (( APACHE_PHP82_CONF_ADDED == 1 || APACHE_CONFIG_MAY_HAVE_CHANGED == 1 || ${#APACHE_PHP_MODULES_ADDED[@]} > 0 )); then
      if apache2ctl configtest >/dev/null 2>&1; then
        if systemctl is-active --quiet apache2; then systemctl reload apache2 >/dev/null 2>&1 || warn 'Apache را پس از rollback نتوانستم reload کنم؛ وضعیت سرویس را بررسی کنید.'; fi
      else
        warn 'Apache configtest پس از rollback خطا داد؛ تنظیمات را به‌صورت دستی بررسی کنید.'
      fi
    fi
    if (( APP_INSTALL_STARTED == 1 )) && [[ "${INSTALL_DIR:-}" == /var/www/* ]]; then rm -rf -- "$INSTALL_DIR" || warn 'پوشهٔ برنامهٔ تازه را نتوانستم کامل پاک کنم؛ آن را دستی بررسی کنید.'; fi
    if (( DB_CREATED == 1 || DB_USER_CREATED == 1 )) && [[ -n "$MYSQL_BIN" && -n "$TMP_ROOT" && -d "$TMP_ROOT" ]]; then
      ROLLBACK_SQL="$TMP_ROOT/rollback.sql"
      if : > "$ROLLBACK_SQL"; then
        if (( DB_USER_CREATED == 1 )); then printf "DROP USER IF EXISTS '%s'@'127.0.0.1';\n" "$DB_USER" >> "$ROLLBACK_SQL"; fi
        if (( DB_CREATED == 1 )); then printf 'DROP DATABASE IF EXISTS `%s`;\n' "$DB_NAME" >> "$ROLLBACK_SQL"; fi
        "$MYSQL_BIN" "${MYSQL_ARGS[@]}" < "$ROLLBACK_SQL" >/dev/null 2>&1 || warn 'Rollback of the new database/user failed; inspect MySQL manually.'
      else
        warn 'فایل SQL مربوط به rollback ساخته نشد؛ دیتابیس/کاربر تازه را دستی بررسی کنید.'
      fi
    fi
    if (( APP_INSTALL_STARTED == 1 || DB_CREATED == 1 || DB_USER_CREATED == 1 || VHOST_FILE_CREATED == 1 || VHOST_LINK_CREATED == 1 )); then
      warn 'هر جزء تازهٔ برنامه، دیتابیس یا VirtualHost که این اجرا ساخته بود پاکسازی شد؛ اگر rollback خطا داد، مسیرهای اعلام‌شده را دستی بررسی کنید.'
    fi
    if (( SYSTEM_CHANGES_MAY_EXIST == 1 || CERTIFICATE_MAY_EXIST == 1 )); then
      warn 'بسته‌ها، منابع APT، سرویس‌های سیستمی یا گواهی TLS احتمالی عمداً حذف/برگردانده نمی‌شوند تا به سرویس‌های دیگر آسیب نرسد.'
    fi
  fi
  if [[ -n "$TMP_ROOT" && -d "$TMP_ROOT" ]]; then rm -rf -- "$TMP_ROOT" || warn 'پوشهٔ موقت نصب پاک نشد؛ آن را دستی بررسی کنید.'; fi
  exit "$result"
}
trap cleanup EXIT

ask() {
  local name="$1" label="$2" default="${3:-}" value
  if [[ -n "$default" ]]; then printf '%s [%s]: ' "$label" "$default" > /dev/tty; else printf '%s: ' "$label" > /dev/tty; fi
  IFS= read -r value < /dev/tty || fail 'ورودی تعاملی در دسترس نیست؛ اسکریپت را از یک ترمینال اجرا کنید.'
  printf -v "$name" '%s' "${value:-$default}"
}

ask_secret() {
  local name="$1" label="$2" confirm_value="${3:-yes}" first second
  printf '%s: ' "$label" > /dev/tty
  IFS= read -r -s first < /dev/tty || fail 'ترمینال برای دریافت رمز در دسترس نیست.'
  printf '\n' > /dev/tty
  if [[ "$confirm_value" == 'yes' ]]; then
    printf 'تکرار رمز: ' > /dev/tty
    IFS= read -r -s second < /dev/tty || fail 'ترمینال برای دریافت رمز در دسترس نیست.'
    printf '\n' > /dev/tty
    [[ "$first" == "$second" ]] || fail 'دو مقدار رمز یکسان نیستند.'
  fi
  printf -v "$name" '%s' "$first"
}

confirm() {
  local label="$1" default="${2:-n}" answer
  if [[ "${default,,}" == 'y' || "${default,,}" == 'yes' ]]; then printf '%s [Y/n]: ' "$label" > /dev/tty; else printf '%s [y/N]: ' "$label" > /dev/tty; fi
  IFS= read -r answer < /dev/tty || fail 'ورودی تعاملی در دسترس نیست.'
  answer="${answer:-$default}"
  [[ "${answer,,}" == 'y' || "${answer,,}" == 'yes' ]]
}

apt_update_once() {
  if (( APT_UPDATED == 0 )); then
    info 'در حال به‌روزرسانی فهرست بسته‌های Ubuntu…'
    apt-get update -qq
    APT_UPDATED=1
  fi
}

install_apt_packages() {
  SYSTEM_CHANGES_MAY_EXIST=1
  apt_update_once
  DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends "$@"
}

create_vhost_file() {
  local source_file="$1" target_file="$2" stage_file
  stage_file="$(mktemp -- "${target_file}.tmp.XXXXXX")" || fail 'ساخت فایل موقت VirtualHost ناموفق بود.'
  if ! install -m 644 -- "$source_file" "$stage_file"; then
    rm -f -- "$stage_file"
    fail 'آماده‌سازی فایل VirtualHost ناموفق بود.'
  fi
  if ! ln -- "$stage_file" "$target_file"; then
    rm -f -- "$stage_file"
    fail 'فایل VirtualHost هم‌زمان ایجاد شد؛ برای جلوگیری از بازنویسی نصب متوقف شد.'
  fi
  VHOST_FILE_CREATED=1
  rm -f -- "$stage_file" || warn 'فایل موقت VirtualHost پاک نشد؛ آن را دستی بررسی کنید.'
}

certificate_valid_for_domain() {
  local cert_dir="$1"
  [[ -r "$cert_dir/fullchain.pem" && -r "$cert_dir/privkey.pem" ]] && openssl x509 -in "$cert_dir/fullchain.pem" -noout -checkhost "$DOMAIN" -checkend 86400 >/dev/null 2>&1
}

apache_module_enabled() {
  local module="$1"
  [[ -e "/etc/apache2/mods-enabled/$module.load" || -L "/etc/apache2/mods-enabled/$module.load" ]]
}

apache_module_was_enabled_before_php() {
  local target="$1" module
  for module in "${APACHE_MODULES_BEFORE[@]}"; do [[ "$module" == "$target" ]] && return 0; done
  return 1
}

restore_php_cli_default() {
  local current_php_bin
  [[ -n "$PREVIOUS_PHP_BIN" ]] || return 0
  [[ -x "$PREVIOUS_PHP_BIN" ]] || return 1
  command -v php >/dev/null 2>&1 || return 1
  current_php_bin="$(readlink -f "$(command -v php)")" || return 1
  [[ "$current_php_bin" == "$PREVIOUS_PHP_BIN" ]] && return 0
  command -v update-alternatives >/dev/null 2>&1 || return 1
  update-alternatives --list php 2>/dev/null | grep -Fxq "$PREVIOUS_PHP_BIN" || return 1
  update-alternatives --set php "$PREVIOUS_PHP_BIN" >/dev/null
}

restore_php_apache_integration() {
  local module idx
  (( PHP_PACKAGE_INSTALL_STARTED == 1 )) || return 0
  if (( APACHE_PHP82_CONF_WAS_ENABLED == 0 )) && [[ -e /etc/apache2/conf-enabled/php8.2-fpm.conf || -L /etc/apache2/conf-enabled/php8.2-fpm.conf ]]; then
    APACHE_PHP82_CONF_ADDED=1
    APACHE_CONFIG_MAY_HAVE_CHANGED=1
    command -v a2disconf >/dev/null 2>&1 || return 1
    a2disconf php8.2-fpm >/dev/null || return 1
  fi
  for module in proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite; do
    if ! apache_module_was_enabled_before_php "$module" && apache_module_enabled "$module"; then APACHE_PHP_MODULES_ADDED+=("$module"); APACHE_CONFIG_MAY_HAVE_CHANGED=1; fi
  done
  for ((idx=${#APACHE_PHP_MODULES_ADDED[@]}-1; idx>=0; idx--)); do
    module="${APACHE_PHP_MODULES_ADDED[$idx]}"
    if apache_module_enabled "$module"; then
      command -v a2dismod >/dev/null 2>&1 || return 1
      a2dismod "$module" >/dev/null || return 1
    fi
  done
  if (( APACHE_CONFIG_MAY_HAVE_CHANGED == 1 )); then
    apache2ctl configtest >/dev/null || return 1
    if systemctl is-active --quiet apache2; then systemctl reload apache2 || return 1; fi
  fi
  APACHE_PHP82_CONF_ADDED=0
  APACHE_PHP_MODULES_ADDED=()
  APACHE_CONFIG_MAY_HAVE_CHANGED=0
  PHP_PACKAGE_INSTALL_STARTED=0
}

[[ "$EUID" -eq 0 ]] || fail 'این نصب‌کننده باید با دسترسی root اجرا شود؛ فرمان را با sudo اجرا کنید.'
[[ -r /etc/os-release ]] || fail 'سیستم‌عامل سرور شناسایی نشد.'
# shellcheck disable=SC1091
source /etc/os-release
[[ "${ID:-}" == 'ubuntu' && "${VERSION_ID:-}" == '22.04' ]] || fail 'این نصب‌کنندهٔ خودکار برای Ubuntu 22.04 آماده شده است؛ روی نسخهٔ دیگر تغییری ایجاد نشد.'
command -v apt-get >/dev/null 2>&1 || fail 'apt-get پیدا نشد.'
TMP_ROOT="$(mktemp -d /tmp/mirza-plus-builder-setup.XXXXXX)"
chmod 700 "$TMP_ROOT"

printf '\n%s\n' '— نصب مرحله‌ای ربات‌ساز MIRZA PLUS —'
printf '%s\n' 'این اسکریپت یک پوشه و VirtualHost تازه می‌سازد و تنظیمات سایت‌های موجود را بازنویسی نمی‌کند.'
printf '%s\n' 'اگر نام دامنه، پورت یا مسیر نصب با مورد موجود تداخل داشته باشد، بدون ادامه متوقف می‌شود.'
confirm 'ادامه بدهم؟' 'y' || fail 'نصب به درخواست شما لغو شد.'

ask DOMAIN 'دامنه یا زیردامنهٔ پنل (DNS باید به این VPS اشاره کند)'
DOMAIN="${DOMAIN,,}"
[[ "$DOMAIN" =~ ^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$ && ${#DOMAIN} -le 253 ]] || fail 'دامنه معتبر نیست؛ فقط نام دامنهٔ لاتینِ حداکثر ۲۵۳ نویسه، بدون https:// و مسیر وارد کنید.'
DOMAIN_HASH="$(printf '%s' "$DOMAIN" | sha256sum | cut -c1-16)"
VHOST_ID="mirza-plus-builder-$DOMAIN_HASH"
ask EMAIL "ایمیل برای گواهی HTTPS رایگان Let's Encrypt"
[[ "$EMAIL" =~ ^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$ ]] || fail 'ایمیل معتبر نیست.'
ask INSTALL_DIR 'مسیر تازهٔ نصب زیر /var/www' '/var/www/mirza-plus-builder'
[[ "$INSTALL_DIR" =~ ^/[A-Za-z0-9_./-]+$ && "$INSTALL_DIR" != *'/../'* && "$INSTALL_DIR" != */.. ]] || fail 'مسیر نصب باید مطلق و بدون فاصله باشد.'
INSTALL_DIR="$(realpath -m -- "$INSTALL_DIR")"
[[ "$INSTALL_DIR" == /var/www/* ]] || fail 'برای دسترسی امن وب‌سرور، مسیر نصب باید زیر /var/www باشد.'
[[ -d "$(dirname -- "$INSTALL_DIR")" ]] || fail 'پوشهٔ والد مسیر نصب باید از قبل وجود داشته باشد.'
[[ ! -e "$INSTALL_DIR" && ! -L "$INSTALL_DIR" ]] || fail 'مسیر نصب باید تازه و از قبل موجود نباشد؛ برای جلوگیری از بازنویسی، مسیر دیگری انتخاب کنید.'

nginx_active=0
apache_active=0
if command -v nginx >/dev/null 2>&1 && systemctl is-active --quiet nginx; then nginx_active=1; fi
if command -v apache2ctl >/dev/null 2>&1 && systemctl is-active --quiet apache2; then apache_active=1; fi
if (( nginx_active == 1 && apache_active == 1 )); then
  ask WEB_SERVER 'هر دو وب‌سرور فعال‌اند؛ کدام یک درخواست عمومی دامنه را می‌گیرد؟ (nginx/apache)' 'nginx'
elif (( nginx_active == 1 )); then
  WEB_SERVER='nginx'
elif (( apache_active == 1 )); then
  WEB_SERVER='apache'
else
  fail 'Nginx یا Apache فعال پیدا نشد. برای محافظت از سرویس‌های موجود، وب‌سرور تازه نصب نمی‌کنم.'
fi
WEB_SERVER="${WEB_SERVER,,}"
[[ "$WEB_SERVER" == 'nginx' || "$WEB_SERVER" == 'apache' ]] || fail 'وب‌سرور باید nginx یا apache باشد.'

if ! command -v ss >/dev/null 2>&1; then fail 'ابزار ss برای بررسی اشغال‌بودن پورت‌ها موجود نیست؛ بستهٔ iproute2 را نصب کنید.'; fi
port80_listeners="$(ss -H -ltnp 'sport = :80' 2>/dev/null || true)"
port443_listeners="$(ss -H -ltnp 'sport = :443' 2>/dev/null || true)"
[[ -n "$port80_listeners" ]] || fail 'هیچ وب‌سروری روی پورت ۸۰ گوش نمی‌دهد؛ تنظیم فعلی را بررسی کنید.'
if [[ "$WEB_SERVER" == 'nginx' ]]; then
  grep -qi 'nginx' <<<"$port80_listeners" || fail 'پورت ۸۰ در اختیار Nginx نیست؛ برای جلوگیری از تداخل نصب متوقف شد.'
  [[ -z "$port443_listeners" ]] || grep -qi 'nginx' <<<"$port443_listeners" || fail 'پورت ۴۴۳ در اختیار Nginx نیست؛ انتخاب وب‌سرور را بررسی کنید.'
  nginx -t >/dev/null || fail 'پیکربندی فعلی Nginx خطا دارد؛ پیش از نصب آن را اصلاح کنید.'
else
  grep -Eqi 'apache2|httpd' <<<"$port80_listeners" || fail 'پورت ۸۰ در اختیار Apache نیست؛ برای جلوگیری از تداخل نصب متوقف شد.'
  [[ -z "$port443_listeners" ]] || grep -Eqi 'apache2|httpd' <<<"$port443_listeners" || fail 'پورت ۴۴۳ در اختیار Apache نیست؛ انتخاب وب‌سرور را بررسی کنید.'
  apache2ctl configtest >/dev/null || fail 'پیکربندی فعلی Apache خطا دارد؛ پیش از نصب آن را اصلاح کنید.'
fi

if (( nginx_active == 1 )); then
  nginx_dump="$(nginx -T 2>/dev/null)" || fail 'پیکربندی Nginx را نتوانستم برای بررسی دامنه‌ها بخوانم؛ نصب متوقف شد.'
  nginx_domain_check="$(awk -v d="$DOMAIN" '
    BEGIN { d=tolower(d) }
    $1 == "server_name" {
      for (i=2; i<=NF; i++) {
        name=$i; gsub(/[";]/, "", name); name=tolower(name)
        if (name == d) found=1
        else if (substr(name,1,2) == "*.") {
          suffix=substr(name,2)
          if (length(d)>length(suffix) && substr(d,length(d)-length(suffix)+1)==suffix) found=1
        } else if (length(name)>2 && substr(name,length(name)-1)==".*") {
          prefix=substr(name,1,length(name)-1)
          if (length(d)>length(prefix) && substr(d,1,length(prefix))==prefix) found=1
        } else if (substr(name,1,1)=="~") regex_found=1
      }
    }
    END { if (found) print "collision"; else if (regex_found) print "regex" }
  ' <<<"$nginx_dump")"
  if [[ "$nginx_domain_check" == 'collision' ]]; then fail "دامنهٔ $DOMAIN با یک VirtualHost فعلی Nginx تداخل دارد؛ نصب متوقف شد."; fi
  if [[ "$nginx_domain_check" == 'regex' ]]; then fail 'Nginx شامل server_name منظم (regex) است؛ تداخل دامنه را خودکار نمی‌توانم رد کنم. پیش از نصب آن را دستی بررسی کنید.'; fi
fi
if (( apache_active == 1 )); then
  apache_vhost_dump="$(apache2ctl -S 2>&1)" || fail 'پیکربندی Apache را نتوانستم برای بررسی دامنه‌ها بخوانم؛ نصب متوقف شد.'
  if grep -Fiq "$DOMAIN" <<<"$apache_vhost_dump"; then fail "دامنهٔ $DOMAIN از قبل در Apache پیکربندی شده است؛ برای جلوگیری از تداخل نصب متوقف شد."; fi
fi
if [[ "$WEB_SERVER" == 'nginx' ]]; then
  [[ -d /etc/nginx/sites-available && -d /etc/nginx/sites-enabled ]] || fail 'ساختار sites-available/sites-enabled در Nginx پیدا نشد؛ تغییری ایجاد نشد.'
  SITE_FILE="/etc/nginx/sites-available/$VHOST_ID.conf"
  SITE_LINK="/etc/nginx/sites-enabled/$VHOST_ID.conf"
else
  [[ -d /etc/apache2/sites-available && -d /etc/apache2/sites-enabled ]] || fail 'ساختار سایت‌های Apache پیدا نشد؛ تغییری ایجاد نشد.'
  SITE_FILE="/etc/apache2/sites-available/$VHOST_ID.conf"
  SITE_LINK="/etc/apache2/sites-enabled/$VHOST_ID.conf"
fi
[[ ! -e "$SITE_FILE" && ! -L "$SITE_FILE" && ! -e "$SITE_LINK" && ! -L "$SITE_LINK" ]] || fail 'فایل تنظیمات همین نام از قبل وجود دارد؛ برای جلوگیری از بازنویسی متوقف شد.'

# Verify access to the existing database before changing apt sources or installing packages.
if command -v mariadb >/dev/null 2>&1; then MYSQL_BIN="$(command -v mariadb)"; elif command -v mysql >/dev/null 2>&1; then MYSQL_BIN="$(command -v mysql)"; else fail 'MySQL/MariaDB موجود نیست؛ برای جلوگیری از تداخل با سرویس‌های فعال، دیتابیس را خودکار نصب نمی‌کنم.'; fi
if "$MYSQL_BIN" --protocol=socket --user=root --batch --skip-column-names --execute='SELECT 1' >/dev/null 2>&1; then
  MYSQL_ARGS=(--protocol=socket --user=root)
else
  MYSQL_ADMIN_USER='root'
  ask MYSQL_ADMIN_USER 'کاربر مدیر MySQL/MariaDB' 'root'
  [[ "$MYSQL_ADMIN_USER" =~ ^[A-Za-z0-9_.-]{1,80}$ ]] || fail 'نام مدیر دیتابیس نامعتبر است.'
  local_mysql_password=''
  ask_secret local_mysql_password 'رمز مدیر MySQL/MariaDB' 'no'
  MYSQL_OPT_FILE="$TMP_ROOT/mysql-client.cnf"
  escaped_mysql_password="${local_mysql_password//\\/\\\\}"
  escaped_mysql_password="${escaped_mysql_password//\"/\\\"}"
  {
    printf '[client]\nuser="%s"\nhost="localhost"\npassword="%s"\n' "$MYSQL_ADMIN_USER" "$escaped_mysql_password"
  } > "$MYSQL_OPT_FILE"
  chmod 600 "$MYSQL_OPT_FILE"
  unset local_mysql_password escaped_mysql_password
  MYSQL_ARGS=(--defaults-extra-file="$MYSQL_OPT_FILE" --protocol=socket)
  if ! "$MYSQL_BIN" "${MYSQL_ARGS[@]}" --batch --skip-column-names --execute='SELECT 1' >/dev/null 2>&1; then
    warn 'اتصال مدیر MySQL از طریق socket برقرار نشد؛ اتصال TCP محلی را هم امتحان می‌کنم.'
    MYSQL_ARGS=(--defaults-extra-file="$MYSQL_OPT_FILE" --protocol=TCP --host=127.0.0.1)
    if ! "$MYSQL_BIN" "${MYSQL_ARGS[@]}" --batch --skip-column-names --execute='SELECT 1' >/dev/null; then
      fail 'اتصال مدیر دیتابیس از طریق socket و TCP محلی ناموفق بود؛ خطای MySQL بالا را ببینید و نام کاربری، رمز و host مجاز را بررسی کنید.'
    fi
  fi
fi

ask DB_NAME 'نام دیتابیس تازه' 'mirza_plus_builder'
ask DB_USER 'کاربر دیتابیس برنامه' 'mirza_builder'
[[ "$DB_NAME" =~ ^[A-Za-z0-9_]{1,48}$ ]] || fail 'نام دیتابیس فقط می‌تواند شامل حروف لاتین، عدد و زیرخط باشد.'
[[ "$DB_USER" =~ ^[A-Za-z0-9_]{1,32}$ ]] || fail 'نام کاربر دیتابیس باید ۱ تا ۳۲ نویسه و فقط شامل حروف لاتین، عدد و زیرخط باشد.'
db_exists="$("$MYSQL_BIN" "${MYSQL_ARGS[@]}" --batch --skip-column-names --execute="SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='$DB_NAME'")"
user_exists="$("$MYSQL_BIN" "${MYSQL_ARGS[@]}" --batch --skip-column-names --execute="SELECT COUNT(*) FROM mysql.user WHERE user='$DB_USER' AND host='127.0.0.1'")"
[[ "$db_exists" == '0' && "$user_exists" == '0' ]] || fail 'نام دیتابیس یا کاربر از قبل وجود دارد؛ نام تازه انتخاب کن تا دادهٔ قبلی دست‌نخورده بماند.'


if ! command -v git >/dev/null 2>&1; then
  info 'Git نصب نیست؛ فقط بستهٔ Git نصب می‌شود.'
  install_apt_packages git ca-certificates
fi
if ! command -v curl >/dev/null 2>&1; then install_apt_packages curl; fi
if ! command -v openssl >/dev/null 2>&1; then install_apt_packages openssl; fi
if [[ ! -r /etc/ssl/certs/ca-certificates.crt ]]; then install_apt_packages ca-certificates; fi

info 'در حال دریافت نسخهٔ منتشرشدهٔ ربات‌ساز…'
git clone --quiet --depth 1 --filter=blob:none --sparse --branch "$REPO_BRANCH" "$REPO_URL" "$TMP_ROOT/repository"
git -C "$TMP_ROOT/repository" sparse-checkout set mirza-plus-builder
APP_SOURCE="$TMP_ROOT/repository/mirza-plus-builder"
[[ -f "$APP_SOURCE/install.sh" && -f "$APP_SOURCE/src/schema.php" ]] || fail 'فایل‌های ربات‌ساز از شاخهٔ منتشرشده پیدا نشدند.'

DOMAIN_CERT_DIR="/etc/letsencrypt/live/$DOMAIN"
CERT_NAME="$VHOST_ID"
APP_CERT_DIR="/etc/letsencrypt/live/$CERT_NAME"
if certificate_valid_for_domain "$DOMAIN_CERT_DIR"; then
  CERT_DIR="$DOMAIN_CERT_DIR"
elif certificate_valid_for_domain "$APP_CERT_DIR"; then
  CERT_DIR="$APP_CERT_DIR"
else
  CERT_DIR="$APP_CERT_DIR"
  if [[ -e "$APP_CERT_DIR" || -L "$APP_CERT_DIR" ]]; then
    fail 'مسیر گواهی اختصاصی این برنامه از قبل وجود دارد اما گواهی معتبر نیست؛ آن را دستی بررسی/تمدید کنید تا گواهی مشترک بازنویسی نشود.'
  fi
  if ! command -v certbot >/dev/null 2>&1; then
    confirm 'Certbot نصب نیست؛ اجازه می‌دهی فقط بستهٔ certbot نصب شود؟' || fail 'برای HTTPS معتبر، Certbot لازم است.'
    install_apt_packages certbot
  fi
  command -v certbot >/dev/null 2>&1 || fail 'Certbot در دسترس نیست.'
fi

# Keep the current PHP-FPM/default CLI settings for any existing sites.
if command -v php >/dev/null 2>&1; then PREVIOUS_PHP_BIN="$(readlink -f "$(command -v php)")"; fi
php82_ready=0
if [[ -x "$PHP_BIN" ]] && "$PHP_BIN" -r '$r=["pdo_mysql","curl","openssl","mbstring","iconv"]; foreach($r as $e) if(!extension_loaded($e)) exit(1); exit(version_compare(PHP_VERSION,"8.2.0",">=")?0:1);' >/dev/null 2>&1 && [[ -x /usr/sbin/php-fpm8.2 ]]; then
  php82_ready=1
fi
if (( php82_ready == 0 )); then
  if command -v apache2ctl >/dev/null 2>&1 && { ! command -v a2disconf >/dev/null 2>&1 || ! command -v a2dismod >/dev/null 2>&1; }; then fail 'Apache فعال/نصب‌شده است اما ابزار rollback ماژول‌ها در دسترس نیست؛ برای محافظت از سایت‌ها نصب PHP متوقف شد.'; fi
  warn 'برنامه به PHP 8.2 نیاز دارد. Ubuntu 22.04 اغلب PHP 8.1 دارد؛ PHP 8.2 به‌صورت جداگانه نصب می‌شود و تنظیم PHP پیش‌فرض و اتصال Apache قبلی حفظ می‌شود.'
  confirm 'اجازه می‌دهی مخزن Ondřej و بسته‌های مستقل PHP 8.2 نصب شوند؟' || fail 'PHP 8.2 نصب نشد؛ هیچ فایل وب‌سروری یا دیتابیسی تغییر نکرد.'
  install_apt_packages software-properties-common
  if ! grep -Rqs 'ondrej/php' /etc/apt/sources.list /etc/apt/sources.list.d 2>/dev/null; then
    SYSTEM_CHANGES_MAY_EXIST=1
    add-apt-repository -y ppa:ondrej/php
    APT_UPDATED=0
  fi
  apt_update_once
  APACHE_PHP82_CONF_WAS_ENABLED=0
  [[ ! -e /etc/apache2/conf-enabled/php8.2-fpm.conf && ! -L /etc/apache2/conf-enabled/php8.2-fpm.conf ]] || APACHE_PHP82_CONF_WAS_ENABLED=1
  APACHE_MODULES_BEFORE=()
  for module in proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite; do
    if apache_module_enabled "$module"; then APACHE_MODULES_BEFORE+=("$module"); fi
  done
  SYSTEM_CHANGES_MAY_EXIST=1
  PHP_PACKAGE_INSTALL_STARTED=1
  DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends php8.2-cli php8.2-fpm php8.2-mysql php8.2-curl php8.2-mbstring
  restore_php_apache_integration || fail 'نصب PHP تنظیم Apache را تغییر داد و بازگرداندن امن آن ناموفق بود؛ برای محافظت از سایت‌های موجود متوقف شدم.'
fi
restore_php_cli_default || fail 'نصب PHP گزینهٔ پیش‌فرض CLI سایت‌های فعلی را تغییر داد و امکان بازیابی آن نبود؛ برای محافظت از سایت‌های موجود متوقف شدم.'
[[ -x "$PHP_BIN" && -x /usr/sbin/php-fpm8.2 ]] || fail 'باینری PHP 8.2 یا PHP-FPM نصب نشد.'
"$PHP_BIN" -r '$r=["pdo_mysql","curl","openssl","mbstring","iconv"]; foreach($r as $e) if(!extension_loaded($e)) {fwrite(STDERR,"Missing PHP extension: $e\n"); exit(1);} exit(version_compare(PHP_VERSION,"8.2.0",">=")?0:1);' || fail 'PHP 8.2 یا افزونه‌های لازم آماده نیستند.'
SYSTEM_CHANGES_MAY_EXIST=1
systemctl enable --now php8.2-fpm
[[ -S /run/php/php8.2-fpm.sock ]] || fail 'سوکت اختصاصی PHP 8.2-FPM ساخته نشد.'


DB_APP_PASSWORD="$(openssl rand -hex 32)"
DB_SQL="$TMP_ROOT/create-database.sql"
printf 'CREATE DATABASE `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n' "$DB_NAME" > "$DB_SQL"
chmod 600 "$DB_SQL"
"$MYSQL_BIN" "${MYSQL_ARGS[@]}" < "$DB_SQL" || fail 'ساخت دیتابیس ناموفق بود.'
DB_CREATED=1
printf "CREATE USER '%s'@'127.0.0.1' IDENTIFIED BY '%s';\n" "$DB_USER" "$DB_APP_PASSWORD" > "$DB_SQL"
"$MYSQL_BIN" "${MYSQL_ARGS[@]}" < "$DB_SQL" || fail 'ساخت کاربر پایگاه‌داده ناموفق بود.'
DB_USER_CREATED=1
printf "GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON \`%s\`.* TO '%s'@'127.0.0.1';\nFLUSH PRIVILEGES;\n" "$DB_NAME" "$DB_USER" > "$DB_SQL"
"$MYSQL_BIN" "${MYSQL_ARGS[@]}" < "$DB_SQL" || fail 'اعطای دسترسی محدود دیتابیس ناموفق بود.'
rm -f "$DB_SQL"

ask ADMIN_USER 'نام مدیر پنل' 'admin'
[[ "$ADMIN_USER" =~ ^[A-Za-z0-9_.-]{3,80}$ ]] || fail 'نام کاربری مدیر باید ۳ تا ۸۰ نویسه و از حروف/عدد/._- باشد.'
ask_secret ADMIN_PASSWORD 'رمز مدیر پنل (حداقل ۱۲ نویسه)'
[[ ${#ADMIN_PASSWORD} -ge 12 && ${#ADMIN_PASSWORD} -le 200 ]] || fail 'رمز مدیر باید بین ۱۲ تا ۲۰۰ نویسه باشد.'

info 'در حال ساخت تنظیمات امن و پایگاه‌داده…'
mkdir -- "$INSTALL_DIR" || fail 'مسیر نصب هم‌زمان ایجاد شد؛ هیچ فایل موجودی بازنویسی نشد.'
APP_INSTALL_STARTED=1
MIRZA_AUTOMATED_INSTALL='1' \
MIRZA_APP_URL="https://$DOMAIN" \
MIRZA_DB_HOST='127.0.0.1' \
MIRZA_DB_PORT='3306' \
MIRZA_DB_NAME="$DB_NAME" \
MIRZA_DB_USER="$DB_USER" \
MIRZA_DB_PASSWORD="$DB_APP_PASSWORD" \
MIRZA_ADMIN_USER="$ADMIN_USER" \
MIRZA_ADMIN_PASSWORD="$ADMIN_PASSWORD" \
MIRZA_PHP_BIN="$PHP_BIN" \
bash "$APP_SOURCE/install.sh" "$INSTALL_DIR"
unset ADMIN_PASSWORD DB_APP_PASSWORD
mkdir -p "$INSTALL_DIR/public/.well-known/acme-challenge"

if [[ "$WEB_SERVER" == 'nginx' ]]; then
  SITE_INITIAL="$TMP_ROOT/nginx-initial.conf"
  cat > "$SITE_INITIAL" <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAIN;
    root $INSTALL_DIR/public;
    location ^~ /.well-known/acme-challenge/ { try_files \$uri =404; }
    location / { return 404; }
}
EOF
  create_vhost_file "$SITE_INITIAL" "$SITE_FILE"
  ln -s -- "$SITE_FILE" "$SITE_LINK" || fail 'پیوند VirtualHost هم‌زمان ایجاد شد؛ فایل موجود دست‌نخورده ماند.'
  VHOST_LINK_CREATED=1
  if ! nginx -t >/dev/null; then rm -f "$SITE_LINK" "$SITE_FILE"; nginx -t >/dev/null || true; fail 'پیکربندی موقت Nginx نامعتبر بود؛ فایل‌های تازه پاک شدند.'; fi
  systemctl reload nginx || { rm -f "$SITE_LINK" "$SITE_FILE"; nginx -t >/dev/null && systemctl reload nginx || true; fail 'Nginx نتوانست بدون تغییر سایت‌های قبلی reload شود.'; }
else
  if ! command -v a2enmod >/dev/null 2>&1 || ! command -v a2dismod >/dev/null 2>&1 || ! command -v a2query >/dev/null 2>&1; then fail 'ابزارهای مدیریت ماژول Apache در دسترس نیستند.'; fi
  for module in proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite; do
    if ! a2query -m "$module" >/dev/null 2>&1; then APACHE_MODULES_TO_ENABLE+=("$module"); fi
  done
  if (( ${#APACHE_MODULES_TO_ENABLE[@]} > 0 )); then
    module_list="$(printf '%s ' "${APACHE_MODULES_TO_ENABLE[@]}")"
    warn "فعال‌کردن ماژول‌های Apache (${module_list}) سراسری است و پس از آن Apache reload می‌شود؛ پیکربندی سایت‌های موجود تغییر نمی‌کند، اما رفتارشان ممکن است تحت‌تأثیر ماژول‌های ازپیش‌استفاده‌نشده قرار گیرد."
    confirm 'اجازه می‌دهی این ماژول‌های لازم Apache فعال شوند؟' || fail 'ماژول‌های لازم Apache فعال نشدند؛ نصب برنامه و دیتابیس rollback می‌شود.'
  fi
  for module in proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite; do
    if ! a2query -m "$module" >/dev/null 2>&1; then APACHE_MODULES_ADDED+=("$module"); fi
  done
  a2enmod proxy socache_shmcb mime proxy_fcgi setenvif ssl headers rewrite >/dev/null
  SITE_INITIAL="$TMP_ROOT/apache-initial.conf"
  cat > "$SITE_INITIAL" <<EOF
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot "$INSTALL_DIR/public"
    Alias /.well-known/acme-challenge/ "$INSTALL_DIR/public/.well-known/acme-challenge/"
    <Directory "$INSTALL_DIR/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <Directory "$INSTALL_DIR/public/.well-known/acme-challenge">
        Options -Indexes
        AllowOverride None
        Require all granted
    </Directory>
</VirtualHost>
EOF
  create_vhost_file "$SITE_INITIAL" "$SITE_FILE"
  ln -s -- "$SITE_FILE" "$SITE_LINK" || fail 'پیوند VirtualHost هم‌زمان ایجاد شد؛ فایل موجود دست‌نخورده ماند.'
  VHOST_LINK_CREATED=1
  if ! apache2ctl configtest >/dev/null; then rm -f "$SITE_LINK" "$SITE_FILE"; apache2ctl configtest >/dev/null || true; fail 'پیکربندی موقت Apache نامعتبر بود؛ فایل‌های تازه پاک شدند.'; fi
  systemctl reload apache2 || { rm -f "$SITE_LINK" "$SITE_FILE"; apache2ctl configtest >/dev/null && systemctl reload apache2 || true; fail 'Apache نتوانست بدون تغییر سایت‌های قبلی reload شود.'; }
fi

if ! certificate_valid_for_domain "$CERT_DIR"; then
  CERT_DIR="$APP_CERT_DIR"
  if ! certificate_valid_for_domain "$CERT_DIR"; then
    if [[ -e "$CERT_DIR" || -L "$CERT_DIR" ]]; then
      fail 'گواهی HTTPS مستقل این برنامه از زمان بررسی قبلی نامعتبر شده است؛ برای جلوگیری از بازنویسی گواهی مشترک نصب متوقف می‌شود.'
    fi
    if ! command -v certbot >/dev/null 2>&1; then
      confirm 'Certbot لازم است؛ اجازه می‌دهی فقط بستهٔ certbot نصب شود؟' || fail 'برای HTTPS معتبر، Certbot لازم است.'
      install_apt_packages certbot
    fi
    command -v certbot >/dev/null 2>&1 || fail 'Certbot در دسترس نیست.'
    info 'در حال درخواست گواهی HTTPS مستقل برای این برنامه. دامنه باید از اینترنت به این VPS برسد و پورت ۸۰ باز باشد…'
    CERTIFICATE_MAY_EXIST=1
    if ! certbot certonly --webroot --webroot-path "$INSTALL_DIR/public" --domain "$DOMAIN" --cert-name "$CERT_NAME" --email "$EMAIL" --agree-tos --non-interactive --no-eff-email --keep-until-expiring; then
      fail 'گواهی HTTPS صادر نشد. دامنه، DNS و دسترسی پورت ۸۰ را بررسی کن؛ نصب‌کننده برنامه، دیتابیس و VirtualHost تازه را rollback می‌کند.'
    fi
  fi
fi
certificate_valid_for_domain "$CERT_DIR" || fail 'گواهی HTTPS پیدا نشد، برای دامنه معتبر نیست یا به‌زودی منقضی می‌شود.'

if [[ "$WEB_SERVER" == 'nginx' ]]; then
  cp -p "$SITE_FILE" "$TMP_ROOT/site-before-tls.conf"
  cat > "$SITE_FILE" <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAIN;
    root $INSTALL_DIR/public;
    location ^~ /.well-known/acme-challenge/ { try_files \$uri =404; }
    location / { return 301 https://$DOMAIN\$request_uri; }
}
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name $DOMAIN;
    root $INSTALL_DIR/public;
    index index.html;
    ssl_certificate $CERT_DIR/fullchain.pem;
    ssl_certificate_key $CERT_DIR/privkey.pem;
    client_max_body_size 1m;
    server_tokens off;
    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy same-origin always;
    add_header X-Frame-Options DENY always;
    location / { try_files \$uri \$uri/ =404; }
    location ~ ^/(?:src|scripts|tests|config\\.php|README|install\\.sh) { deny all; return 404; }
    location ~* /\\.(?!well-known) { deny all; }
    location ~ \\.php$ {
        try_files \$uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_read_timeout 60s;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
}
EOF
  if ! nginx -t >/dev/null; then cp -p "$TMP_ROOT/site-before-tls.conf" "$SITE_FILE"; nginx -t >/dev/null && systemctl reload nginx || true; fail 'تنظیم نهایی Nginx نامعتبر بود؛ به نسخهٔ HTTP موقت برگشتم.'; fi
  systemctl reload nginx || { cp -p "$TMP_ROOT/site-before-tls.conf" "$SITE_FILE"; nginx -t >/dev/null && systemctl reload nginx || true; fail 'Nginx نتوانست تنظیم نهایی را بارگذاری کند.'; }
else
  cp -p "$SITE_FILE" "$TMP_ROOT/site-before-tls.conf"
  cat > "$SITE_FILE" <<EOF
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot "$INSTALL_DIR/public"
    Alias /.well-known/acme-challenge/ "$INSTALL_DIR/public/.well-known/acme-challenge/"
    RewriteEngine On
    RewriteCond %{REQUEST_URI} !^/\\.well-known/acme-challenge/
    RewriteRule ^ https://$DOMAIN%{REQUEST_URI} [R=301,L]
    <Directory "$INSTALL_DIR/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <Directory "$INSTALL_DIR/public/.well-known/acme-challenge">
        Options -Indexes
        AllowOverride None
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:443>
    ServerName $DOMAIN
    DocumentRoot "$INSTALL_DIR/public"
    SSLEngine on
    SetEnv HTTPS on
    SSLCertificateFile "$CERT_DIR/fullchain.pem"
    SSLCertificateKeyFile "$CERT_DIR/privkey.pem"
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "same-origin"
    Header always set X-Frame-Options "DENY"
    <Directory "$INSTALL_DIR/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <FilesMatch \\.php$>
        SetHandler "proxy:unix:/run/php/php8.2-fpm.sock|fcgi://localhost"
    </FilesMatch>
</VirtualHost>
EOF
  if ! apache2ctl configtest >/dev/null; then cp -p "$TMP_ROOT/site-before-tls.conf" "$SITE_FILE"; apache2ctl configtest >/dev/null && systemctl reload apache2 || true; fail 'تنظیم نهایی Apache نامعتبر بود؛ به نسخهٔ HTTP موقت برگشتم.'; fi
  systemctl reload apache2 || { cp -p "$TMP_ROOT/site-before-tls.conf" "$SITE_FILE"; apache2ctl configtest >/dev/null && systemctl reload apache2 || true; fail 'Apache نتوانست تنظیم نهایی را بارگذاری کند.'; }
fi
KEEP_INSTALL=1
if ! command -v crontab >/dev/null 2>&1 && id www-data >/dev/null 2>&1; then
  if confirm 'cron نصب نیست؛ اجازه می‌دهی بستهٔ cron برای زمان‌بندی انقضای اشتراک‌ها نصب شود؟' 'y'; then
    install_apt_packages cron || warn 'بستهٔ cron نصب نشد؛ انقضای اشتراک‌ها باید دستی زمان‌بندی شود.'
  fi
fi
if command -v crontab >/dev/null 2>&1 && id www-data >/dev/null 2>&1; then
  cron_active=0
  cron_enabled=0
  systemctl is-active --quiet cron && cron_active=1 || true
  systemctl is-enabled --quiet cron && cron_enabled=1 || true
  if (( cron_active == 0 || cron_enabled == 0 )); then
    if confirm 'سرویس cron در حال اجرا و فعال برای بوت نیست؛ اجازه می‌دهی آن را فعال و اجرا کنم؟' 'n'; then
      SYSTEM_CHANGES_MAY_EXIST=1
      if (( cron_active == 1 )); then systemctl enable cron || warn 'فعال‌کردن cron هنگام بوت ناموفق بود؛ بررسی انقضا ممکن است پس از راه‌اندازی مجدد متوقف شود.'
      else systemctl enable --now cron || warn 'سرویس cron فعال نشد؛ بررسی انقضا دستی زمان‌بندی شود.'; fi
    fi
  fi
  if systemctl is-active --quiet cron; then
    if ! systemctl is-enabled --quiet cron; then warn 'cron اکنون فعال است اما برای بوت‌های بعدی فعال نیست؛ زمان‌بندی ممکن است پس از راه‌اندازی مجدد متوقف شود.'; fi
    cron_marker="# mirza-plus-builder-expiry $DOMAIN_HASH"
    current_cron="$(crontab -u www-data -l 2>/dev/null || true)"
    if ! grep -Fq "$cron_marker" <<<"$current_cron"; then
      { printf '%s\n' "$current_cron"; printf '*/10 * * * * %s %s/scripts/expire.php >/dev/null 2>&1 %s\n' "$PHP_BIN" "$INSTALL_DIR" "$cron_marker"; } | crontab -u www-data - || warn 'ثبت cron خودکار انجام نشد؛ expire.php را طبق README به زمان‌بند اضافه کنید.'
    fi
  else
    warn 'سرویس cron فعال نیست؛ انقضای اشتراک‌ها به‌صورت زمان‌بندی‌شده اجرا نمی‌شود.'
  fi
else
  warn 'crontab یا کاربر www-data پیدا نشد؛ انقضای اشتراک‌ها به‌صورت زمان‌بندی‌شده اجرا نمی‌شود.'
fi
API_READY=0
HEALTH_FILE="$TMP_ROOT/health.json"
if curl --silent --show-error --fail --max-time 30 --resolve "$DOMAIN:443:127.0.0.1" "https://$DOMAIN/api/index.php?action=health" -o "$HEALTH_FILE"; then
  API_READY="$("$PHP_BIN" -r '$d=json_decode(file_get_contents($argv[1]),true); echo (!empty($d["ok"])&&!empty($d["data"]["installed"])&&!empty($d["data"]["setup_complete"]))?"1":"0";' "$HEALTH_FILE")"
fi
if (( API_READY == 0 )); then warn 'پنل و VirtualHost نصب شدند، اما آزمون health کامل نشد؛ DNS، فایروال، PHP-FPM و دیتابیس را بررسی کن.'; fi

info "برنامه روی https://$DOMAIN آماده شد."
printf 'پنل مدیر: https://%s/\n' "$DOMAIN"
printf 'فرم امن ثبت ربات: https://%s/connect.html\n' "$DOMAIN"
printf 'DocumentRoot وب‌سرور: %s/public\n' "$INSTALL_DIR"
printf '%s\n' 'قیمت و مدت محصول MIRZA PLUS را از پنل تنظیم و فعال کن.'

if (( API_READY == 1 )); then
  if confirm 'می‌خواهی همین حالا اولین ربات را ثبت کنی؟ (توکن فقط در همین ترمینال وارد می‌شود)' 'n'; then
  BOT_TOKEN=''
  ask_secret BOT_TOKEN 'توکن BotFather' 'no'
  if [[ ! "$BOT_TOKEN" =~ ^[0-9]{5,14}:[A-Za-z0-9_-]{20,200}$ ]]; then warn 'قالب توکن تلگرام معتبر نیست؛ نصب پنل حفظ شد و می‌توانید ربات را بعداً از فرم ثبت کنید.'; exit 0; fi
  OWNER_ID=''
  ask OWNER_ID 'شناسهٔ عددی تلگرام مالک (۵ تا ۱۶ رقم)'
  if [[ ! "$OWNER_ID" =~ ^[0-9]{5,16}$ ]]; then warn 'شناسهٔ مالک نامعتبر است؛ پنل حفظ شد و ربات را می‌توان بعداً ثبت کرد.'; exit 0; fi
  OWNER_NAME=''
  ask OWNER_NAME 'نام مالک'
  [[ -n "$OWNER_NAME" && ${#OWNER_NAME} -le 120 ]] || fail 'نام مالک خالی یا بیش از حد طولانی است.'
  OWNER_USERNAME=''
  ask OWNER_USERNAME 'نام کاربری تلگرام (اختیاری، بدون @)' ''
  if [[ -n "$OWNER_USERNAME" && ! "$OWNER_USERNAME" =~ ^@?[A-Za-z0-9_]{5,64}$ ]]; then fail 'نام کاربری تلگرام معتبر نیست.'; fi
  REPLACE_WEBHOOK=0
  if confirm 'اگر این ربات وب‌هوک فعالی داشته باشد، اجازهٔ جایگزینی آن را می‌دهی؟' 'n'; then REPLACE_WEBHOOK=1; fi
  COOKIE_FILE="$TMP_ROOT/telegram-register.cookies"
  CSRF_FILE="$TMP_ROOT/telegram-register-csrf.json"
  REGISTER_FILE="$TMP_ROOT/telegram-register-result.json"
  API_ROOT="https://$DOMAIN/api/index.php"
  if ! curl --silent --show-error --fail --max-time 30 --resolve "$DOMAIN:443:127.0.0.1" --cookie-jar "$COOKIE_FILE" "$API_ROOT?action=public-csrf" -o "$CSRF_FILE"; then
    warn 'CSRF دریافت نشد؛ توکن ذخیره نشد. از https://دامنه/connect.html برای ثبت بعدی استفاده کن.'
  else
    CSRF_TOKEN="$("$PHP_BIN" -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["data"]["csrf_token"]??"";' "$CSRF_FILE")"
    if [[ -z "$CSRF_TOKEN" ]]; then
      warn 'پاسخ امنیتی API معتبر نبود؛ از فرم عمومی ثبت ربات استفاده کن.'
    else
      JSON_BODY="$(BOT_TOKEN="$BOT_TOKEN" OWNER_ID="$OWNER_ID" OWNER_NAME="$OWNER_NAME" OWNER_USERNAME="$OWNER_USERNAME" REPLACE_WEBHOOK="$REPLACE_WEBHOOK" "$PHP_BIN" -r '$d=["telegram_id"=>getenv("OWNER_ID"),"full_name"=>getenv("OWNER_NAME"),"username"=>getenv("OWNER_USERNAME"),"bot_token"=>getenv("BOT_TOKEN"),"allow_webhook_replace"=>getenv("REPLACE_WEBHOOK")==="1","website"=>""]; echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);')"
      HTTP_CODE="$(printf '%s' "$JSON_BODY" | curl --silent --show-error --max-time 120 --resolve "$DOMAIN:443:127.0.0.1" --cookie "$COOKIE_FILE" --cookie-jar "$COOKIE_FILE" --header 'Content-Type: application/json' --header "X-CSRF-Token: $CSRF_TOKEN" --data-binary @- --output "$REGISTER_FILE" --write-out '%{http_code}' "$API_ROOT?action=public-register-bot" || true)"
      REGISTRATION_OK="$("$PHP_BIN" -r '$d=json_decode(file_get_contents($argv[1]),true); echo !empty($d["ok"])?"1":"0";' "$REGISTER_FILE" 2>/dev/null || printf '0')"
      if [[ "$HTTP_CODE" =~ ^2[0-9][0-9]$ && "$REGISTRATION_OK" == '1' ]]; then
        REGISTERED_USERNAME="$("$PHP_BIN" -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["data"]["username"]??"";' "$REGISTER_FILE")"
        printf 'ربات @%s ثبت شد. در تلگرام /start و سپس /verify را انجام بده.\n' "${REGISTERED_USERNAME:-ربات}"
      else
        REGISTER_ERROR="$("$PHP_BIN" -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["error"]??"پاسخ معتبر دریافت نشد";' "$REGISTER_FILE" 2>/dev/null || printf 'پاسخ معتبر دریافت نشد')"
        warn "ثبت ربات کامل نشد (HTTP ${HTTP_CODE:-نامشخص}): $REGISTER_ERROR"
        warn 'پنل نصب شده است؛ بعداً از https://دامنه/connect.html توکن را ثبت کن.'
      fi
    fi
  fi
    unset BOT_TOKEN JSON_BODY
  fi
else
  warn 'ثبت ربات از ترمینال رد شد چون آزمون health موفق نبود؛ پس از رفع مشکل از فرم امن وب استفاده کن.'
fi

unset DB_APP_PASSWORD ADMIN_PASSWORD
printf '\n%s\n' 'تمام شد. برای راه‌اندازی وب‌هوک، مالک باید در ربات خودش /start و سپس /verify را بفرستد.'
printf '%s\n' 'کلید encryption_key فایل config.php را در بکاپ امن نگه دار؛ آن را گم یا عوض نکن.'
