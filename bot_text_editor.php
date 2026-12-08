<?php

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

        $currentValue = preg_replace('/[\r\n\t ]+/u', ' ', trim($currentValue)) ?? trim($currentValue);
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
