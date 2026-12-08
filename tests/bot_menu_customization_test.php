<?php

require_once __DIR__ . '/../bot_menu_customization.php';

function assertMenuValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

$translations = [
    'textbot' => [
        'sell' => 'Buy',
        'extend' => 'Extend',
        'userTest' => 'Free test',
        'wheelLuck' => 'Lucky wheel',
        'purchasedServices' => 'My services',
        'accountWallet' => 'Wallet',
        'affiliates' => 'Affiliates',
        'tariffList' => 'Plans',
        'support' => 'Support',
        'help' => 'Help',
        'agentPanel' => 'Agent panel',
        'requestAgent' => 'Become an agent',
    ],
    'Admin' => [
        'Status' => ['btn' => 'Statistics'],
        'btnKeyboard' => [
            'managementPanel' => 'Manage panels',
            'addPanel' => 'Add panel',
            'manageUser' => 'Manage users',
        ],
    ],
    'keyboard' => [
        'quickSetTimePrice' => 'Set time price',
        'quickSetVolumePrice' => 'Set volume price',
        'manageUser' => 'Manage users',
        'shopSettings' => 'Shop settings',
        'financial' => 'Finance',
        'cronStatus' => 'Cron status',
        'supportSection' => 'Support',
        'educationSection' => 'Education',
        'generalSettings' => 'Settings',
        'pendingReceipts' => 'Pending receipts',
    ],
    'bottext' => ['open_button' => 'Edit bot text'],
    'users' => ['backbtn' => 'Back to user menu'],
];

$config = normalizeBotFixedMenuCustomization([
    'menus' => [
        'customer' => [
            'layout' => [['extend', 'sell', 'sell', 'not_a_button', 'add_panel'], ['help']],
            'labels' => [
                'sell' => 'Order now',
                'help' => '<tg-emoji emoji-id="9">Help</tg-emoji>',
                'missing' => 'Ignored',
            ],
        ],
        'admin_administrator' => [
            'layout' => [['add_panel'], ['status']],
            'labels' => ['status' => 'Overview'],
        ],
        'admin_seller' => [
            'layout' => [['manage_user', 'management_panel']],
            'labels' => ['manage_user' => 'Team'],
        ],
    ],
]);

assertMenuValue([['extend', 'sell'], ['help']], $config['menus']['customer']['layout'], 'Menu layouts should discard duplicate and unknown button identities.');
assertMenuValue(['sell' => 'Order now'], $config['menus']['customer']['labels'], 'Invalid markup and unknown button labels must be discarded.');
assertMenuValue([['add_panel'], ['status']], $config['menus']['admin_administrator']['layout'], 'Admin layout should be stored independently from the customer menu.');
assertMenuValue([['manage_user']], $config['menus']['admin_seller']['layout'], 'Buttons cannot be moved from the administrator flow into a seller menu.');

$customerRows = [
    [['text' => 'text_sell'], ['text' => 'text_extend']],
    [['text' => 'text_usertest'], ['text' => 'text_help']],
    [['text' => 'automatic_entry', 'callback_data' => 'data']],
];
$customerRows = botFixedMenuApplyLayoutToRows(
    $customerRows,
    'customer',
    $config,
    array_keys(botFixedMenuCustomerButtonDefinitions())
);
assertMenuValue([['text' => 'text_extend'], ['text' => 'text_sell']], $customerRows[0], 'Customer fixed buttons should follow their saved row placement.');
assertMenuValue([['text' => 'text_help']], $customerRows[1], 'A customer action should be placed by its stable identity.');
assertMenuValue([['text' => 'text_usertest']], $customerRows[2], 'Unconfigured fixed buttons should remain available after the saved arrangement.');
assertMenuValue('automatic_entry', $customerRows[3][0]['text'] ?? null, 'Non-editable legacy entries must remain outside the fixed-button layout.');

$adminRows = botFixedMenuBuildAdminRows('administrator', $translations, $config);
assertMenuValue('Add panel', $adminRows[0][0]['text'] ?? null, 'Admin action labels should use their localized defaults when not overridden.');
assertMenuValue(false, array_key_exists('_bot_fixed_button_id', $adminRows[0][0] ?? []), 'Internal identities must not leak into Telegram reply markup.');
assertMenuValue('Overview', $adminRows[1][0]['text'] ?? null, 'Admin custom labels should be applied by stable button identity.');
assertMenuValue('Manage panels', $adminRows[2][0]['text'] ?? null, 'Unplaced admin actions should be retained automatically.');
assertMenuValue('Edit bot text', $adminRows[8][0]['text'] ?? null, 'Every fixed admin action should remain present after reordering.');

$sellerRows = botFixedMenuBuildAdminRows('Seller', $translations, $config);
assertMenuValue('Team', $sellerRows[0][0]['text'] ?? null, 'Telegram-admin role menus should have their own saved customization.');

$englishTranslations = $translations;
$englishTranslations['textbot']['sell'] = 'Purchase';
assertMenuValue(
    'Purchase',
    botFixedMenuNormalizeIncomingText('Order now', $englishTranslations, $config, ''),
    'One saved customer label should dispatch through the translated action for any bot language.'
);
assertMenuValue(
    'Statistics',
    botFixedMenuNormalizeIncomingText('Overview', $translations, $config, 'administrator'),
    'Customized admin labels should map back to their stable localized dispatch text.'
);
assertMenuValue(
    'Manage users',
    botFixedMenuNormalizeIncomingText('Team', $translations, $config, 'Seller'),
    'Telegram-admin role-specific custom labels should map back to their action text.'
);
$ambiguous = normalizeBotFixedMenuCustomization([
    'menus' => ['customer' => ['labels' => ['sell' => 'Support']]],
]);
assertMenuValue(
    'Support',
    botFixedMenuNormalizeIncomingText('Support', $translations, $ambiguous, ''),
    'A custom label that collides with another customer action must not be guessed.'
);

$complete = botFixedMenuCompleteLayout([['help']], ['sell', 'help', 'extend'], [['sell'], ['extend']]);
assertMenuValue([['help'], ['sell'], ['extend']], $complete, 'Saving a layout must not remove fixed buttons.');

assertMenuValue(true, botFixedMenuValidLabel('Buy now 🚀'), 'Plain Unicode button labels should be accepted.');
assertMenuValue(false, botFixedMenuValidLabel('<b>Buy</b>'), 'Markup must not be accepted as a button label.');
assertMenuValue(false, botFixedMenuValidLabel('<tg-emoji emoji-id="9">✨</tg-emoji>'), 'Premium emoji markup is not allowed in button labels.');
assertMenuValue(false, botFixedMenuValidLabel('/start'), 'Slash commands must remain distinct from menu labels.');
assertMenuValue(false, botFixedMenuValidLabel("Line one\nLine two"), 'Button labels must remain single-line.');
assertMenuValue(false, botFixedMenuValidLabel(str_repeat('a', 65)), 'Labels over Telegram’s 64-character limit must be rejected.');
assertMenuValue(
    true,
    botFixedMenuLabelConflict('Support', 'customer', 'sell', $config, $translations, array_keys(botFixedMenuCustomerButtonDefinitions())),
    'A custom label matching another fixed action should be rejected to keep text-based dispatch unambiguous.'
);
$alternateLanguage = $translations;
$alternateLanguage['textbot']['support'] = 'Buy now';
assertMenuValue(
    true,
    botFixedMenuLabelConflict('Buy now', 'customer', 'sell', $config, [$translations, $alternateLanguage], array_keys(botFixedMenuCustomerButtonDefinitions())),
    'Labels must not collide with another button default in any supported bot language.'
);

$languageIndependent = normalizeBotFixedMenuCustomization([
    'menus' => ['customer' => ['labels' => ['sell' => 'Shop']]],
]);
assertMenuValue('Shop', botFixedMenuSettingsFor($languageIndependent, 'customer')['labels']['sell'], 'Stored custom labels should be shared, not keyed by locale.');

foreach (['fa', 'en', 'ru', 'zh'] as $language) {
    $localized = require __DIR__ . '/../lang/' . $language . '.php';
    foreach (array_keys(botFixedMenuCustomerButtonDefinitions()) as $buttonId) {
        assertMenuValue(false, botFixedMenuDefaultLabel('customer', $buttonId, $localized) === $buttonId, "Customer default label {$buttonId} should exist in {$language}.");
    }
    foreach (['administrator', 'seller', 'support'] as $role) {
        foreach (array_keys(botFixedMenuAdminButtonDefinitions($role)) as $buttonId) {
            assertMenuValue(false, botFixedMenuDefaultLabel('admin', $buttonId, $localized, $role) === $buttonId, "Admin default label {$buttonId} should exist for {$role} in {$language}.");
        }
    }
}

echo "Bot menu customization tests passed.\n";
