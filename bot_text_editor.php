<?php

require_once __DIR__ . '/bot_button_styles.php';
require_once __DIR__ . '/bot_text_emoji.php';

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

/** Match only callback payloads emitted by the bot-text editor keyboard. */
function botTextEditorIsCallbackData($data): bool
{
    if (!is_string($data)) {
        return false;
    }

    return preg_match(
        '/\\Abt_(?:close|lang:(?:fa|en|ru|zh)|details[|](?:fa|en|ru|zh)[|][A-Za-z0-9_.-]+|list[|](?:fa|en|ru|zh)|edit[|](?:fa|en|ru|zh)[|][A-Za-z0-9_.-]+)\\z/',
        $data
    ) === 1;
}

/** Compare Telegram's numeric sender id with database ids without type sensitivity. */
function botTextEditorAdminIdMatches($fromId, $adminIds): bool
{
    if (!is_scalar($fromId) || !is_array($adminIds)) {
        return false;
    }

    $fromId = (string) $fromId;
    foreach ($adminIds as $adminId) {
        if (is_scalar($adminId) && (string) $adminId === $fromId) {
            return true;
        }
    }
    return false;
}

/** Decide whether an editor callback must skip the customer-message handlers. */
function botTextEditorShouldBypassUserFlow($data, $fromId, $adminIds): bool
{
    return botTextEditorIsCallbackData($data) && botTextEditorAdminIdMatches($fromId, $adminIds);
}

function botTextEditorNormalizeLanguage($lang): string
{
    return is_string($lang) && in_array($lang, ['fa', 'en', 'ru', 'zh'], true) ? $lang : 'fa';
}

function botTextEditorHomeText(string $lang): string
{
    global $textbotlang;

    $lang = botTextEditorNormalizeLanguage($lang);
    $homeText = (string) ($textbotlang['bottext']['home_text'] ?? '');
    $languageName = (string) ($textbotlang['bottext']['langs'][$lang] ?? $lang);
    return strtr($homeText, ['{lang}' => $languageName]);
}

function botTextEditorApiResult($result): array
{
    return is_array($result) ? $result : ['ok' => false, 'description' => 'No Telegram API response.'];
}

/** Run the action represented by a bot-text editor callback query. */
function botTextEditorDispatchCallback(string $data): array
{
    global $from_id, $message_id, $textbotlang, $backadmin;

    if (!botTextEditorIsCallbackData($data)) {
        return ['ok' => false, 'description' => 'Unsupported bot-text editor callback.'];
    }

    if ($data === 'bt_close') {
        step('home', $from_id);
        deletemessage($from_id, $message_id);
        return botTextEditorApiResult(sendmessage(
            $from_id,
            $textbotlang['bottext']['msg_closed'] ?? 'Closed.',
            null,
            'HTML'
        ));
    }

    if (str_starts_with($data, 'bt_lang:')) {
        $lang = botTextEditorNormalizeLanguage(substr($data, strlen('bt_lang:')));
        step('home', $from_id);
        return botTextEditorApiResult(Editmessagetext(
            $from_id,
            $message_id,
            botTextEditorHomeText($lang),
            keyboard_list_text($lang)
        ));
    }

    $parts = explode('|', $data, 3);
    $action = $parts[0] ?? '';
    $lang = botTextEditorNormalizeLanguage($parts[1] ?? 'fa');
    $key = $parts[2] ?? '';

    if ($action === 'bt_details') {
        step('home', $from_id);
        $details = keyboard_text_button_details($lang, $key);
        if (is_array($details)) {
            return botTextEditorApiResult(Editmessagetext(
                $from_id,
                $message_id,
                $details['text'],
                $details['keyboard'],
                'HTML'
            ));
        }

        return botTextEditorApiResult(Editmessagetext(
            $from_id,
            $message_id,
            botTextEditorHomeText($lang),
            keyboard_list_text($lang)
        ));
    }

    if ($action === 'bt_list') {
        step('home', $from_id);
        return botTextEditorApiResult(Editmessagetext(
            $from_id,
            $message_id,
            botTextEditorHomeText($lang),
            keyboard_list_text($lang)
        ));
    }

    if ($action === 'bt_edit') {
        $validKey = false;
        foreach (($textbotlang['bottext']['items'] ?? []) as $item) {
            if (is_array($item) && ($item['key'] ?? null) === $key) {
                $validKey = true;
                break;
            }
        }

        if (!$validKey) {
            step('home', $from_id);
            return botTextEditorApiResult(Editmessagetext(
                $from_id,
                $message_id,
                botTextEditorHomeText($lang),
                keyboard_list_text($lang)
            ));
        }

        $botTextTranslations = $textbotlang['bottext'] ?? [];
        $editPrompt = ($textbotlang['Admin']['askNewText'] ?? 'Send the replacement text.')
            . "\n\n"
            . ($botTextTranslations['reset_hint'] ?? 'Send 0 to restore the default text.');
        if (in_array($key, bottextPremiumEmojiMessageKeys(), true)) {
            $editPrompt .= "\n\n" . ($botTextTranslations['premium_emoji_hint'] ?? '');
        }

        // A reply keyboard cannot be attached to editMessageText; send the prompt separately.
        $result = botTextEditorApiResult(sendmessage($from_id, $editPrompt, $backadmin, 'HTML'));
        if (!empty($result['ok'])) {
            deletemessage($from_id, $message_id);
            savedata('clear', 'bt_lang', $lang);
            savedata('save', 'bt_key', $key);
            step('get_new_text', $from_id);
        } else {
            step('home', $from_id);
        }
        return $result;
    }

    return ['ok' => false, 'description' => 'Unsupported bot-text editor callback.'];
}

/** Handle and acknowledge an administrator's bot-text editor callback query. */
function botTextEditorHandleAdminCallback($data): bool
{
    global $adminrulecheck, $callback_query_id, $textbotlang;

    if (($adminrulecheck['rule'] ?? null) !== 'administrator' || !botTextEditorIsCallbackData($data)) {
        return false;
    }

    $result = botTextEditorDispatchCallback($data);
    if (!empty($callback_query_id)) {
        if (empty($result['ok'])) {
            $errorDescription = (string) ($result['description'] ?? 'unknown Telegram API error');
            error_log('Bot text editor callback failed: ' . $errorDescription);
            telegram('answerCallbackQuery', [
                'callback_query_id' => $callback_query_id,
                'text' => $textbotlang['bottext']['button_action_error'] ?? 'Unable to complete the action. Please try again.',
                'show_alert' => true,
            ]);
        } else {
            telegram('answerCallbackQuery', ['callback_query_id' => $callback_query_id]);
        }
    }
    return true;
}
