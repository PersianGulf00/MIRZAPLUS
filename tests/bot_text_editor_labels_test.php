<?php

require_once __DIR__ . '/../bot_text_editor.php';

function assertEditorLabelSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function assertEditorLabelContains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        throw new RuntimeException($message . "\nMissing: " . var_export($needle, true) . "\nIn: " . var_export($haystack, true));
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
    $translations = $texts['bottext'] ?? [];
    $items = $translations['items'] ?? [];
    $buttonItems = array_values(array_filter($items, static fn($item) => !empty($item['show_current'])));
    assertEditorLabelSame(
        $expectedButtonKeys,
        array_column($buttonItems, 'key'),
        "{$language} should mark every editable button label for a current-name preview."
    );

    foreach ([
        'button_details_title',
        'button_action_label',
        'button_name_label',
        'button_color_label',
        'button_color_unavailable',
        'button_color_default',
        'button_color_primary',
        'button_color_success',
        'button_color_danger',
        'edit_button_text',
        'button_details_back',
        'button_action_error',
    ] as $translationKey) {
        if (!is_string($translations[$translationKey] ?? null)) {
            throw new RuntimeException("{$language} is missing bot-text editor translation {$translationKey}.");
        }
    }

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
        "{$language} should show the current customized button label beside its action."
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

    $current['textbot']['sell'] = '<tg-emoji emoji-id="545398002630">🔐</tg-emoji> My custom plan';
    $emojiItems = bottextEditorItemsWithCurrentButtonLabels($items, $defaults, $current);
    $emojiSell = null;
    foreach ($emojiItems as $item) {
        if ($item['key'] === 'textbot.sell') {
            $emojiSell = $item['label'];
            break;
        }
    }
    assertEditorLabelSame(
        $originalByKey['textbot.sell']['label'] . ' → 🔐 My custom plan',
        $emojiSell,
        "{$language} should show the ordinary emoji fallback in keyboard labels, never raw premium-emoji HTML."
    );
    if (stripos($emojiSell, 'tg-emoji') !== false) {
        throw new RuntimeException("{$language} must not expose premium-emoji markup in an inline-keyboard label.");
    }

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

    $details = bottextEditorBuildButtonDetails(
        $translations,
        $originalByKey['textbot.sell']['label'],
        '<tg-emoji emoji-id="545398002630">🔐</tg-emoji> <b>My plan</b>',
        $translations['button_color_success'],
        $language,
        'textbot.sell'
    );
    assertEditorLabelContains('<tg-emoji emoji-id="545398002630">🔐</tg-emoji>', $details['text'], "{$language} should keep valid premium emoji markup for Telegram's message renderer.");
    assertEditorLabelContains('&lt;b&gt;My plan&lt;/b&gt;', $details['text'], "{$language} should escape user text in the details body.");
    assertEditorLabelContains($translations['button_color_success'], $details['text'], "{$language} should show the selected button color in its details.");
    $detailsKeyboard = json_decode($details['keyboard'], true);
    assertEditorLabelSame('bt_edit|' . $language . '|textbot.sell', $detailsKeyboard['inline_keyboard'][0][0]['callback_data'], "{$language} should provide a dedicated edit-text action.");
    assertEditorLabelSame('bt_list|' . $language, $detailsKeyboard['inline_keyboard'][1][0]['callback_data'], "{$language} should let admins return to the button list.");
}

assertEditorLabelSame(
    '🔐 Custom plan',
    bottextEditorFallbackButtonLabel('<tg-emoji emoji-id="123">🔐</tg-emoji> Custom plan'),
    'Premium-emoji markup should become its ordinary emoji fallback.'
);
assertEditorLabelSame(
    '🔐 Custom plan',
    bottextEditorFallbackButtonLabel('<tg-emoji emoji-id="123">🔐 Custom plan'),
    'Unclosed premium-emoji markup should be removed without losing the normal emoji.'
);

$styleConfig = [
    'default' => 'primary',
    'overrides' => [
        'Special plan' => 'success',
        'Plain plan' => 'default',
    ],
];
assertEditorLabelSame('success', bottextEditorEffectiveInlineButtonStyle('Special plan', $styleConfig), 'A matching button style override should be shown.');
assertEditorLabelSame('', bottextEditorEffectiveInlineButtonStyle('Plain plan', $styleConfig), 'The explicit default style should suppress the global style.');
assertEditorLabelSame('danger', bottextEditorEffectiveInlineButtonStyle('Other plan', $styleConfig, 'danger'), 'An explicit per-button style should override the global default.');
assertEditorLabelSame('primary', bottextEditorEffectiveInlineButtonStyle('Other plan', $styleConfig), 'Unmatched buttons should use the global default style.');

echo "Bot text editor current button details and labels tests passed.\n";
