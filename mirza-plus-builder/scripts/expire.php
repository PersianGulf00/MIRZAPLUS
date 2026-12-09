<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

try {
    $pdo = builder_pdo();
    $stmt = $pdo->prepare("UPDATE bots SET status = 'expired' WHERE status = 'active' AND expires_at IS NOT NULL AND expires_at <= UTC_TIMESTAMP()");
    $stmt->execute();
    echo (int) $stmt->rowCount() . PHP_EOL;
} catch (Throwable $e) {
    error_log('[mirza-builder:expire] ' . $e->getMessage());
    fwrite(STDERR, "Subscription expiry check failed.\n");
    exit(1);
}
