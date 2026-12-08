<?php

require_once __DIR__ . '/../bot_button_styles.php';

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function decodedMarkup(string $value): array
{
    $decoded = json_decode($value, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Expected valid JSON reply markup.');
    }
    return $decoded;
}

$inline = json_encode([
    'inline_keyboard' => [
        [
            ['text' => 'Buy', 'callback_data' => 'buy'],
            ['text' => 'Cancel', 'callback_data' => 'cancel', 'style' => 'success'],
        ],
        [
            ['text' => '<tg-emoji emoji-id="123">✨</tg-emoji> Help', 'callback_data' => 'help'],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$styled = decodedMarkup(applyBotInlineButtonStyles($inline, [
    'default' => 'primary',
    'overrides' => [
        'Cancel' => 'danger',
        '✨ Help' => 'success',
    ],
]));
assertSameValue('primary', $styled['inline_keyboard'][0][0]['style'] ?? null, 'The default style should apply to unconfigured inline buttons.');
assertSameValue('danger', $styled['inline_keyboard'][0][1]['style'] ?? null, 'An exact-label override should replace an existing style.');
assertSameValue('success', $styled['inline_keyboard'][1][0]['style'] ?? null, 'Custom emoji markup should be matched by its visible fallback label.');

$numericLabel = decodedMarkup(applyBotInlineButtonStyles(json_encode([
    'inline_keyboard' => [[['text' => '0', 'callback_data' => 'zero']]],
]), ['overrides' => [0 => 'danger']]));
assertSameValue('danger', $numericLabel['inline_keyboard'][0][0]['style'] ?? null, 'Numeric button labels must remain valid exact-label overrides.');

$defaultOverride = decodedMarkup(applyBotInlineButtonStyles($inline, [
    'default' => 'primary',
    'overrides' => ['Cancel' => 'default'],
]));
assertSameValue(false, array_key_exists('style', $defaultOverride['inline_keyboard'][0][1]), 'A per-label default should suppress both the global style and any previous style.');

$reply = json_encode([
    'keyboard' => [[['text' => 'Reply button']]],
], JSON_UNESCAPED_UNICODE);
assertSameValue($reply, applyBotInlineButtonStyles($reply, ['default' => 'danger']), 'Reply keyboards must remain untouched.');
assertSameValue('not json', applyBotInlineButtonStyles('not json', ['default' => 'danger']), 'Malformed markup must be returned unchanged.');

$stripped = decodedMarkup(stripBotInlineButtonStyles(json_encode([
    'inline_keyboard' => [[
        ['text' => 'Styled', 'callback_data' => 'styled', 'style' => 'primary'],
        ['text' => 'Plain', 'callback_data' => 'plain'],
    ]],
], JSON_UNESCAPED_UNICODE)));
assertSameValue(false, array_key_exists('style', $stripped['inline_keyboard'][0][0]), 'The compatibility fallback should strip styles.');
assertSameValue('styled', $stripped['inline_keyboard'][0][0]['callback_data'], 'The fallback should preserve callback data.');
assertSameValue(false, array_key_exists('style', $stripped['inline_keyboard'][0][1]), 'The fallback should leave unstyled buttons valid.');

$sanitized = decodedMarkup(applyBotInlineButtonStyles(json_encode([
    'inline_keyboard' => [[['text' => 'Invalid', 'callback_data' => 'invalid', 'style' => 'purple']]],
], JSON_UNESCAPED_UNICODE), []));
assertSameValue(false, array_key_exists('style', $sanitized['inline_keyboard'][0][0]), 'Unsupported stored styles should be removed before sending.');

$normalized = normalizeBotInlineButtonStyleConfig([
    'default' => 'not-a-telegram-style',
    'overrides' => ['Too long' => 'blue', 'Keep default' => 'default'],
]);
assertSameValue('', $normalized['default'], 'Unknown style names must be ignored.');
assertSameValue(['Keep default' => 'default'], $normalized['overrides'], 'Only supported per-button styles should survive normalization.');

echo "Bot inline button style tests passed.\n";
