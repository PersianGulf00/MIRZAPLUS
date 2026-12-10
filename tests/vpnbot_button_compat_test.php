<?php

function splitCustomEmojiLabel($value): array
{
    $icon = '';
    $stripped = preg_replace_callback(
        '#<tg-emoji\b[^>]*\bemoji-id\s*=\s*"(\d+)"[^>]*>(.*?)</tg-emoji>#isu',
        static function ($match) use (&$icon) {
            if ($icon === '') {
                $icon = $match[1];
                return '';
            }
            return $match[2];
        },
        $value
    );
    return ['text' => trim((string) $stripped), 'icon' => $icon];
}

function stripCustomEmojiTags($value): string
{
    return (string) preg_replace('#<tg-emoji\b[^>]*>(.*?)</tg-emoji>#isu', '$1', $value);
}

$originalDirectory = getcwd();
chdir(__DIR__ . '/../vpnbot/Default');
require_once __DIR__ . '/../vpnbot/Default/botapi.php';
chdir($originalDirectory);

function assertVpnbotButtonValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$markup = json_encode([
    'inline_keyboard' => [[[
        'text' => '<tg-emoji emoji-id="123456">✨</tg-emoji> Premium product',
        'callback_data' => 'buy_1',
        'style' => 'success',
    ]]],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$premium = json_decode(agentBotApplyCustomEmojiMarkup($markup), true);
$button = $premium['inline_keyboard'][0][0];
assertVpnbotButtonValue('Premium product', $button['text'] ?? null, 'Agent bots should send the visible button label without the marker.');
assertVpnbotButtonValue('123456', $button['icon_custom_emoji_id'] ?? null, 'Agent bots should send the custom emoji ID as a Bot API icon.');
assertVpnbotButtonValue('success', $button['style'] ?? null, 'Agent bots should preserve Telegram button styles.');

$fallback = json_decode(agentBotStripCustomEmojiMarkup($markup), true);
$fallbackButton = $fallback['inline_keyboard'][0][0];
assertVpnbotButtonValue('✨ Premium product', $fallbackButton['text'] ?? null, 'Agent bots should have a readable fallback label.');
assertVpnbotButtonValue(false, array_key_exists('icon_custom_emoji_id', $fallbackButton), 'Fallback requests should omit the unsupported custom emoji field.');
assertVpnbotButtonValue('success', $fallbackButton['style'] ?? null, 'Emoji fallback should keep the selected button style.');

echo "Agent bot catalog button compatibility tests passed.\n";
