<?php

require_once __DIR__ . '/bot_button_styles.php';

/**
 * Resolve a dotted key in a language catalog for the Telegram text-editor menu.
 */
function bottextEditorValueAtPath(array $texts, string $path): ?string
{
    $value = $texts;
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return null;
        }
        $value = $value[$segment];
    }
    return is_string($value) ? $value : null;
}

/** Load a language catalog with the same effective overrides used by the bot. */
function bottextEditorLanguageTexts(string $lang): ?array
{
    if (!in_array($lang, ['fa', 'en', 'ru', 'zh'], true)) {
        return null;
    }

    $languageFile = __DIR__ . '/lang/' . $lang . '.php';
    if (!is_file($languageFile)) {
        return null;
    }

    $defaults = require $languageFile;
    if (!is_array($defaults)) {
        return null;
    }

    $languageOverrideFile = __DIR__ . '/lang/override/' . $lang . '.php';
    if (is_file($languageOverrideFile)) {
        $languageOverrides = include $languageOverrideFile;
        if (is_array($languageOverrides)) {
            $defaults = array_replace_recursive($defaults, $languageOverrides);
        }
    }

    $current = $defaults;
    if (function_exists('bottext_apply_overrides')) {
        $savedEmojiLabels = function_exists('customEmojiLabels') ? customEmojiLabels() : null;
        bottext_apply_overrides($current, $lang);
        if (is_array($savedEmojiLabels) && function_exists('customEmojiLabels')) {
            customEmojiLabels($savedEmojiLabels);
        }
    }

    return ['defaults' => $defaults, 'current' => $current];
}

/**
 * Replace premium-emoji HTML with its ordinary-emoji fallback for button text.
 * Telegram does not parse HTML inside inline-keyboard button labels.
 */
function bottextEditorFallbackButtonLabel(string $value): string
{
    $value = preg_replace_callback(
        '#<tg-emoji\b[^>]*>(.*?)</tg-emoji>#isu',
        static function (array $match): string {
            return strip_tags($match[1]);
        },
        $value
    ) ?? $value;
    $value = preg_replace('#</?tg-emoji\b[^>]*>#isu', '', $value) ?? $value;
    $value = strip_tags($value);
    $value = preg_replace('/[\r\n\t ]+/u', ' ', $value) ?? preg_replace('/[\r\n\t ]+/', ' ', $value);
    return trim($value);
}

/**
 * Escape a button label for a message using HTML parse mode while retaining
 * valid Telegram custom-emoji entities. Telegram's API wrapper can then fall
 * back to each entity's ordinary emoji if premium emoji are unavailable.
 */
function bottextEditorSafeHtmlButtonLabel(string $value): string
{
    $value = preg_replace('/[\r\n\t ]+/u', ' ', trim($value)) ?? trim($value);
    $pattern = '#(<tg-emoji\b[^>]*\bemoji-id\s*=\s*"\d+"[^>]*>.*?</tg-emoji>)#isu';
    $segments = preg_split($pattern, $value, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($segments)) {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    $html = '';
    foreach ($segments as $segment) {
        if (preg_match('#^<tg-emoji\b[^>]*\bemoji-id\s*=\s*"(\d+)"[^>]*>(.*?)</tg-emoji>$#isu', $segment, $match)) {
            $fallback = htmlspecialchars(strip_tags($match[2]), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= '<tg-emoji emoji-id="' . $match[1] . '">' . $fallback . '</tg-emoji>';
            continue;
        }

        // Strip malformed/unpaired custom-emoji tags instead of exposing their markup.
        $segment = preg_replace('#</?tg-emoji\b[^>]*>#isu', '', $segment) ?? $segment;
        $html .= htmlspecialchars($segment, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    return $html;
}

/**
 * Resolve the same effective color style that the Telegram payload helper uses.
 */
function bottextEditorEffectiveInlineButtonStyle(string $label, $styleConfig, string $buttonStyle = ''): string
{
    $styleConfig = normalizeBotInlineButtonStyleConfig($styleConfig);
    $styleLabel = botInlineButtonStyleLabel($label);
    if ($styleLabel !== '' && array_key_exists($styleLabel, $styleConfig['overrides'])) {
        $override = $styleConfig['overrides'][$styleLabel];
        return $override === 'default' ? '' : (botInlineButtonStyleIsValid($override) ? $override : '');
    }
    if (botInlineButtonStyleIsValid($buttonStyle)) {
        return $buttonStyle;
    }
    return botInlineButtonStyleIsValid($styleConfig['default']) ? $styleConfig['default'] : '';
}

/** Build the details message and its edit/back actions for one button label. */
function bottextEditorBuildButtonDetails(
    array $translations,
    string $actionLabel,
    string $currentLabel,
    string $colorLabel,
    string $lang,
    string $key
): array {
    $translation = static function (string $name, string $fallback) use ($translations): string {
        return is_string($translations[$name] ?? null) ? $translations[$name] : $fallback;
    };
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $detailsText = '<b>' . $escape($translation('button_details_title', 'Button details')) . '</b>' . "\n\n"
        . '<b>' . $escape($translation('button_action_label', 'Action')) . ':</b> ' . $escape($actionLabel) . "\n"
        . '<b>' . $escape($translation('button_name_label', 'Current button name')) . ':</b> '
        . bottextEditorSafeHtmlButtonLabel($currentLabel) . "\n"
        . '<b>' . $escape($translation('button_color_label', 'Button color')) . ':</b> ' . $escape($colorLabel);

    $keyboard = json_encode([
        'inline_keyboard' => [
            [[
                'text' => $translation('edit_button_text', '✏️ Edit button text'),
                'callback_data' => "bt_edit|{$lang}|{$key}",
            ]],
            [[
                'text' => $translation('button_details_back', '↩️ Back to list'),
                'callback_data' => "bt_list|{$lang}",
            ]],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    return [
        'text' => $detailsText,
        'keyboard' => $keyboard === false ? '{"inline_keyboard":[]}' : $keyboard,
    ];
}

/**
 * Append the customized label to marked button entries without changing the
 * static descriptions of longer message-text entries.
 */
function bottextEditorItemsWithCurrentButtonLabels(
    array $items,
    array $defaults,
    array $current,
    int $maxButtonTextLength = 64
): array {
    foreach ($items as $index => $item) {
        if (!is_array($item)
            || empty($item['show_current'])
            || !is_string($item['key'] ?? null)
            || !is_string($item['label'] ?? null)
        ) {
            continue;
        }

        $defaultValue = bottextEditorValueAtPath($defaults, $item['key']);
        $currentValue = bottextEditorValueAtPath($current, $item['key']);
        if ($defaultValue === null || $currentValue === null || $currentValue === $defaultValue) {
            continue;
        }

        $currentValue = bottextEditorFallbackButtonLabel($currentValue);
        $prefix = rtrim($item['label']) . ' → ';
        $remainingLength = max(0, $maxButtonTextLength - mb_strlen($prefix, 'UTF-8'));
        if ($remainingLength === 0) {
            $items[$index]['label'] = mb_substr($item['label'], 0, $maxButtonTextLength, 'UTF-8');
            continue;
        }

        if (mb_strlen($currentValue, 'UTF-8') > $remainingLength) {
            $currentValue = $remainingLength === 1
                ? '…'
                : mb_substr($currentValue, 0, $remainingLength - 1, 'UTF-8') . '…';
        }
        $items[$index]['label'] = $prefix . $currentValue;
    }
    return $items;
}
