<?php

require_once __DIR__ . '/../bot_text_editor.php';

function assertEditorLabelSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

$expectedButtonKeys = [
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

foreach (['fa', 'en', 'ru', 'zh'] as $language) {
    $texts = require __DIR__ . '/../lang/' . $language . '.php';
    $items = $texts['bottext']['items'] ?? [];
    $buttonItems = array_values(array_filter($items, static fn($item) => !empty($item['show_current'])));
    assertEditorLabelSame(
        $expectedButtonKeys,
        array_column($buttonItems, 'key'),
        "{$language} should mark every editable button label for a current-name preview."
    );

    $defaults = $texts;
    $current = $texts;
    $current['textbot']['sell'] = 'My custom plan';
    $current['textbot']['support'] = "New\nSupport name";
    $updated = bottextEditorItemsWithCurrentButtonLabels($items, $defaults, $current);

    $updatedByKey = [];
    foreach ($updated as $item) {
        $updatedByKey[$item['key']] = $item;
    }
    $originalByKey = [];
    foreach ($items as $item) {
        $originalByKey[$item['key']] = $item;
    }

    assertEditorLabelSame(
        $originalByKey['textbot.sell']['label'] . ' → My custom plan',
        $updatedByKey['textbot.sell']['label'],
        "{$language} should show the current customized button label next to its known action."
    );
    assertEditorLabelSame(
        $originalByKey['textbot.support']['label'] . ' → New Support name',
        $updatedByKey['textbot.support']['label'],
        "{$language} should keep button previews on one line."
    );
    assertEditorLabelSame(
        $originalByKey['textbot.extend']['label'],
        $updatedByKey['textbot.extend']['label'],
        "{$language} should not duplicate unchanged default labels."
    );
    assertEditorLabelSame(
        $originalByKey['users.text_start']['label'],
        $updatedByKey['users.text_start']['label'],
        "{$language} should not append long message contents to the menu."
    );

    $current['textbot']['sell'] = str_repeat('界', 100);
    $longLabel = bottextEditorItemsWithCurrentButtonLabels($items, $defaults, $current);
    $longSell = null;
    foreach ($longLabel as $item) {
        if ($item['key'] === 'textbot.sell') {
            $longSell = $item['label'];
            break;
        }
    }
    assertEditorLabelSame(64, mb_strlen($longSell, 'UTF-8'), "{$language} button labels must stay within Telegram's 64-character limit.");
}

echo "Bot text editor current button label tests passed.\n";
