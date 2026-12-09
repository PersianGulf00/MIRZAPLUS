<?php

declare(strict_types=1);

$action = (string) ($_GET['action'] ?? '');
$configFile = dirname(__DIR__, 2) . '/config.php';
if ($action === 'health' && !is_file($configFile)) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode(['ok' => true, 'data' => ['installed' => false]], JSON_UNESCAPED_UNICODE);
    exit;
}
require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

try {
    builder_start_session();
    $pdo = builder_pdo();
} catch (Throwable $e) {
    error_log('[mirza-builder:bootstrap] ' . $e->getMessage());
    builder_error('اتصال پایگاه‌داده برقرار نشد. تنظیمات نصب را بررسی کنید.', 503);
}

$method = builder_request_method();
$body = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? builder_read_json() : [];

function api_currency(mixed $value): string
{
    $currency = builder_currency($value);
    if ($currency === '') {
        builder_error('واحد پول پشتیبانی نمی‌شود.');
    }
    return $currency;
}

function api_default_currency(): string
{
    return builder_currency(builder_get_settings()['currency'] ?? 'EUR') ?: 'EUR';
}

function api_positive_id(mixed $value, string $message = 'شناسه معتبر نیست.'): int
{
    if (!is_numeric($value) || (string) (int) $value !== (string) $value || (int) $value < 1) {
        builder_error($message);
    }
    return (int) $value;
}

function api_product_data(array $data): array
{
    $name = trim((string) ($data['name'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $slug = strtolower(trim((string) ($data['slug'] ?? '')));
    if ($name === '' || mb_strlen($name) > 80) {
        builder_error('نام محصول باید بین ۱ تا ۸۰ نویسه باشد.');
    }
    if (mb_strlen($description) > 600) {
        builder_error('توضیحات محصول بیش از حد طولانی است.');
    }
    if ($slug === '') {
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: 'product'));
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'product-' . bin2hex(random_bytes(3));
        }
    }
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,79}$/', $slug)) {
        builder_error('کد محصول فقط می‌تواند شامل حروف لاتین، عدد، خط تیره و زیرخط باشد.');
    }
    $currency = api_currency($data['currency'] ?? api_default_currency());
    $baseCurrency = api_default_currency();
    if ($currency !== $baseCurrency) {
        builder_error('همهٔ محصولات باید از واحد پول اصلی کیف پول استفاده کنند.');
    }
    $price = $data['price_minor'] ?? null;
    if (!is_numeric($price) || (string) (int) $price !== (string) $price || (int) $price < 0 || (int) $price > 9000000000000000) {
        builder_error('قیمت محصول معتبر نیست.');
    }
    $duration = $data['duration_days'] ?? null;
    if (!is_numeric($duration) || (string) (int) $duration !== (string) $duration || (int) $duration < 1 || (int) $duration > 3650) {
        builder_error('مدت محصول باید بین ۱ تا ۳۶۵۰ روز باشد.');
    }
    $active = !empty($data['is_active']) && (int) $data['price_minor'] > 0 ? 1 : 0;
    return [$slug, $name, $description, (int) $price, $currency, (int) $duration, $active];
}

function api_customer_id(mixed $value): int
{
    return api_positive_id($value, 'مشتری انتخاب‌شده معتبر نیست.');
}

function api_install_webhook(int $botId, string $token, string $secret): void
{
    $config = builder_config();
    $baseUrl = rtrim((string) ($config['app']['url'] ?? ''), '/');
    $parts = parse_url($baseUrl);
    if (!$parts || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host'])) {
        throw new RuntimeException('برای نصب وب‌هوک، آدرس دامنهٔ HTTPS را در config.php تنظیم کنید.');
    }
    $path = rtrim((string) ($parts['path'] ?? ''), '/');
    $origin = strtolower((string) $parts['scheme']) . '://' . (string) $parts['host'] . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
    $url = $origin . $path . '/bot-hook.php?bot=' . $botId;
    builder_telegram_request($token, 'setWebhook', [
        'url' => $url,
        'secret_token' => $secret,
        'allowed_updates' => ['message', 'callback_query'],
    ]);
}

function api_get_product_rows(PDO $pdo): array
{
    $rows = $pdo->query('SELECT id, slug, name, description, price_minor, currency, duration_days, is_active, created_at, updated_at FROM products ORDER BY id ASC')->fetchAll();
    return array_map(static function (array $row): array {
        $row['id'] = (int) $row['id'];
        $row['price_minor'] = (int) $row['price_minor'];
        $row['duration_days'] = (int) $row['duration_days'];
        $row['is_active'] = (int) $row['is_active'];
        return $row;
    }, $rows);
}

function api_rate_limit(PDO $pdo, string $actionName, string $scope, int $limit, int $windowMinutes): void
{
    $scopeHash = hash_hmac('sha256', $scope, hex2bin((string) builder_config()['encryption_key']));
    $sql = 'SELECT COUNT(*) FROM public_rate_limits WHERE scope_hash = ? AND action = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL ' . max(1, min(1440, $windowMinutes)) . ' MINUTE)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$scopeHash, $actionName]);
    if ((int) $stmt->fetchColumn() >= $limit) {
        builder_error('تعداد درخواست‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.', 429);
    }
    $insert = $pdo->prepare('INSERT INTO public_rate_limits (scope_hash, action) VALUES (?, ?)');
    $insert->execute([$scopeHash, $actionName]);
    $pdo->exec('DELETE FROM public_rate_limits WHERE created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)');
}

function api_create_bot(PDO $pdo, array $body, ?int $adminId): array
{
    $telegramId = trim((string) ($body['telegram_id'] ?? ''));
    $fullName = trim((string) ($body['full_name'] ?? ''));
    $username = builder_normalize_username($body['username'] ?? '');
    $token = trim((string) ($body['bot_token'] ?? ''));
    if (!preg_match('/^\\d{5,16}$/', $telegramId) || $fullName === '' || mb_strlen($fullName) > 120) {
        builder_error('شناسهٔ عددی تلگرام یا نام مالک معتبر نیست.');
    }
    if (!preg_match('/^\\d{5,14}:[A-Za-z0-9_-]{20,200}$/', $token)) {
        builder_error('ساختار توکن ربات معتبر نیست.');
    }
    $tokenHash = hash('sha256', $token);
    $dupe = $pdo->prepare('SELECT id FROM bots WHERE token_hash = ? LIMIT 1');
    $dupe->execute([$tokenHash]);
    if ($dupe->fetchColumn()) builder_error('این توکن قبلاً در پلتفرم ثبت شده است.', 409);
    try {
        $me = builder_telegram_request($token, 'getMe');
        $webhookInfo = builder_telegram_request($token, 'getWebhookInfo');
    } catch (Throwable $e) {
        builder_error($e->getMessage(), 422);
    }
    $botUsername = (string) ($me['username'] ?? '');
    if ($botUsername === '' || !preg_match('/^[A-Za-z0-9_]{5,64}$/', $botUsername)) {
        builder_error('Telegram اطلاعات این ربات را تأیید نکرد.');
    }
    if (!empty($webhookInfo['url']) && empty($body['allow_webhook_replace'])) {
        builder_error('این توکن در حال حاضر وب‌هوک فعال دارد؛ برای جلوگیری از قطع ربات قبلی، وب‌هوک را بررسی کنید یا جایگزینی آن را صریحاً تأیید کنید.', 409);
    }
    $verificationCode = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
    $webhookSecret = bin2hex(random_bytes(32));
    try {
        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT id FROM customers WHERE telegram_id = ? FOR UPDATE');
        $find->execute([$telegramId]);
        $customerId = $find->fetchColumn();
        if ($customerId) {
            $customerId = (int) $customerId;
            $updateCustomer = $pdo->prepare('UPDATE customers SET full_name = ?, username = COALESCE(?, username) WHERE id = ?');
            $updateCustomer->execute([$fullName, $username !== '' ? $username : null, $customerId]);
            $pdo->prepare('INSERT IGNORE INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        } else {
            $insertCustomer = $pdo->prepare('INSERT INTO customers (telegram_id, username, full_name) VALUES (?, ?, ?)');
            $insertCustomer->execute([$telegramId, $username !== '' ? $username : null, $fullName]);
            $customerId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        }
        $displayName = trim((string) ($me['first_name'] ?? ''));
        $stmt = $pdo->prepare("INSERT INTO bots (customer_id, bot_username, display_name, token_ciphertext, token_hash, verification_code, webhook_secret, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_verification')");
        $stmt->execute([$customerId, $botUsername, $displayName, builder_encrypt($token), $tokenHash, $verificationCode, $webhookSecret]);
        $botId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ((string) $e->getCode() === '23000') builder_error('این توکن یا شناسه قبلاً ثبت شده است.', 409);
        throw $e;
    }
    try {
        api_install_webhook($botId, $token, $webhookSecret);
    } catch (Throwable $e) {
        $safeMessage = mb_substr($e->getMessage(), 0, 480);
        $pdo->prepare("UPDATE bots SET status = 'failed', last_error = ? WHERE id = ?")->execute([$safeMessage, $botId]);
        error_log('[mirza-builder:webhook] bot=' . $botId . ' ' . $safeMessage);
        if ($adminId !== null) builder_audit($adminId, 'bot.webhook_failed', 'bot', (string) $botId, ['reason' => $safeMessage]);
        builder_error('ربات ثبت شد اما وب‌هوک فعال نشد. دامنهٔ HTTPS و دسترسی سرور به Telegram را بررسی کنید؛ توکن در پنل ذخیره شده است.', 502);
    }
    builder_audit($adminId, $adminId === null ? 'bot.public_register' : 'bot.create', 'bot', (string) $botId, ['customer_id' => $customerId, 'username' => $botUsername]);
    return ['id' => $botId, 'username' => $botUsername, 'status' => 'pending_verification'];
}

if ($action === 'health' && $method === 'GET') {
    try {
        $pdo->query('SELECT 1')->fetchColumn();
        $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        builder_ok(['installed' => true, 'setup_complete' => $adminCount > 0, 'app_name' => (string) (builder_config()['app']['name'] ?? 'MIRZA PLUS')]);
    } catch (Throwable $e) {
        error_log('[mirza-builder:health] ' . $e->getMessage());
        builder_error('پایگاه‌داده هنوز آماده‌سازی نشده است.', 503);
    }
}

if ($action === 'csrf' && $method === 'GET') {
    builder_ok(['csrf_token' => (string) $_SESSION['csrf_token']]);
}

if ($action === 'session' && $method === 'GET') {
    $admin = null;
    if (!empty($_SESSION['admin_id'])) {
        $stmt = $pdo->prepare('SELECT id, username FROM admin_users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
        if ($admin) {
            $admin['id'] = (int) $admin['id'];
        } else {
            unset($_SESSION['admin_id']);
        }
    }
    builder_ok(['admin' => $admin, 'csrf_token' => (string) $_SESSION['csrf_token']]);
}

if ($action === 'login' && $method === 'POST') {
    builder_require_csrf();
    api_rate_limit($pdo, 'admin-login', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 10, 15);
    $now = time();
    $attempts = array_filter((array) ($_SESSION['login_attempts'] ?? []), static fn ($time): bool => is_numeric($time) && (int) $time > $now - 600);
    if (count($attempts) >= 8) {
        builder_error('تعداد تلاش‌ها زیاد است؛ چند دقیقه دیگر تلاش کنید.', 429);
    }
    $username = trim((string) ($body['username'] ?? ''));
    $password = (string) ($body['password'] ?? '');
    if ($username === '' || $password === '' || mb_strlen($username) > 80 || mb_strlen($password) > 200) {
        builder_error('نام کاربری یا رمز عبور نادرست است.', 401);
    }
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($password, (string) $admin['password_hash'])) {
        $attempts[] = $now;
        $_SESSION['login_attempts'] = array_values($attempts);
        usleep(250000);
        builder_error('نام کاربری یا رمز عبور نادرست است.', 401);
    }
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['login_attempts'] = [];
    $pdo->prepare('UPDATE admin_users SET last_login_at = UTC_TIMESTAMP() WHERE id = ?')->execute([(int) $admin['id']]);
    builder_audit((int) $admin['id'], 'admin.login', 'admin', (string) $admin['id']);
    builder_ok(['admin' => ['id' => (int) $admin['id'], 'username' => (string) $admin['username']], 'csrf_token' => (string) $_SESSION['csrf_token']]);
}

if ($action === 'public-csrf' && $method === 'GET') {
    builder_ok(['csrf_token' => (string) $_SESSION['csrf_token']]);
}

if ($action === 'public-register-bot' && $method === 'POST') {
    builder_require_csrf();
    if (trim((string) ($body['website'] ?? '')) !== '') {
        builder_ok(['accepted' => true]);
    }
    $telegramId = trim((string) ($body['telegram_id'] ?? ''));
    if (!preg_match('/^\\d{5,16}$/', $telegramId)) {
        builder_error('شناسهٔ عددی تلگرام معتبر نیست.');
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    api_rate_limit($pdo, 'public-bot-ip', $ip, 5, 60);
    api_rate_limit($pdo, 'public-bot-owner', 'telegram:' . $telegramId, 3, 1440);
    $registered = api_create_bot($pdo, $body, null);
    builder_ok(['username' => $registered['username'], 'status' => $registered['status'], 'next' => 'ربات را در تلگرام باز کنید و /start بفرستید.']);
}

$admin = builder_require_admin();
if ($method !== 'GET') {
    builder_require_csrf();
}

if ($action === 'logout' && $method === 'POST') {
    builder_audit((int) $admin['id'], 'admin.logout', 'admin', (string) $admin['id']);
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
    builder_ok(['logged_out' => true]);
}

if ($action === 'products' && $method === 'GET') {
    builder_ok(['items' => api_get_product_rows($pdo)]);
}
if ($action === 'products' && $method === 'POST') {
    [$slug, $name, $description, $price, $currency, $duration, $active] = api_product_data($body);
    try {
        $stmt = $pdo->prepare('INSERT INTO products (slug, name, description, price_minor, currency, duration_days, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$slug, $name, $description, $price, $currency, $duration, $active]);
        $productId = (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            builder_error('کد محصول تکراری است.', 409);
        }
        throw $e;
    }
    builder_audit((int) $admin['id'], 'product.create', 'product', (string) $productId, ['slug' => $slug, 'name' => $name]);
    builder_ok(['id' => $productId]);
}
if ($action === 'product' && $method === 'PUT') {
    $productId = api_positive_id($_GET['id'] ?? null);
    [$slug, $name, $description, $price, $currency, $duration, $active] = api_product_data($body);
    $stmt = $pdo->prepare('UPDATE products SET slug = ?, name = ?, description = ?, price_minor = ?, currency = ?, duration_days = ?, is_active = ? WHERE id = ?');
    try {
        $stmt->execute([$slug, $name, $description, $price, $currency, $duration, $active, $productId]);
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            builder_error('کد محصول تکراری است.', 409);
        }
        throw $e;
    }
    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare('SELECT id FROM products WHERE id = ?'); $check->execute([$productId]);
        if (!$check->fetchColumn()) builder_error('محصول پیدا نشد.', 404);
    }
    builder_audit((int) $admin['id'], 'product.update', 'product', (string) $productId, ['slug' => $slug, 'name' => $name]);
    builder_ok(['id' => $productId]);
}

if ($action === 'customers' && $method === 'GET') {
    $stmt = $pdo->query("SELECT c.id, c.telegram_id, c.username, c.full_name, c.status, c.created_at,
        COALESCE(w.balance_minor, 0) AS wallet_minor,
        (SELECT COUNT(*) FROM bots b WHERE b.customer_id = c.id) AS bot_count
        FROM customers c LEFT JOIN wallets w ON w.customer_id = c.id ORDER BY c.created_at DESC LIMIT 500");
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['id'] = (int) $item['id']; $item['telegram_id'] = (string) $item['telegram_id'];
        $item['wallet_minor'] = (int) $item['wallet_minor']; $item['bot_count'] = (int) $item['bot_count'];
    }
    unset($item);
    builder_ok(['items' => $items]);
}
if ($action === 'customers' && $method === 'POST') {
    $telegramId = trim((string) ($body['telegram_id'] ?? ''));
    $fullName = trim((string) ($body['full_name'] ?? ''));
    $username = builder_normalize_username($body['username'] ?? '');
    if (!preg_match('/^\d{5,16}$/', $telegramId) || $fullName === '' || mb_strlen($fullName) > 120) {
        builder_error('شناسهٔ عددی تلگرام یا نام مشتری معتبر نیست.');
    }
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO customers (telegram_id, username, full_name) VALUES (?, ?, ?)');
        $stmt->execute([$telegramId, $username !== '' ? $username : null, $fullName]);
        $customerId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ((string) $e->getCode() === '23000') builder_error('این شناسهٔ تلگرام قبلاً ثبت شده است.', 409);
        throw $e;
    }
    builder_audit((int) $admin['id'], 'customer.create', 'customer', (string) $customerId, ['telegram_id' => $telegramId]);
    builder_ok(['id' => $customerId]);
}

if ($action === 'bots' && $method === 'GET') {
    $stmt = $pdo->query("SELECT b.id, b.customer_id, b.product_id, b.bot_username AS username, b.display_name,
        b.is_verified AS verified, b.status, b.expires_at, b.created_at, b.last_error,
        c.telegram_id, c.full_name AS customer_name, p.name AS product_name,
        CASE WHEN b.status = 'active' AND b.expires_at IS NOT NULL AND b.expires_at <= UTC_TIMESTAMP() THEN 'expired' ELSE b.status END AS effective_status
        FROM bots b JOIN customers c ON c.id = b.customer_id LEFT JOIN products p ON p.id = b.product_id
        ORDER BY b.created_at DESC LIMIT 500");
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['id'] = (int) $item['id']; $item['customer_id'] = (int) $item['customer_id'];
        $item['verified'] = (int) $item['verified']; $item['telegram_id'] = (string) $item['telegram_id'];
        $item['status'] = (string) $item['effective_status']; unset($item['effective_status']);
    }
    unset($item);
    builder_ok(['items' => $items]);
}
if ($action === 'bots' && $method === 'POST') {
    $registered = api_create_bot($pdo, $body, (int) $admin['id']);
    builder_ok($registered);
}

if ($action === 'bot-status' && $method === 'POST') {
    $botId = api_positive_id($_GET['id'] ?? null);
    $status = (string) ($body['status'] ?? '');
    if (!in_array($status, ['active', 'suspended'], true)) builder_error('وضعیت انتخاب‌شده معتبر نیست.');
    $stmt = $pdo->prepare('SELECT is_verified, expires_at, status FROM bots WHERE id = ?');
    $stmt->execute([$botId]); $bot = $stmt->fetch();
    if (!$bot) builder_error('ربات پیدا نشد.', 404);
    if ($status === 'active' && (!(int) $bot['is_verified'] || empty($bot['expires_at']) || strtotime((string) $bot['expires_at']) <= time())) {
        builder_error('برای فعال‌سازی، مالک باید تأیید شده و اشتراک معتبر داشته باشد.', 409);
    }
    $pdo->prepare('UPDATE bots SET status = ? WHERE id = ?')->execute([$status, $botId]);
    builder_audit((int) $admin['id'], 'bot.status', 'bot', (string) $botId, ['status' => $status]);
    builder_ok(['status' => $status]);
}

if ($action === 'customers' && $method !== 'GET') builder_error('روش درخواست مجاز نیست.', 405);

if ($action === 'payments' && $method === 'GET') {
    $stmt = $pdo->query("SELECT p.id, p.public_id, p.customer_id, c.telegram_id, c.full_name AS customer_name, c.username,
        p.amount_minor, p.currency, p.method, p.reference, p.note, p.status, p.reviewed_at, p.created_at
        FROM payments p JOIN customers c ON c.id = p.customer_id ORDER BY p.created_at DESC LIMIT 500");
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['id'] = (string) $item['public_id']; unset($item['public_id']);
        $item['customer_id'] = (int) $item['customer_id']; $item['amount_minor'] = (int) $item['amount_minor'];
        $item['telegram_id'] = (string) $item['telegram_id'];
    }
    unset($item);
    builder_ok(['items' => $items]);
}
if ($action === 'payments' && $method === 'POST') {
    $customerId = api_customer_id($body['customer_id'] ?? null);
    $amount = $body['amount_minor'] ?? null;
    if (!is_numeric($amount) || (string) (int) $amount !== (string) $amount || (int) $amount <= 0 || (int) $amount > 9000000000000000) {
        builder_error('مبلغ پرداخت باید بزرگ‌تر از صفر باشد.');
    }
    $currency = api_currency($body['currency'] ?? api_default_currency());
    if ($currency !== api_default_currency()) builder_error('واحد پول پرداخت باید با واحد پول پایهٔ کیف پول یکی باشد.');
    $methodName = (string) ($body['method'] ?? 'wise');
    if (!in_array($methodName, ['wise', 'manual', 'card', 'wallet'], true)) builder_error('روش پرداخت معتبر نیست.');
    $reference = trim((string) ($body['reference'] ?? ''));
    $note = trim((string) ($body['note'] ?? ''));
    if (mb_strlen($reference) > 120 || mb_strlen($note) > 500) builder_error('مرجع یا یادداشت بیش از حد طولانی است.');
    $customerCheck = $pdo->prepare('SELECT id FROM customers WHERE id = ?'); $customerCheck->execute([$customerId]);
    if (!$customerCheck->fetchColumn()) builder_error('مشتری پیدا نشد.', 404);
    $publicId = builder_public_id('MP');
    $stmt = $pdo->prepare("INSERT INTO payments (public_id, customer_id, amount_minor, currency, method, reference, note, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$publicId, $customerId, (int) $amount, $currency, $methodName, $reference, $note]);
    $paymentId = (int) $pdo->lastInsertId();
    builder_audit((int) $admin['id'], 'payment.create', 'payment', $publicId, ['amount_minor' => (int) $amount, 'customer_id' => $customerId]);
    builder_ok(['id' => $publicId, 'payment_id' => $paymentId]);
}

if ($action === 'payment-review' && $method === 'POST') {
    $publicId = trim((string) ($_GET['id'] ?? ''));
    if (!preg_match('/^MP-[A-Z0-9]{8,12}$/', $publicId)) builder_error('شناسهٔ پرداخت معتبر نیست.');
    $newStatus = (string) ($body['status'] ?? '');
    if (!in_array($newStatus, ['approved', 'rejected'], true)) builder_error('وضعیت پرداخت معتبر نیست.');
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, customer_id, amount_minor, currency, status FROM payments WHERE public_id = ? FOR UPDATE');
        $stmt->execute([$publicId]); $payment = $stmt->fetch();
        if (!$payment) { $pdo->rollBack(); builder_error('پرداخت پیدا نشد.', 404); }
        if ($payment['status'] !== 'pending') { $pdo->rollBack(); builder_error('این پرداخت قبلاً بررسی شده است.', 409); }
        $paymentDbId = (int) $payment['id'];
        $customerId = (int) $payment['customer_id'];
        $amount = (int) $payment['amount_minor'];
        $pdo->prepare('UPDATE payments SET status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$newStatus, (int) $admin['id'], $paymentDbId]);
        if ($newStatus === 'approved') {
            $pdo->prepare('INSERT IGNORE INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
            $pdo->prepare('SELECT customer_id FROM wallets WHERE customer_id = ? FOR UPDATE')->execute([$customerId]);
            $pdo->prepare('UPDATE wallets SET balance_minor = balance_minor + ? WHERE customer_id = ?')->execute([$amount, $customerId]);
            $balanceStmt = $pdo->prepare('SELECT balance_minor FROM wallets WHERE customer_id = ?');
            $balanceStmt->execute([$customerId]); $balanceAfter = (int) $balanceStmt->fetchColumn();
            $ledger = $pdo->prepare("INSERT INTO wallet_transactions (customer_id, payment_id, amount_minor, balance_after, currency, kind, description, reference_key, created_by) VALUES (?, ?, ?, ?, ?, 'payment', ?, ?, ?)");
            $ledger->execute([$customerId, $paymentDbId, $amount, $balanceAfter, (string) $payment['currency'], 'شارژ کیف پول · ' . $publicId, 'payment:' . $paymentDbId, (int) $admin['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && str_contains($e->getMessage(), 'Duplicate')) builder_error('اعتبار کیف پول برای این پرداخت قبلاً ثبت شده است.', 409);
        throw $e;
    }
    builder_audit((int) $admin['id'], 'payment.review', 'payment', $publicId, ['status' => $newStatus]);
    builder_ok(['status' => $newStatus]);
}

if ($action === 'wallet-adjust' && $method === 'POST') {
    $customerId = api_customer_id($body['customer_id'] ?? null);
    $amount = $body['amount_minor'] ?? null;
    if (!is_numeric($amount) || (string) (int) $amount !== (string) $amount || (int) $amount === 0 || abs((int) $amount) > 9000000000000000) {
        builder_error('مبلغ تراکنش معتبر نیست.');
    }
    $description = trim((string) ($body['description'] ?? ''));
    if ($description === '' || mb_strlen($description) > 250) builder_error('دلیل تغییر موجودی را وارد کنید.');
    $currency = api_currency($body['currency'] ?? api_default_currency());
    if ($currency !== api_default_currency()) builder_error('واحد پول تراکنش باید با واحد پول پایهٔ کیف پول یکی باشد.');
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT IGNORE INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        $lock = $pdo->prepare('SELECT balance_minor FROM wallets WHERE customer_id = ? FOR UPDATE');
        $lock->execute([$customerId]); $current = $lock->fetchColumn();
        if ($current === false) { $pdo->rollBack(); builder_error('کیف پول مشتری پیدا نشد.', 404); }
        $signed = (int) $amount;
        if ((int) $current + $signed < 0) { $pdo->rollBack(); builder_error('موجودی کیف پول برای این کاهش کافی نیست.', 409); }
        $pdo->prepare('UPDATE wallets SET balance_minor = balance_minor + ? WHERE customer_id = ?')->execute([$signed, $customerId]);
        $lock->execute([$customerId]); $balanceAfter = (int) $lock->fetchColumn();
        $referenceKey = 'adjust:' . bin2hex(random_bytes(16));
        $kind = $signed > 0 ? 'manual_credit' : 'manual_debit';
        $stmt = $pdo->prepare('INSERT INTO wallet_transactions (customer_id, amount_minor, balance_after, currency, kind, description, reference_key, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$customerId, $signed, $balanceAfter, $currency, $kind, $description, $referenceKey, (int) $admin['id']]);
        $txId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    builder_audit((int) $admin['id'], 'wallet.adjust', 'customer', (string) $customerId, ['amount_minor' => (int) $amount, 'transaction_id' => $txId]);
    builder_ok(['transaction_id' => $txId, 'balance_minor' => $balanceAfter]);
}

if ($action === 'transactions' && $method === 'GET') {
    $stmt = $pdo->query("SELECT t.id, t.customer_id, c.full_name AS customer_name, c.username, c.telegram_id,
        t.amount_minor, t.balance_after, t.currency, t.kind, t.description, t.created_at
        FROM wallet_transactions t JOIN customers c ON c.id = t.customer_id ORDER BY t.created_at DESC, t.id DESC LIMIT 500");
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['id'] = (int) $item['id']; $item['customer_id'] = (int) $item['customer_id'];
        $item['telegram_id'] = (string) $item['telegram_id']; $item['amount_minor'] = (int) $item['amount_minor'];
        $item['balance_after'] = (int) $item['balance_after'];
    }
    unset($item);
    builder_ok(['items' => $items]);
}

if ($action === 'activate-order' && $method === 'POST') {
    $botId = api_positive_id($body['bot_id'] ?? null, 'ربات معتبر نیست.');
    $productId = api_positive_id($body['product_id'] ?? null, 'محصول معتبر نیست.');
    try {
        $pdo->beginTransaction();
        $botStmt = $pdo->prepare('SELECT id, customer_id, is_verified, status, expires_at FROM bots WHERE id = ? FOR UPDATE');
        $botStmt->execute([$botId]); $bot = $botStmt->fetch();
        if (!$bot) { $pdo->rollBack(); builder_error('ربات پیدا نشد.', 404); }
        if (!(int) $bot['is_verified']) { $pdo->rollBack(); builder_error('پیش از خرید، مالکیت ربات باید تأیید شود.', 409); }
        if ($bot['status'] === 'suspended') { $pdo->rollBack(); builder_error('ربات تعلیق شده است؛ ابتدا وضعیت آن را بررسی کنید.', 409); }
        $customerId = (int) $bot['customer_id'];
        $productStmt = $pdo->prepare('SELECT id, name, price_minor, currency, duration_days, is_active FROM products WHERE id = ? FOR UPDATE');
        $productStmt->execute([$productId]); $product = $productStmt->fetch();
        if (!$product || !(int) $product['is_active'] || (int) $product['price_minor'] < 1) { $pdo->rollBack(); builder_error('محصول فعال و قیمت‌گذاری‌شده پیدا نشد.', 409); }
        if ((string) $product['currency'] !== api_default_currency()) { $pdo->rollBack(); builder_error('واحد پول محصول با واحد پول پایهٔ کیف پول منطبق نیست.', 409); }
        $pdo->prepare('INSERT IGNORE INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        $walletStmt = $pdo->prepare('SELECT balance_minor FROM wallets WHERE customer_id = ? FOR UPDATE');
        $walletStmt->execute([$customerId]); $balance = (int) $walletStmt->fetchColumn();
        $price = (int) $product['price_minor'];
        if ($balance < $price) { $pdo->rollBack(); builder_error('موجودی کیف پول برای خرید این اشتراک کافی نیست.', 409); }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $priorExpiry = !empty($bot['expires_at']) ? new DateTimeImmutable((string) $bot['expires_at'], new DateTimeZone('UTC')) : null;
        $start = $priorExpiry && $priorExpiry > $now ? $priorExpiry : $now;
        $days = (int) $product['duration_days'];
        $expiry = $start->modify('+' . $days . ' days');
        $publicOrder = builder_public_id('MO');
        $stmt = $pdo->prepare("INSERT INTO orders (public_id, customer_id, bot_id, product_id, amount_minor, currency, duration_days, starts_at, expires_at, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)");
        $stmt->execute([$publicOrder, $customerId, $botId, $productId, $price, (string) $product['currency'], $days, $start->format('Y-m-d H:i:s'), $expiry->format('Y-m-d H:i:s'), (int) $admin['id']]);
        $orderId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE wallets SET balance_minor = balance_minor - ? WHERE customer_id = ?')->execute([$price, $customerId]);
        $walletStmt->execute([$customerId]); $balanceAfter = (int) $walletStmt->fetchColumn();
        $ledger = $pdo->prepare("INSERT INTO wallet_transactions (customer_id, amount_minor, balance_after, currency, kind, description, reference_key, created_by) VALUES (?, ?, ?, ?, 'order', ?, ?, ?)");
        $ledger->execute([$customerId, -$price, $balanceAfter, (string) $product['currency'], 'اشتراک ' . (string) $product['name'] . ' · ' . $publicOrder, 'order:' . $publicOrder, (int) $admin['id']]);
        $pdo->prepare("UPDATE bots SET product_id = ?, expires_at = ?, status = 'active' WHERE id = ?")->execute([$productId, $expiry->format('Y-m-d H:i:s'), $botId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    builder_audit((int) $admin['id'], 'order.activate', 'order', $publicOrder, ['bot_id' => $botId, 'product_id' => $productId]);
    builder_ok(['order_id' => $publicOrder, 'expires_at' => $expiry->format(DateTimeInterface::ATOM), 'balance_minor' => $balanceAfter]);
}

if ($action === 'settings' && $method === 'GET') {
    $stored = builder_get_settings();
    $defaults = [
        'currency' => 'EUR', 'wise_holder' => '', 'wise_account_reference' => '', 'wise_payment_link' => '', 'wise_instructions' => '',
        'platform_name' => 'MIRZA PLUS', 'support_email' => '',
        'app_url' => rtrim((string) (builder_config()['app']['url'] ?? ''), '/'),
    ];
    builder_ok(['settings' => array_merge($defaults, $stored)]);
}
if ($action === 'settings' && $method === 'PUT') {
    $currency = api_currency($body['currency'] ?? api_default_currency());
    $wiseHolder = trim((string) ($body['wise_holder'] ?? ''));
    $wiseAccount = trim((string) ($body['wise_account_reference'] ?? ''));
    $wiseLink = trim((string) ($body['wise_payment_link'] ?? ''));
    $instructions = trim((string) ($body['wise_instructions'] ?? ''));
    $platformName = trim((string) ($body['platform_name'] ?? 'MIRZA PLUS'));
    $supportEmail = trim((string) ($body['support_email'] ?? ''));
    if (mb_strlen($wiseHolder) > 120 || mb_strlen($wiseAccount) > 160 || mb_strlen($wiseLink) > 500 || mb_strlen($instructions) > 1200 || mb_strlen($platformName) > 80) {
        builder_error('یکی از مقدارهای تنظیمات بیش از حد طولانی است.');
    }
    if ($wiseLink !== '' && (!filter_var($wiseLink, FILTER_VALIDATE_URL) || strtolower((string) parse_url($wiseLink, PHP_URL_SCHEME)) !== 'https')) {
        builder_error('لینک Wise باید یک URL معتبر HTTPS باشد.');
    }
    if ($supportEmail !== '' && (!filter_var($supportEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($supportEmail) > 180)) {
        builder_error('ایمیل پشتیبانی معتبر نیست.');
    }
    if ($platformName === '') $platformName = 'MIRZA PLUS';
    $previousCurrency = builder_currency(builder_get_settings()['currency'] ?? 'EUR') ?: 'EUR';
    if ($currency !== $previousCurrency) {
        $activity = (int) $pdo->query('SELECT (SELECT COUNT(*) FROM wallet_transactions) + (SELECT COUNT(*) FROM payments) + (SELECT COUNT(*) FROM orders)')->fetchColumn();
        if ($activity > 0) {
            builder_error('پس از ثبت اولین پرداخت یا تراکنش، واحد پول برای حفظ دقت دفتر کل قابل تغییر نیست.', 409);
        }
    }
    try {
        $pdo->beginTransaction();
        if ($currency !== $previousCurrency) {
            $pdo->prepare('UPDATE products SET currency = ?')->execute([$currency]);
        }
        foreach ([
            'currency' => $currency,
            'wise_holder' => $wiseHolder,
            'wise_account_reference' => $wiseAccount,
            'wise_payment_link' => $wiseLink,
            'wise_instructions' => $instructions,
            'platform_name' => $platformName,
            'support_email' => $supportEmail,
        ] as $key => $value) {
            $encrypted = in_array($key, ['wise_holder', 'wise_account_reference', 'wise_payment_link', 'wise_instructions'], true) ? builder_encrypt($value) : $value;
            builder_set_setting($key, $encrypted);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    builder_audit((int) $admin['id'], 'settings.update', 'settings', 'payments', ['currency' => $currency]);
    builder_ok(['saved' => true]);
}

builder_error('عملیات پیدا نشد.', 404);
