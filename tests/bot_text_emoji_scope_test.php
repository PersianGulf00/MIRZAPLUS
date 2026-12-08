<?php

require_once __DIR__ . '/../bot_text_emoji.php';

$expectedMessageKeys = [
    'users.text_start',
    'textbot.afterPay',
    'textbot.afterText',
    'textbot.testExpired',
    'textbot.faqDesc',
    'textbot.tariffListDesc',
    'textbot.rules',
    'textbot.preInvoice',
];
$messageKeys = bottextPremiumEmojiMessageKeys();
if ($messageKeys !== $expectedMessageKeys) {
    throw new RuntimeException('Premium emoji insertion must remain limited to editable bot message-body fields.');
}

$buttonLabelKeys = [
    'textbot.sell',
    'textbot.purchasedServices',
    'textbot.extend',
    'textbot.userTest',
    'textbot.accountWallet',
    'textbot.addBalance',
    'textbot.tariffList',
    'textbot.support',
    'textbot.help',
    'textbot.affiliates',
    'textbot.discount',
    'textbot.wheelLuck',
    'textbot.faq',
];
if (array_intersect($messageKeys, $buttonLabelKeys)) {
    throw new RuntimeException('Button-label keys must not receive premium emoji insertion controls.');
}

foreach (['fa', 'en', 'ru', 'zh'] as $language) {
    $texts = require __DIR__ . '/../lang/' . $language . '.php';
    $editableKeys = array_column($texts['bottext']['items'], 'key');
    foreach ($messageKeys as $key) {
        if (!in_array($key, $editableKeys, true)) {
            throw new RuntimeException("{$language} is missing editable message key {$key}.");
        }
    }
}

echo "Premium emoji message-only scope tests passed.\n";
