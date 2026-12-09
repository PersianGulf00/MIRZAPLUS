<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('UTC');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, private');

function builder_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $path = dirname(__DIR__) . '/config.php';
    if (!is_file($path)) {
        throw new RuntimeException('Application configuration is missing.');
    }
    $loaded = require $path;
    if (!is_array($loaded) || empty($loaded['db']['dsn']) || empty($loaded['encryption_key'])) {
        throw new RuntimeException('Application configuration is invalid.');
    }
    $key = (string) $loaded['encryption_key'];
    if (!preg_match('/^[a-f0-9]{64}$/i', $key)) {
        throw new RuntimeException('Encryption key must be 64 hexadecimal characters.');
    }
    $config = $loaded;
    return $config;
}

function builder_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = builder_config()['db'];
    $pdo = new PDO((string) $db['dsn'], (string) ($db['username'] ?? ''), (string) ($db['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function builder_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $config = builder_config();
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
    session_name((string) ($config['session_name'] ?? 'MIRZAPLUS_BUILDER'));
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function builder_json(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function builder_ok(mixed $data = []): never
{
    builder_json(['ok' => true, 'data' => $data]);
}

function builder_error(string $message, int $status = 400): never
{
    builder_json(['ok' => false, 'error' => $message], $status);
}

function builder_read_json(): array
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > 65536) {
        builder_error('درخواست بیش از اندازه بزرگ است.', 413);
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        builder_error('بدنهٔ درخواست معتبر نیست.');
    }
    return $decoded;
}

function builder_require_admin(): array
{
    if (empty($_SESSION['admin_id']) || !is_int($_SESSION['admin_id'])) {
        builder_error('برای ادامه وارد پنل شوید.', 401);
    }
    $stmt = builder_pdo()->prepare('SELECT id, username FROM admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin) {
        $_SESSION = [];
        session_regenerate_id(true);
        builder_error('نشست معتبر نیست؛ دوباره وارد شوید.', 401);
    }
    return $admin;
}

function builder_require_csrf(): void
{
    $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    if ($provided === '' || $stored === '' || !hash_equals($stored, $provided)) {
        builder_error('درخواست امنیتی معتبر نیست؛ صفحه را تازه‌سازی کنید.', 419);
    }
}

function builder_encrypt(string $plain): string
{
    $key = hex2bin((string) builder_config()['encryption_key']);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Encryption key is invalid.');
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'MIRZA_PLUS_BUILDER', 16);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed.');
    }
    return 'enc:' . base64_encode($iv . $tag . $cipher);
}

function builder_decrypt(string $encoded): string
{
    if (!str_starts_with($encoded, 'enc:')) {
        return $encoded;
    }
    $data = base64_decode(substr($encoded, 4), true);
    if ($data === false || strlen($data) < 29) {
        throw new RuntimeException('Encrypted value is invalid.');
    }
    $key = hex2bin((string) builder_config()['encryption_key']);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Encryption key is invalid.');
    }
    $iv = substr($data, 0, 12);
    $tag = substr($data, 12, 16);
    $cipher = substr($data, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'MIRZA_PLUS_BUILDER');
    if ($plain === false) {
        throw new RuntimeException('Encrypted value cannot be decrypted.');
    }
    return $plain;
}

function builder_currency(mixed $currency): string
{
    $currency = strtoupper(trim((string) $currency));
    $allowed = ['EUR', 'USD', 'GBP', 'IRR', 'IRT'];
    return in_array($currency, $allowed, true) ? $currency : '';
}

function builder_minor(mixed $amount, string $currency): ?int
{
    if (!is_string($amount) && !is_numeric($amount)) {
        return null;
    }
    $raw = trim((string) $amount);
    $fractional = in_array($currency, ['EUR', 'USD', 'GBP'], true);
    if ($fractional ? !preg_match('/^\d+(?:\.\d{1,2})?$/', $raw) : !preg_match('/^\d+$/', $raw)) {
        return null;
    }
    [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
    $whole = ltrim($whole, '0');
    $whole = $whole === '' ? '0' : $whole;
    $minorString = $whole . ($fractional ? str_pad($fraction, 2, '0') : '');
    $minorString = ltrim($minorString, '0');
    $minorString = $minorString === '' ? '0' : $minorString;
    if (strlen($minorString) > strlen((string) PHP_INT_MAX) || (strlen($minorString) === strlen((string) PHP_INT_MAX) && strcmp($minorString, (string) PHP_INT_MAX) > 0)) {
        return null;
    }
    return (int) $minorString;
}

function builder_audit(?int $adminId, string $action, string $entityType = '', string $entityId = '', array $details = []): void
{
    try {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ipHash = $ip !== '' ? hash_hmac('sha256', $ip, hex2bin((string) builder_config()['encryption_key'])) : null;
        $stmt = builder_pdo()->prepare('INSERT INTO audit_logs (admin_id, action, entity_type, entity_id, details_json, ip_hash) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $adminId,
            substr($action, 0, 80),
            substr($entityType, 0, 40),
            substr($entityId, 0, 80),
            $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            $ipHash,
        ]);
    } catch (Throwable $e) {
        error_log('[mirza-builder:audit] ' . $e->getMessage());
    }
}

function builder_set_setting(string $key, string $value): void
{
    $stmt = builder_pdo()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

function builder_get_settings(): array
{
    $stmt = builder_pdo()->query('SELECT setting_key, setting_value FROM settings');
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $value = (string) $row['setting_value'];
        $settings[(string) $row['setting_key']] = builder_decrypt($value);
    }
    return $settings;
}

function builder_public_id(string $prefix): string
{
    return $prefix . '-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
}

function builder_telegram_request(string $token, string $method, array $payload = []): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('افزونهٔ PHP cURL روی سرور نصب نیست.');
    }
    $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
    $form = [];
    foreach ($payload as $key => $value) {
        $form[$key] = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $value;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($form),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if (!is_string($raw) || $raw === '' || $status < 200 || $status >= 300) {
        throw new RuntimeException('ارتباط با Telegram Bot API ناموفق بود.' . ($error !== '' ? ' لطفاً اتصال HTTPS سرور را بررسی کنید.' : ''));
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || empty($decoded['ok'])) {
        $description = is_array($decoded) ? (string) ($decoded['description'] ?? '') : '';
        throw new RuntimeException($description !== '' ? 'Telegram: ' . mb_substr($description, 0, 180) : 'پاسخ Telegram Bot API معتبر نیست.');
    }
    return $decoded['result'] ?? [];
}

function builder_request_method(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function builder_normalize_username(mixed $value): string
{
    $username = ltrim(trim((string) $value), '@');
    if ($username === '') {
        return '';
    }
    if (!preg_match('/^[A-Za-z0-9_]{5,64}$/', $username)) {
        return '';
    }
    return $username;
}
