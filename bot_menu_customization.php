<?php

/**
 * Stable identities and per-menu customization for the fixed home keyboards.
 * Data-driven lists and every other workflow keyboard are intentionally left
 * alone; custom labels and layouts belong to a single menu configuration.
 */
function botFixedMenuCustomerButtonDefinitions(): array
{
    return [
        'sell' => ['source' => 'text_sell', 'path' => ['textbot', 'sell']],
        'extend' => ['source' => 'text_extend', 'path' => ['textbot', 'extend']],
        'user_test' => ['source' => 'text_usertest', 'path' => ['textbot', 'userTest']],
        'wheel_luck' => ['source' => 'text_wheel_luck', 'path' => ['textbot', 'wheelLuck']],
        'purchased_services' => ['source' => 'text_Purchased_services', 'path' => ['textbot', 'purchasedServices']],
        'account_wallet' => ['source' => 'accountwallet', 'path' => ['textbot', 'accountWallet']],
        'affiliates' => ['source' => 'text_affiliates', 'path' => ['textbot', 'affiliates']],
        'tariff_list' => ['source' => 'text_Tariff_list', 'path' => ['textbot', 'tariffList']],
        'support' => ['source' => 'text_support', 'path' => ['textbot', 'support']],
        'help' => ['source' => 'text_help', 'path' => ['textbot', 'help']],
        'agent_panel' => ['source' => 'text_agentpanel', 'path' => ['textbot', 'agentPanel']],
        'request_agent' => ['source' => 'text_requestagent', 'path' => ['textbot', 'requestAgent']],
    ];
}

function botFixedMenuCustomerDefaultLayout(): array
{
    return [
        ['sell', 'extend'],
        ['user_test', 'wheel_luck'],
        ['purchased_services', 'account_wallet'],
        ['affiliates', 'tariff_list'],
        ['support', 'help'],
        ['agent_panel', 'request_agent'],
    ];
}

function botFixedMenuAdminRoleKey($role): string
{
    if ($role === 'administrator') {
        return 'administrator';
    }
    if ($role === 'Seller' || $role === 'seller') {
        return 'seller';
    }
    if ($role === 'support') {
        return 'support';
    }
    return '';
}

function botFixedMenuAdminDefaultLayout($role): array
{
    $role = botFixedMenuAdminRoleKey($role);
    if ($role === 'administrator') {
        return [
            ['status'],
            ['management_panel', 'add_panel'],
            ['quick_set_time_price', 'quick_set_volume_price'],
            ['manage_user', 'shop_settings'],
            ['financial', 'cron_status'],
            ['support_section', 'education_section'],
            ['general_settings', 'pending_receipts'],
            ['open_bot_text'],
            ['back_to_customer'],
        ];
    }
    if ($role === 'seller') {
        return [
            ['status'],
            ['manage_user'],
            ['back_to_customer'],
        ];
    }
    if ($role === 'support') {
        return [
            ['manage_user'],
            ['back_to_customer'],
        ];
    }
    return [];
}

function botFixedMenuAdminButtonDefinitions($role): array
{
    $role = botFixedMenuAdminRoleKey($role);
    if ($role === '') {
        return [];
    }

    $definitions = [
        'status' => ['path' => ['Admin', 'Status', 'btn']],
        'management_panel' => ['path' => ['Admin', 'btnKeyboard', 'managementPanel']],
        'add_panel' => ['path' => ['Admin', 'btnKeyboard', 'addPanel']],
        'quick_set_time_price' => ['path' => ['keyboard', 'quickSetTimePrice']],
        'quick_set_volume_price' => ['path' => ['keyboard', 'quickSetVolumePrice']],
        'manage_user' => ['path' => $role === 'administrator'
            ? ['Admin', 'btnKeyboard', 'manageUser']
            : ['keyboard', 'manageUser']],
        'shop_settings' => ['path' => ['keyboard', 'shopSettings']],
        'financial' => ['path' => ['keyboard', 'financial']],
        'cron_status' => ['path' => ['keyboard', 'cronStatus']],
        'support_section' => ['path' => ['keyboard', 'supportSection']],
        'education_section' => ['path' => ['keyboard', 'educationSection']],
        'general_settings' => ['path' => ['keyboard', 'generalSettings']],
        'pending_receipts' => ['path' => ['keyboard', 'pendingReceipts']],
        'open_bot_text' => ['path' => ['bottext', 'open_button']],
        'back_to_customer' => ['path' => ['users', 'backbtn']],
    ];

    $available = [];
    foreach (botFixedMenuAdminDefaultLayout($role) as $row) {
        foreach ($row as $buttonId) {
            $available[$buttonId] = $definitions[$buttonId];
        }
    }
    return $available;
}

function botFixedMenuKey(string $menu, $role = ''): string
{
    if ($menu === 'customer') {
        return 'customer';
    }
    if ($menu === 'admin') {
        $roleKey = botFixedMenuAdminRoleKey($role);
        return $roleKey === '' ? '' : 'admin_' . $roleKey;
    }
    return '';
}

function botFixedMenuReadLabel(array $translations, array $path, string $fallback): string
{
    $value = $translations;
    foreach ($path as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $fallback;
        }
        $value = $value[$segment];
    }
    return is_string($value) && trim($value) !== '' ? $value : $fallback;
}

function botFixedMenuDefaultLabel(string $menu, string $buttonId, array $translations, $role = ''): string
{
    if ($menu === 'customer') {
        $definition = botFixedMenuCustomerButtonDefinitions()[$buttonId] ?? null;
    } elseif ($menu === 'admin') {
        $definition = botFixedMenuAdminButtonDefinitions($role)[$buttonId] ?? null;
    } else {
        $definition = null;
    }
    if (!is_array($definition) || !isset($definition['path']) || !is_array($definition['path'])) {
        return $buttonId;
    }
    return botFixedMenuReadLabel($translations, $definition['path'], $buttonId);
}

function botFixedMenuValidLabel($label): bool
{
    if (!is_string($label)) {
        return false;
    }
    $label = trim($label);
    if ($label === '' || str_starts_with($label, '/') || preg_match('/[<>\x00-\x1F\x7F]/u', $label)) {
        return false;
    }
    $length = function_exists('mb_strlen') ? mb_strlen($label, 'UTF-8') : preg_match_all('/./us', $label);
    return $length !== false && $length <= 64;
}

function botFixedMenuAllKeys(): array
{
    return ['customer', 'admin_administrator', 'admin_seller', 'admin_support'];
}

function botFixedMenuAllowedIds(string $menuKey): array
{
    if ($menuKey === 'customer') {
        return array_keys(botFixedMenuCustomerButtonDefinitions());
    }
    if ($menuKey === 'admin_administrator') {
        return array_keys(botFixedMenuAdminButtonDefinitions('administrator'));
    }
    if ($menuKey === 'admin_seller') {
        return array_keys(botFixedMenuAdminButtonDefinitions('seller'));
    }
    if ($menuKey === 'admin_support') {
        return array_keys(botFixedMenuAdminButtonDefinitions('support'));
    }
    return [];
}

function botFixedMenuNormalizeLayout($layout, array $allowedIds): array
{
    if (!is_array($layout)) {
        return [];
    }
    $allowed = array_fill_keys($allowedIds, true);
    $seen = [];
    $result = [];
    foreach ($layout as $row) {
        if (!is_array($row)) {
            continue;
        }
        $cleanRow = [];
        foreach ($row as $buttonId) {
            if (!is_string($buttonId) || !isset($allowed[$buttonId]) || isset($seen[$buttonId])) {
                continue;
            }
            $seen[$buttonId] = true;
            $cleanRow[] = $buttonId;
        }
        if ($cleanRow) {
            $result[] = $cleanRow;
        }
    }
    return $result;
}

function normalizeBotFixedMenuCustomization($config): array
{
    if (is_string($config)) {
        $config = json_decode($config, true);
    }
    if (!is_array($config)) {
        $config = [];
    }
    $rawMenus = is_array($config['menus'] ?? null) ? $config['menus'] : [];
    $menus = [];
    foreach (botFixedMenuAllKeys() as $menuKey) {
        $rawMenu = is_array($rawMenus[$menuKey] ?? null) ? $rawMenus[$menuKey] : [];
        $allowedIds = botFixedMenuAllowedIds($menuKey);
        $labels = [];
        $rawLabels = is_array($rawMenu['labels'] ?? null) ? $rawMenu['labels'] : [];
        foreach ($rawLabels as $buttonId => $label) {
            if (!is_string($buttonId) || !in_array($buttonId, $allowedIds, true) || !botFixedMenuValidLabel($label)) {
                continue;
            }
            $label = trim($label);
            $labels[$buttonId] = $label;
        }
        $menus[$menuKey] = [
            'layout' => botFixedMenuNormalizeLayout($rawMenu['layout'] ?? [], $allowedIds),
            'labels' => $labels,
        ];
    }
    return ['menus' => $menus];
}

function botFixedMenuSettingsFor(array $customization, string $menuKey): array
{
    $customization = normalizeBotFixedMenuCustomization($customization);
    return $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
}

function botFixedMenuCustomerIdFromButton(array $button): ?string
{
    $source = $button['text'] ?? null;
    if (!is_string($source)) {
        return null;
    }
    foreach (botFixedMenuCustomerButtonDefinitions() as $buttonId => $definition) {
        if ($source === $definition['source']) {
            return $buttonId;
        }
    }
    return null;
}

function botFixedMenuApplyLayoutToRows(array $rows, string $menuKey, array $customization, array $allowedIds): array
{
    $customization = normalizeBotFixedMenuCustomization($customization);
    $menuSettings = $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
    $layout = botFixedMenuNormalizeLayout($menuSettings['layout'] ?? [], $allowedIds);
    if (!$layout) {
        return $rows;
    }

    $buttonMap = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        foreach ($row as $button) {
            if (!is_array($button)) {
                continue;
            }
            $buttonId = $menuKey === 'customer'
                ? botFixedMenuCustomerIdFromButton($button)
                : ($button['_bot_fixed_button_id'] ?? null);
            if (is_string($buttonId) && in_array($buttonId, $allowedIds, true) && !array_key_exists($buttonId, $buttonMap)) {
                $buttonMap[$buttonId] = $button;
            }
        }
    }

    $orderedRows = [];
    $used = [];
    foreach ($layout as $row) {
        $orderedRow = [];
        foreach ($row as $buttonId) {
            if (isset($buttonMap[$buttonId]) && !isset($used[$buttonId])) {
                $orderedRow[] = $buttonMap[$buttonId];
                $used[$buttonId] = true;
            }
        }
        if ($orderedRow) {
            $orderedRows[] = $orderedRow;
        }
    }

    // New or unconfigured fixed buttons remain available after the saved layout.
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $unplaced = [];
        foreach ($row as $button) {
            if (!is_array($button)) {
                continue;
            }
            $buttonId = $menuKey === 'customer'
                ? botFixedMenuCustomerIdFromButton($button)
                : ($button['_bot_fixed_button_id'] ?? null);
            if (is_string($buttonId) && in_array($buttonId, $allowedIds, true) && isset($buttonMap[$buttonId]) && !isset($used[$buttonId])) {
                $unplaced[] = $buttonMap[$buttonId];
                $used[$buttonId] = true;
            }
        }
        if ($unplaced) {
            $orderedRows[] = $unplaced;
        }
    }

    // Keep non-editable entries (if a legacy keyboard contains any) automatic.
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $automatic = [];
        foreach ($row as $button) {
            if (!is_array($button)) {
                $automatic[] = $button;
                continue;
            }
            $buttonId = $menuKey === 'customer'
                ? botFixedMenuCustomerIdFromButton($button)
                : ($button['_bot_fixed_button_id'] ?? null);
            if (!is_string($buttonId) || !in_array($buttonId, $allowedIds, true)) {
                $automatic[] = $button;
            }
        }
        if ($automatic) {
            $orderedRows[] = $automatic;
        }
    }

    return $orderedRows ?: $rows;
}

function botFixedMenuCustomerRowsFromKeyboardConfig($keyboardConfig): array
{
    if (is_string($keyboardConfig)) {
        $keyboardConfig = json_decode($keyboardConfig, true);
    }
    $rows = is_array($keyboardConfig) && is_array($keyboardConfig['keyboard'] ?? null)
        ? $keyboardConfig['keyboard']
        : [];
    $result = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $cleanRow = [];
        foreach ($row as $button) {
            if (!is_array($button) || botFixedMenuCustomerIdFromButton($button) === null) {
                continue;
            }
            $cleanRow[] = botFixedMenuCustomerIdFromButton($button);
        }
        if ($cleanRow) {
            $result[] = $cleanRow;
        }
    }
    return $result;
}

function botFixedMenuCompleteLayout(array $layout, array $allowedIds, array $fallbackRows): array
{
    $layout = botFixedMenuNormalizeLayout($layout, $allowedIds);
    $seen = [];
    foreach ($layout as $row) {
        foreach ($row as $buttonId) {
            $seen[$buttonId] = true;
        }
    }
    foreach (botFixedMenuNormalizeLayout($fallbackRows, $allowedIds) as $row) {
        $missing = [];
        foreach ($row as $buttonId) {
            if (!isset($seen[$buttonId])) {
                $missing[] = $buttonId;
                $seen[$buttonId] = true;
            }
        }
        if ($missing) {
            $layout[] = $missing;
        }
    }
    $remaining = [];
    foreach ($allowedIds as $buttonId) {
        if (!isset($seen[$buttonId])) {
            $remaining[] = $buttonId;
        }
    }
    if ($remaining) {
        $layout[] = $remaining;
    }
    return $layout;
}

function botFixedMenuBuildAdminRows($role, array $translations, array $customization): array
{
    $customization = normalizeBotFixedMenuCustomization($customization);
    $roleKey = botFixedMenuAdminRoleKey($role);
    if ($roleKey === '') {
        return [];
    }
    $menuKey = botFixedMenuKey('admin', $roleKey);
    $definitions = botFixedMenuAdminButtonDefinitions($roleKey);
    $rows = [];
    foreach (botFixedMenuAdminDefaultLayout($roleKey) as $layoutRow) {
        $row = [];
        foreach ($layoutRow as $buttonId) {
            if (!isset($definitions[$buttonId])) {
                continue;
            }
            $row[] = [
                'text' => botFixedMenuDefaultLabel('admin', $buttonId, $translations, $roleKey),
                '_bot_fixed_button_id' => $buttonId,
            ];
        }
        if ($row) {
            $rows[] = $row;
        }
    }
    $rows = botFixedMenuApplyLayoutToRows($rows, $menuKey, $customization, array_keys($definitions));
    $menuSettings = $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
    foreach ($rows as $rowIndex => $row) {
        foreach ($row as $buttonIndex => $button) {
            $buttonId = $button['_bot_fixed_button_id'] ?? null;
            if (is_string($buttonId) && isset($menuSettings['labels'][$buttonId])) {
                $button['text'] = $menuSettings['labels'][$buttonId];
            }
            unset($button['_bot_fixed_button_id']);
            $rows[$rowIndex][$buttonIndex] = $button;
        }
    }
    return $rows;
}

function botFixedMenuTranslationSets(array $translations): array
{
    if (isset($translations['textbot']) || isset($translations['Admin'])) {
        return [$translations];
    }
    $sets = [];
    foreach ($translations as $translationSet) {
        if (is_array($translationSet)) {
            $sets[] = $translationSet;
        }
    }
    return $sets ?: [$translations];
}

function botFixedMenuLabelConflict(
    string $label,
    string $targetMenuKey,
    string $targetButtonId,
    array $customization,
    array $translations,
    array $customerAvailableIds = []
): bool {
    $customization = normalizeBotFixedMenuCustomization($customization);
    $menusToCheck = ['customer'];
    foreach (['admin_administrator', 'admin_seller', 'admin_support'] as $adminMenuKey) {
        $menusToCheck[] = $adminMenuKey;
    }

    foreach (botFixedMenuTranslationSets($translations) as $translationSet) {
        foreach ($menusToCheck as $menuKey) {
            $role = match ($menuKey) {
                'admin_administrator' => 'administrator',
                'admin_seller' => 'seller',
                'admin_support' => 'support',
                default => '',
            };
            $buttonIds = $menuKey === 'customer'
                ? ($customerAvailableIds ?: array_keys(botFixedMenuCustomerButtonDefinitions()))
                : botFixedMenuAllowedIds($menuKey);
            $menuSettings = $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
            foreach ($buttonIds as $buttonId) {
                if ($menuKey === $targetMenuKey && $buttonId === $targetButtonId) {
                    continue;
                }
                if (str_starts_with($menuKey, 'admin_') && str_starts_with($targetMenuKey, 'admin_') && $buttonId === $targetButtonId) {
                    continue;
                }
                $otherLabel = $menuSettings['labels'][$buttonId]
                    ?? botFixedMenuDefaultLabel($menuKey === 'customer' ? 'customer' : 'admin', $buttonId, $translationSet, $role);
                if (is_string($otherLabel) && $otherLabel === $label) {
                    return true;
                }
            }
        }
    }
    return false;
}

function botFixedMenuNormalizeIncomingText($text, array $translations, array $customization, $adminRole = '')
{
    if (!is_string($text) || $text === '') {
        return $text;
    }
    $customization = normalizeBotFixedMenuCustomization($customization);
    $menusToCheck = ['customer'];
    $roleKey = botFixedMenuAdminRoleKey($adminRole);
    if ($roleKey !== '') {
        $menusToCheck[] = botFixedMenuKey('admin', $roleKey);
    }

    $matches = [];
    foreach ($menusToCheck as $menuKey) {
        $menuSettings = $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
        $menu = $menuKey === 'customer' ? 'customer' : 'admin';
        $role = $menu === 'admin' ? $roleKey : '';
        foreach ($menuSettings['labels'] as $buttonId => $customLabel) {
            if ($customLabel !== $text) {
                continue;
            }
            $matches[] = [
                'menuKey' => $menuKey,
                'buttonId' => $buttonId,
                'default' => botFixedMenuDefaultLabel($menu, $buttonId, $translations, $role),
            ];
        }
    }
    if (count($matches) !== 1) {
        return $text;
    }

    $match = $matches[0];
    $menusToCheck = ['customer'];
    if ($roleKey !== '') {
        $menusToCheck[] = botFixedMenuKey('admin', $roleKey);
    }
    foreach ($menusToCheck as $menuKey) {
        $menu = $menuKey === 'customer' ? 'customer' : 'admin';
        $role = $menu === 'admin' ? $roleKey : '';
        $menuSettings = $customization['menus'][$menuKey] ?? ['layout' => [], 'labels' => []];
        $buttonIds = $menuKey === 'customer'
            ? array_keys(botFixedMenuCustomerButtonDefinitions())
            : botFixedMenuAllowedIds($menuKey);
        foreach ($buttonIds as $buttonId) {
            if ($menuKey === $match['menuKey'] && $buttonId === $match['buttonId']) {
                continue;
            }
            $otherLabel = $menuSettings['labels'][$buttonId]
                ?? botFixedMenuDefaultLabel($menu, $buttonId, $translations, $role);
            if ($otherLabel === $text) {
                return $text;
            }
        }
    }
    return $match['default'];
}
