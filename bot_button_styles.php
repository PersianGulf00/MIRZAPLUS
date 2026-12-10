<?php

/**
 * Telegram inline buttons accept only the fixed styles listed here. These are
 * not arbitrary CSS colors; Telegram's clients render the final colors.
 */
function botInlineButtonStyleIsValid($style): bool
{
    return is_string($style) && in_array($style, ['primary', 'success', 'danger'], true);
}

/** Normalize a stored JSON/object config so old or malformed values are safe. */
function normalizeBotInlineButtonStyleConfig($config): array
{
    if (is_string($config)) {
        $config = json_decode($config, true);
    }
    if (!is_array($config)) {
        return ['default' => '', 'overrides' => []];
    }

    $default = botInlineButtonStyleIsValid($config['default'] ?? null) ? $config['default'] : '';
    $rawOverrides = $config['overrides'] ?? [];
    $overrides = [];
    if (is_array($rawOverrides)) {
        foreach ($rawOverrides as $label => $style) {
            if (!is_string($label) && !is_int($label)) {
                continue;
            }
            $label = trim((string) $label);
            $labelLength = function_exists('mb_strlen')
                ? mb_strlen($label, 'UTF-8')
                : preg_match_all('/./us', $label);
            if ($label === '' || $labelLength === false || $labelLength > 64) {
                continue;
            }
            if ($style === 'default' || botInlineButtonStyleIsValid($style)) {
                $overrides[$label] = $style;
            }
        }
    }

    return ['default' => $default, 'overrides' => $overrides];
}

/** Return the visible fallback text used to match a button label. */
function botInlineButtonStyleLabel(string $text): string
{
    if (function_exists('customEmojiLabelText')) {
        $text = customEmojiLabelText($text);
    } elseif (stripos($text, '<tg-emoji') !== false) {
        $stripped = preg_replace('#<tg-emoji\b[^>]*>(.*?)</tg-emoji>#isu', '$1', $text);
        if (is_string($stripped)) {
            $text = $stripped;
        }
    }

    return trim($text);
}

/** Apply a default inline-button style and exact-label overrides to JSON markup. */
function applyBotInlineButtonStyles($replyMarkup, $config): string
{
    if (!is_string($replyMarkup) || $replyMarkup === '') {
        return is_string($replyMarkup) ? $replyMarkup : '';
    }

    $markup = json_decode($replyMarkup, true);
    if (!is_array($markup) || !isset($markup['inline_keyboard']) || !is_array($markup['inline_keyboard'])) {
        return $replyMarkup;
    }

    $config = normalizeBotInlineButtonStyleConfig($config);
    $defaultStyle = $config['default'];
    $overrides = $config['overrides'];
    $changed = false;

    foreach ($markup['inline_keyboard'] as $rowIndex => $row) {
        if (!is_array($row)) {
            continue;
        }
        foreach ($row as $buttonIndex => $button) {
            if (!is_array($button) || !isset($button['text']) || !is_string($button['text'])) {
                continue;
            }

            if (array_key_exists('style', $button) && !botInlineButtonStyleIsValid($button['style'])) {
                unset($button['style']);
                $changed = true;
            }

            $label = botInlineButtonStyleLabel($button['text']);
            if ($label !== '' && array_key_exists($label, $overrides)) {
                $style = $overrides[$label];
                if ($style === 'default') {
                    if (array_key_exists('style', $button)) {
                        unset($button['style']);
                        $changed = true;
                    }
                } elseif (botInlineButtonStyleIsValid($style) && ($button['style'] ?? null) !== $style) {
                    $button['style'] = $style;
                    $changed = true;
                }
            } elseif ($defaultStyle !== '' && !botInlineButtonStyleIsValid($button['style'] ?? null)) {
                $button['style'] = $defaultStyle;
                $changed = true;
            }

            $markup['inline_keyboard'][$rowIndex][$buttonIndex] = $button;
        }
    }

    if (!$changed) {
        return $replyMarkup;
    }
    $encoded = json_encode($markup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? $replyMarkup : $encoded;
}

/** Remove all styles for a one-time fallback if Telegram rejects the field. */
function stripBotInlineButtonStyles($replyMarkup): string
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
            if (is_array($button) && (array_key_exists('style', $button) || array_key_exists('_bot_catalog_style', $button))) {
                unset($button['style'], $button['_bot_catalog_style']);
                $markup['inline_keyboard'][$rowIndex][$buttonIndex] = $button;
                $changed = true;
            }
        }
    }

    if (!$changed) {
        return $replyMarkup;
    }
    $encoded = json_encode($markup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? $replyMarkup : $encoded;
}
