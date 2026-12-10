<?php

require_once __DIR__ . '/bot_button_styles.php';

function botCatalogButtonEmojiIdIsValid($value): bool
{
    if (is_int($value)) {
        $value = (string) $value;
    }

    return is_string($value)
        && preg_match('/^[0-9]{1,64}$/D', $value) === 1
        && preg_match('/[1-9]/', $value) === 1;
}

function botCatalogButtonEmojiFallbackIsValid($value): bool
{
    if (!is_string($value)) {
        return false;
    }

    $value = trim($value);
    if ($value === '') {
        return true;
    }
    if (preg_match('/[<>\r\n\x00]/u', $value) !== 0) {
        return false;
    }

    $length = function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : preg_match_all('/./us', $value);

    return $length !== false && $length <= 16;
}

/** Validate and normalize the appearance fields submitted by a catalog form. */
function botCatalogButtonAppearanceFromInput(array $input): array
{
    $styleInput = $input['button_style'] ?? '';
    if (!is_string($styleInput)) {
        return ['valid' => false, 'error' => 'style'];
    }
    $style = trim($styleInput);
    if ($style !== '' && !botInlineButtonStyleIsValid($style)) {
        return ['valid' => false, 'error' => 'style'];
    }

    $emojiInput = $input['button_custom_emoji_id'] ?? '';
    if (is_int($emojiInput) && $emojiInput >= 0) {
        $emojiInput = (string) $emojiInput;
    }
    if (!is_string($emojiInput)) {
        return ['valid' => false, 'error' => 'emoji'];
    }
    $emojiId = trim($emojiInput);
    if ($emojiId !== '' && !botCatalogButtonEmojiIdIsValid($emojiId)) {
        return ['valid' => false, 'error' => 'emoji'];
    }

    $fallbackInput = $input['button_emoji_fallback'] ?? '';
    if (!is_string($fallbackInput) || !botCatalogButtonEmojiFallbackIsValid($fallbackInput)) {
        return ['valid' => false, 'error' => 'emoji'];
    }
    $fallback = trim($fallbackInput);
    if ($emojiId === '' && $fallback !== '') {
        return ['valid' => false, 'error' => 'emoji'];
    }
    if ($emojiId !== '' && $fallback === '') {
        $fallback = '✨';
    }

    return [
        'valid' => true,
        'button_style' => $style,
        'button_custom_emoji_id' => $emojiId,
        'button_emoji_fallback' => $fallback,
    ];
}

/** Merge an optional API appearance update with the existing record values. */
function botCatalogButtonAppearanceUpdateInput(array $input, array $current): array
{
    $fields = ['button_style', 'button_custom_emoji_id', 'button_emoji_fallback'];
    $merged = [];
    foreach ($fields as $field) {
        $merged[$field] = array_key_exists($field, $input)
            ? ($input[$field] ?? '')
            : ($current[$field] ?? '');
    }

    if (!array_key_exists('button_emoji_fallback', $input)
        && array_key_exists('button_custom_emoji_id', $input)
        && ($input['button_custom_emoji_id'] === '' || $input['button_custom_emoji_id'] === null)) {
        $merged['button_emoji_fallback'] = '';
    }

    return $merged;
}

/** Restore explicit catalog styles after global label rules and remove the internal marker. */
function restoreBotCatalogButtonStyles($replyMarkup): string
{
    if (!is_string($replyMarkup) || $replyMarkup === '') {
        return is_string($replyMarkup) ? $replyMarkup : '';
    }

    $markup = json_decode($replyMarkup, true);
    if (!is_array($markup) || !isset($markup['inline_keyboard']) || !is_array($markup['inline_keyboard'])) {
        return $replyMarkup;
    }

    $changed = false;
    foreach ($markup['inline_keyboard'] as $rowIndex => $row) {
        if (!is_array($row)) {
            continue;
        }
        foreach ($row as $buttonIndex => $button) {
            if (!is_array($button) || !array_key_exists('_bot_catalog_style', $button)) {
                continue;
            }
            $style = $button['_bot_catalog_style'];
            if (botInlineButtonStyleIsValid($style)) {
                $button['style'] = $style;
            }
            unset($button['_bot_catalog_style']);
            $markup['inline_keyboard'][$rowIndex][$buttonIndex] = $button;
            $changed = true;
        }
    }

    if (!$changed) {
        return $replyMarkup;
    }
    $encoded = json_encode($markup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? $replyMarkup : $encoded;
}

/** Apply a catalog item's fixed Telegram style and custom-emoji icon. */
function applyBotCatalogButtonAppearance(array $button, array $record): array
{
    $style = $record['button_style'] ?? '';
    if (botInlineButtonStyleIsValid($style)) {
        $button['style'] = $style;
        // Preserve this explicit catalog choice over label-based global rules.
        $button['_bot_catalog_style'] = $style;
    }

    $emojiId = $record['button_custom_emoji_id'] ?? '';
    if (!botCatalogButtonEmojiIdIsValid($emojiId)) {
        return $button;
    }

    $fallback = $record['button_emoji_fallback'] ?? '';
    if (!botCatalogButtonEmojiFallbackIsValid($fallback) || trim((string) $fallback) === '') {
        $fallback = '✨';
    }

    $label = isset($button['text']) && is_string($button['text']) ? $button['text'] : '';
    if (function_exists('stripCustomEmojiTags')) {
        $label = stripCustomEmojiTags($label);
    } else {
        $label = preg_replace('#<tg-emoji\b[^>]*>(.*?)</tg-emoji>#isu', '$1', $label) ?? $label;
    }

    // botapi.php converts this marker into Telegram's icon_custom_emoji_id
    // field and retries with the fallback emoji if Telegram rejects the ID.
    $button['text'] = '<tg-emoji emoji-id="' . $emojiId . '">' . trim((string) $fallback) . '</tg-emoji> ' . $label;
    return $button;
}
