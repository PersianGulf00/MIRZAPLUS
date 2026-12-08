<?php

require_once __DIR__ . '/../bot_catalog_buttons.php';

function assertCatalogButtonValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$default = botCatalogButtonAppearanceFromInput([]);
assertCatalogButtonValue(true, $default['valid'], 'Empty appearance should use Telegram/global defaults.');
assertCatalogButtonValue('', $default['button_style'], 'Empty style should remain inherited.');
assertCatalogButtonValue('', $default['button_custom_emoji_id'], 'No custom emoji should remain empty.');

$styled = botCatalogButtonAppearanceFromInput(['button_style' => 'success']);
assertCatalogButtonValue(true, $styled['valid'], 'The fixed green Telegram style should be accepted.');
assertCatalogButtonValue('success', $styled['button_style'], 'The selected style should be normalized.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput(['button_style' => '#ff0000'])['valid'], 'Arbitrary HEX colors must be rejected.');

$emojiId = str_repeat('9', 64);
$emoji = botCatalogButtonAppearanceFromInput([
    'button_style' => 'primary',
    'button_custom_emoji_id' => $emojiId,
    'button_emoji_fallback' => '',
]);
assertCatalogButtonValue(true, $emoji['valid'], 'A numeric Telegram custom-emoji ID should be accepted.');
assertCatalogButtonValue($emojiId, $emoji['button_custom_emoji_id'], 'Long emoji IDs should remain strings without integer overflow.');
assertCatalogButtonValue('✨', $emoji['button_emoji_fallback'], 'A missing fallback should get the safe default.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput(['button_custom_emoji_id' => '123abc'])['valid'], 'Nonnumeric emoji IDs must be rejected.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput(['button_custom_emoji_id' => '0'])['valid'], 'Zero is not a usable Telegram custom-emoji ID.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput(['button_emoji_fallback' => '✨'])['valid'], 'A fallback without a custom-emoji ID must be rejected.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput([
    'button_custom_emoji_id' => '123',
    'button_emoji_fallback' => str_repeat('✨', 17),
])['valid'], 'Overlong fallback emoji should be rejected.');
assertCatalogButtonValue(false, botCatalogButtonAppearanceFromInput([
    'button_custom_emoji_id' => '123',
    'button_emoji_fallback' => "\xFF",
])['valid'], 'Invalid UTF-8 fallback text should be rejected.');
$mergedUpdate = botCatalogButtonAppearanceUpdateInput(
    ['button_custom_emoji_id' => ''],
    ['button_style' => 'success', 'button_custom_emoji_id' => '123', 'button_emoji_fallback' => '✨']
);
assertCatalogButtonValue('success', $mergedUpdate['button_style'], 'Partial API updates should preserve an unspecified style.');
assertCatalogButtonValue('', $mergedUpdate['button_emoji_fallback'], 'Clearing an emoji ID should also clear its old fallback.');

$button = applyBotCatalogButtonAppearance([
    'text' => 'Product name',
    'callback_data' => 'buy_123',
], [
    'button_style' => 'danger',
    'button_custom_emoji_id' => '987654321',
    'button_emoji_fallback' => '💎',
]);
assertCatalogButtonValue('danger', $button['style'] ?? null, 'A product appearance should set its fixed Telegram color.');
assertCatalogButtonValue('buy_123', $button['callback_data'], 'Appearance should preserve callback data.');
assertCatalogButtonValue('<tg-emoji emoji-id="987654321">💎</tg-emoji> Product name', $button['text'], 'Custom-emoji IDs should be encoded for the Bot API adapter with a visible fallback.');
assertCatalogButtonValue('danger', $button['_bot_catalog_style'] ?? null, 'Catalog styles should be marked for precedence over global label rules.');

$conflictButton = applyBotCatalogButtonAppearance([
    'text' => 'Product name',
    'callback_data' => 'buy_456',
], ['button_style' => 'danger']);
$globalConflictMarkup = json_encode(['inline_keyboard' => [[$conflictButton]]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$globalStyledMarkup = applyBotInlineButtonStyles($globalConflictMarkup, ['overrides' => ['Product name' => 'success']]);
$finalMarkup = json_decode(restoreBotCatalogButtonStyles($globalStyledMarkup), true);
assertCatalogButtonValue('danger', $finalMarkup['inline_keyboard'][0][0]['style'] ?? null, 'An explicitly chosen catalog color should beat a conflicting global text override.');
assertCatalogButtonValue(false, array_key_exists('_bot_catalog_style', $finalMarkup['inline_keyboard'][0][0]), 'Internal catalog-style markers must not be sent to Telegram.');
$styleFallback = json_decode(stripBotInlineButtonStyles($globalStyledMarkup), true);
assertCatalogButtonValue(false, array_key_exists('style', $styleFallback['inline_keyboard'][0][0]), 'Compatibility fallback should remove Telegram button styles.');
assertCatalogButtonValue(false, array_key_exists('_bot_catalog_style', $styleFallback['inline_keyboard'][0][0]), 'Compatibility fallback should remove internal catalog markers.');

foreach (['product', 'category'] as $table) {
    $schema = require __DIR__ . '/../db/tables/' . $table . '.php';
    foreach (['button_style', 'button_custom_emoji_id', 'button_emoji_fallback'] as $column) {
        assertCatalogButtonValue(true, str_contains($schema['create'], $column), "Fresh {$table} schema should include {$column}.");
        $ensured = array_filter($schema['columns'], static fn($definition) => ($definition[0] ?? '') === $column);
        assertCatalogButtonValue(true, count($ensured) === 1, "Existing {$table} tables should add {$column}.");
    }
}

echo "Catalog button appearance tests passed.\n";
