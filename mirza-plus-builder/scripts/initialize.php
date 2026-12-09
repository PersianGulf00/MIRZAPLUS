<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

try {
    $pdo = builder_pdo();
    $schema = require dirname(__DIR__) . '/src/schema.php';
    foreach ($schema as $statement) {
        $pdo->exec($statement);
    }
    $pdo->beginTransaction();
    $defaults = [
        'currency' => 'EUR',
        'wise_holder' => '',
        'wise_account_reference' => '',
        'wise_payment_link' => '',
        'wise_instructions' => '',
        'platform_name' => 'MIRZA PLUS',
        'support_email' => '',
    ];
    foreach ($defaults as $key => $value) {
        $stored = in_array($key, ['wise_holder', 'wise_account_reference', 'wise_payment_link', 'wise_instructions'], true) ? builder_encrypt($value) : $value;
        $stmt = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $stmt->execute([$key, $stored]);
    }
    $productCheck = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
    $productCheck->execute(['mirza-plus']);
    if (!$productCheck->fetchColumn()) {
        $insert = $pdo->prepare("INSERT INTO products (slug, name, description, price_minor, currency, duration_days, is_active) VALUES ('mirza-plus', 'MIRZA PLUS', 'محصول پایهٔ ربات‌ساز MIRZA PLUS؛ برای فروش، قیمت را در پنل تنظیم و فعال کنید.', 0, 'EUR', 30, 0)");
        $insert->execute();
    }
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($adminCount === 0) {
        $username = trim((string) getenv('MIRZA_ADMIN_USER'));
        $password = (string) getenv('MIRZA_ADMIN_PASSWORD');
        if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username)) {
            throw new RuntimeException('برای مدیر اولیه، MIRZA_ADMIN_USER معتبر تنظیم نشده است.');
        }
        if (strlen($password) < 12 || strlen($password) > 200) {
            throw new RuntimeException('رمز مدیر اولیه باید حداقل ۱۲ نویسه باشد.');
        }
        $stmt = $pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
        echo "Created the initial administrator account.\n";
    } else {
        echo "Administrator account already exists; no credentials were changed.\n";
    }
    $pdo->commit();
    echo "MIRZA PLUS Bot Builder database initialized.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Initialization failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
