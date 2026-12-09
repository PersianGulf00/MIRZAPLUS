<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function hook_reply(int $status = 200): never
{
    http_response_code($status);
    echo '{"ok":true}';
    exit;
}

function hook_send(string $token, string $chatId, string $text): void
{
    builder_telegram_request($token, 'sendMessage', [
        'chat_id' => $chatId,
        'text' => $text,
        'disable_web_page_preview' => 'true',
    ]);
}

function hook_process_purchase(PDO $pdo, array $bot, string $token, string $chatId, string $slug, string $updateId): string
{
    $referenceKey = 'botbuy:' . (int) $bot['id'] . ':' . $updateId;
    try {
        $pdo->beginTransaction();
        $dupe = $pdo->prepare('SELECT id FROM wallet_transactions WHERE reference_key = ? LIMIT 1');
        $dupe->execute([$referenceKey]);
        if ($dupe->fetchColumn()) {
            $pdo->commit();
            return 'این درخواست قبلاً ثبت شده است؛ موجودی شما دوباره کسر نشد.';
        }
        $lockBot = $pdo->prepare('SELECT id, customer_id, is_verified, status, expires_at FROM bots WHERE id = ? FOR UPDATE');
        $lockBot->execute([(int) $bot['id']]);
        $currentBot = $lockBot->fetch();
        if (!$currentBot || !(int) $currentBot['is_verified']) {
            $pdo->rollBack();
            return 'ابتدا مالکیت ربات را تأیید کنید. دستور /start را بفرستید.';
        }
        if ($currentBot['status'] === 'suspended') {
            $pdo->rollBack();
            return 'وضعیت این ربات تعلیق شده است؛ برای راهنمایی با مدیر تماس بگیرید.';
        }
        $productSql = 'SELECT id, name, slug, price_minor, currency, duration_days FROM products WHERE is_active = 1 AND price_minor > 0';
        $params = [];
        if ($slug !== '') {
            $productSql .= ' AND slug = ?';
            $params[] = $slug;
            $productSql .= ' ORDER BY id ASC LIMIT 1 FOR UPDATE';
        } else {
            $productSql .= " ORDER BY CASE WHEN slug = 'mirza-plus' THEN 0 ELSE 1 END, id ASC LIMIT 1 FOR UPDATE";
        }
        $productStmt = $pdo->prepare($productSql);
        $productStmt->execute($params);
        $product = $productStmt->fetch();
        if (!$product) {
            $pdo->rollBack();
            return 'فعلاً محصول فعالی برای خرید وجود ندارد. از مدیر ربات‌ساز پیگیری کنید.';
        }
        $baseCurrency = builder_currency(builder_get_settings()['currency'] ?? 'EUR') ?: 'EUR';
        if ((string) $product['currency'] !== $baseCurrency) {
            $pdo->rollBack();
            return 'واحد پول محصول با کیف پول هماهنگ نیست؛ لطفاً با مدیر پشتیبانی تماس بگیرید.';
        }
        $customerId = (int) $currentBot['customer_id'];
        $pdo->prepare('INSERT IGNORE INTO wallets (customer_id, balance_minor) VALUES (?, 0)')->execute([$customerId]);
        $walletStmt = $pdo->prepare('SELECT balance_minor FROM wallets WHERE customer_id = ? FOR UPDATE');
        $walletStmt->execute([$customerId]);
        $balance = (int) $walletStmt->fetchColumn();
        $price = (int) $product['price_minor'];
        if ($balance < $price) {
            $pdo->rollBack();
            return 'موجودی کیف پول کافی نیست. برای راهنمای شارژ، دستور /topup را بفرستید.';
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $priorExpiry = !empty($currentBot['expires_at']) ? new DateTimeImmutable((string) $currentBot['expires_at'], new DateTimeZone('UTC')) : null;
        $start = $priorExpiry && $priorExpiry > $now ? $priorExpiry : $now;
        $days = (int) $product['duration_days'];
        $expiry = $start->modify('+' . $days . ' days');
        $publicOrder = builder_public_id('MO');
        $order = $pdo->prepare("INSERT INTO orders (public_id, customer_id, bot_id, product_id, amount_minor, currency, duration_days, starts_at, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $order->execute([$publicOrder, $customerId, (int) $bot['id'], (int) $product['id'], $price, (string) $product['currency'], $days, $start->format('Y-m-d H:i:s'), $expiry->format('Y-m-d H:i:s')]);
        $pdo->prepare('UPDATE wallets SET balance_minor = balance_minor - ? WHERE customer_id = ?')->execute([$price, $customerId]);
        $walletStmt->execute([$customerId]);
        $balanceAfter = (int) $walletStmt->fetchColumn();
        $ledger = $pdo->prepare("INSERT INTO wallet_transactions (customer_id, amount_minor, balance_after, currency, kind, description, reference_key) VALUES (?, ?, ?, ?, 'order', ?, ?)");
        $ledger->execute([$customerId, -$price, $balanceAfter, (string) $product['currency'], 'اشتراک ' . (string) $product['name'] . ' · ' . $publicOrder, $referenceKey]);
        $pdo->prepare("UPDATE bots SET product_id = ?, expires_at = ?, status = 'active' WHERE id = ?")->execute([(int) $product['id'], $expiry->format('Y-m-d H:i:s'), (int) $bot['id']]);
        $pdo->commit();
        return 'خرید با موفقیت انجام شد. اشتراک ' . (string) $product['name'] . ' تا ' . $expiry->format('Y-m-d') . ' فعال است.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[mirza-builder:bot-purchase] bot=' . (int) $bot['id'] . ' ' . $e->getMessage());
        return 'پردازش خرید انجام نشد؛ لطفاً کمی بعد دوباره تلاش کنید.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) {
    hook_reply(405);
}
$botId = filter_var($_GET['bot'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$botId) hook_reply(404);

try {
    $pdo = builder_pdo();
    $stmt = $pdo->prepare('SELECT b.*, c.telegram_id AS owner_telegram_id, c.full_name AS owner_name, p.name AS product_name, p.currency AS product_currency FROM bots b JOIN customers c ON c.id = b.customer_id LEFT JOIN products p ON p.id = b.product_id WHERE b.id = ? LIMIT 1');
    $stmt->execute([(int) $botId]);
    $bot = $stmt->fetch();
    if (!$bot) hook_reply(404);
    $providedSecret = (string) ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
    if ($providedSecret === '' || !hash_equals((string) $bot['webhook_secret'], $providedSecret)) {
        hook_reply(403);
    }
    $raw = file_get_contents('php://input');
    $update = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($update)) hook_reply(400);
    $message = $update['message'] ?? null;
    if (!is_array($message) || !isset($message['chat']['id'])) hook_reply();
    $chatId = (string) $message['chat']['id'];
    $text = trim((string) ($message['text'] ?? ''));
    if ($text === '' || strlen($text) > 1200) hook_reply();
    $isOwnerChat = hash_equals((string) $bot['owner_telegram_id'], $chatId)
        && (string) ($message['chat']['type'] ?? '') === 'private'
        && hash_equals((string) $bot['owner_telegram_id'], (string) ($message['from']['id'] ?? ''));
    $token = builder_decrypt((string) $bot['token_ciphertext']);
    $command = preg_split('/\s+/', $text, 3) ?: [];
    $head = strtolower((string) ($command[0] ?? ''));
    $head = preg_replace('/@[^@]+$/', '', $head) ?? $head;
    $arg1 = (string) ($command[1] ?? '');
    $arg2 = (string) ($command[2] ?? '');

    if ($head === '/start') {
        if (!$isOwnerChat) {
            hook_send($token, $chatId, 'این ربات برای مدیریت اشتراک MIRZA PLUS راه‌اندازی شده است.');
            hook_reply();
        }
        if (!(int) $bot['is_verified'] && !empty($bot['verification_code'])) {
            hook_send($token, $chatId, 'سلام ' . (string) $bot['owner_name'] . ' 👋 برای تأیید مالکیت این ربات، همین‌جا این دستور را بفرستید:' . "\n" . '/verify ' . (string) $bot['verification_code']);
            hook_reply();
        }
        $plan = (string) ($bot['product_name'] ?? 'بدون اشتراک');
        $expiry = !empty($bot['expires_at']) ? (string) $bot['expires_at'] : '—';
        hook_send($token, $chatId, "ربات‌ساز MIRZA PLUS\nوضعیت: " . (string) $bot['status'] . "\nپلن: " . $plan . "\nپایان اشتراک: " . $expiry . "\n\nدستورها: /wallet · /topup · /buy · /status");
        hook_reply();
    }

    if ($head === '/verify') {
        if (!$isOwnerChat) {
            hook_send($token, $chatId, 'این کد فقط از حساب تلگرام مالک ثبت‌شده قابل استفاده است.');
            hook_reply();
        }
        if ((int) $bot['is_verified']) {
            hook_send($token, $chatId, 'مالکیت این ربات قبلاً تأیید شده است.');
            hook_reply();
        }
        if ($arg1 === '' || !hash_equals((string) $bot['verification_code'], strtoupper($arg1))) {
            hook_send($token, $chatId, 'کد تأیید معتبر نیست. دستور /start را بفرستید تا کد تازه را ببینید.');
            hook_reply();
        }
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT verification_code, is_verified FROM bots WHERE id = ? FOR UPDATE');
        $lock->execute([(int) $botId]);
        $fresh = $lock->fetch();
        if (!$fresh || (int) $fresh['is_verified'] || !hash_equals((string) $fresh['verification_code'], strtoupper($arg1))) {
            $pdo->rollBack();
            hook_send($token, $chatId, 'کد قبلاً استفاده شده یا منقضی است.');
            hook_reply();
        }
        $pdo->prepare("UPDATE bots SET is_verified = 1, verification_code = NULL, status = 'pending_payment', last_error = NULL WHERE id = ?")->execute([(int) $botId]);
        $pdo->commit();
        hook_send($token, $chatId, "مالکیت با موفقیت تأیید شد ✅\nبرای مشاهدهٔ موجودی /wallet و برای خرید اشتراک /buy را بفرستید.");
        hook_reply();
    }

    if (!$isOwnerChat || !(int) $bot['is_verified']) {
        hook_reply();
    }

    if ($head === '/wallet') {
        $stmt = $pdo->prepare('SELECT balance_minor FROM wallets WHERE customer_id = ?');
        $stmt->execute([(int) $bot['customer_id']]);
        $balance = (int) ($stmt->fetchColumn() ?: 0);
        $settings = builder_get_settings();
        $currency = builder_currency($settings['currency'] ?? 'EUR') ?: 'EUR';
        $scale = in_array($currency, ['EUR', 'USD', 'GBP'], true) ? 100 : 1;
        $label = ['EUR' => 'یورو', 'USD' => 'دلار', 'GBP' => 'پوند', 'IRR' => 'ریال', 'IRT' => 'تومان'][$currency] ?? $currency;
        $value = number_format($balance / $scale, in_array($currency, ['EUR', 'USD', 'GBP'], true) ? 2 : 0, '.', ',');
        hook_send($token, $chatId, 'موجودی کیف پول شما: ' . $value . ' ' . $label . "\nبرای راهنمای شارژ /topup را بفرستید.");
        hook_reply();
    }

    if ($head === '/status') {
        $freshStmt = $pdo->prepare('SELECT b.status, b.expires_at, p.name AS product_name FROM bots b LEFT JOIN products p ON p.id = b.product_id WHERE b.id = ?');
        $freshStmt->execute([(int) $botId]); $fresh = $freshStmt->fetch() ?: [];
        hook_send($token, $chatId, 'وضعیت ربات: ' . (string) ($fresh['status'] ?? 'نامشخص') . "\nمحصول: " . (string) ($fresh['product_name'] ?? 'بدون اشتراک') . "\nپایان اعتبار: " . (string) ($fresh['expires_at'] ?? '—'));
        hook_reply();
    }

    if ($head === '/topup') {
        $settings = builder_get_settings();
        if ($arg1 === '' || $arg2 === '') {
            $instructions = trim((string) ($settings['wise_instructions'] ?? ''));
            $link = trim((string) ($settings['wise_payment_link'] ?? ''));
            $accountReference = trim((string) ($settings['wise_account_reference'] ?? ''));
            $holder = trim((string) ($settings['wise_holder'] ?? ''));
            $messageText = "برای شارژ کیف پول، مبلغ را به روش اعلام‌شده واریز کنید و سپس دستور زیر را بفرستید:\n/topup مبلغ مرجع-پرداخت\nمثال: /topup 20.00 ABC123";
            if ($holder !== '') $messageText .= "\nگیرنده: " . $holder;
            if ($accountReference !== '') $messageText .= "\nحساب / شناسهٔ دریافت: " . $accountReference;
            if ($link !== '') $messageText .= "\nلینک پرداخت: " . $link;
            if ($instructions !== '') $messageText .= "\n\n" . $instructions;
            hook_send($token, $chatId, $messageText);
            hook_reply();
        }
        $currency = builder_currency($settings['currency'] ?? 'EUR') ?: 'EUR';
        $amount = builder_minor($arg1, $currency);
        $reference = trim($arg2);
        if ($amount === null || $amount < 1 || mb_strlen($reference) < 3 || mb_strlen($reference) > 100) {
            hook_send($token, $chatId, 'مبلغ یا مرجع معتبر نیست. نمونه: /topup 20.00 ABC123');
            hook_reply();
        }
        $sourceKey = 'topup:' . (int) $botId . ':' . (string) ($update['update_id'] ?? bin2hex(random_bytes(6)));
        $publicId = builder_public_id('MP');
        $insert = $pdo->prepare("INSERT IGNORE INTO payments (public_id, customer_id, amount_minor, currency, method, reference, note, source_key, status) VALUES (?, ?, ?, ?, 'wise', ?, 'درخواست از ربات تلگرام', ?, 'pending')");
        $insert->execute([$publicId, (int) $bot['customer_id'], $amount, $currency, $reference, $sourceKey]);
        if ($insert->rowCount() === 0) {
            $check = $pdo->prepare('SELECT public_id FROM payments WHERE source_key = ? LIMIT 1');
            $check->execute([$sourceKey]);
            $publicId = (string) $check->fetchColumn();
        }
        builder_audit(null, 'payment.request.telegram', 'payment', $publicId, ['customer_id' => (int) $bot['customer_id'], 'bot_id' => (int) $botId]);
        hook_send($token, $chatId, 'درخواست شارژ ' . $publicId . ' ثبت شد و پس از بررسی مدیر به کیف پول اضافه می‌شود.');
        hook_reply();
    }

    if ($head === '/buy') {
        $slug = strtolower(trim($arg1));
        if ($slug !== '' && !preg_match('/^[a-z0-9_-]{2,80}$/', $slug)) {
            hook_send($token, $chatId, 'کد محصول معتبر نیست. برای خرید محصول پایه فقط /buy را بفرستید.');
            hook_reply();
        }
        $result = hook_process_purchase($pdo, $bot, $token, $chatId, $slug, (string) ($update['update_id'] ?? bin2hex(random_bytes(6))));
        hook_send($token, $chatId, $result);
        hook_reply();
    }

    if ($head === '/help') {
        hook_send($token, $chatId, "دستورهای مدیریتی:\n/start — شروع و تأیید\n/wallet — موجودی کیف پول\n/topup — راهنمای شارژ\n/buy — خرید یا تمدید MIRZA PLUS\n/status — وضعیت اشتراک");
        hook_reply();
    }

    hook_send($token, $chatId, 'دستور را نشناختم. برای دیدن راهنما /help را بفرستید.');
    hook_reply();
} catch (Throwable $e) {
    error_log('[mirza-builder:webhook] ' . $e->getMessage());
    hook_reply(500);
}
