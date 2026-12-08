<?php

require_once __DIR__ . '/../bot_admin_notices.php';

function assertAdminNoticeValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

assertAdminNoticeValue(false, botAdminAboutBotNoticeHidden([]), 'New admins should see the notice by default.');
assertAdminNoticeValue(false, botAdminAboutBotNoticeHidden(['hide_about_bot_notice' => '0']), 'A zero flag should keep the notice visible.');
assertAdminNoticeValue(true, botAdminAboutBotNoticeHidden(['hide_about_bot_notice' => '1']), 'A saved hide flag should suppress future notices.');
assertAdminNoticeValue(true, botAdminAboutBotNoticeHidden(['hide_about_bot_notice' => 1]), 'Integer database values should also suppress future notices.');

$markup = botAdminAboutBotNoticeMarkup([
    'btnDonate' => 'Buy license',
    'btnHideAboutBotNotice' => "Don't show me this again",
]);
assertAdminNoticeValue('https://t.me/VPNSTOREP', $markup['inline_keyboard'][0][0]['url'] ?? null, 'The existing license link should stay in place.');
assertAdminNoticeValue("Don't show me this again", $markup['inline_keyboard'][1][0]['text'] ?? null, 'The dismiss button should be below the license link.');
assertAdminNoticeValue('hide_about_bot_notice', $markup['inline_keyboard'][1][0]['callback_data'] ?? null, 'The dismiss button should use the notice-specific callback.');

$userSchema = require __DIR__ . '/../db/tables/user.php';
assertAdminNoticeValue(true, str_contains($userSchema['create'], 'hide_about_bot_notice'), 'Fresh databases should include the hide flag.');
$hideColumns = array_values(array_filter($userSchema['columns'], static fn($column) => ($column[0] ?? '') === 'hide_about_bot_notice'));
assertAdminNoticeValue(1, count($hideColumns), 'Existing databases should receive a migration for the hide flag.');
assertAdminNoticeValue(['hide_about_bot_notice', '0', 'VARCHAR(20)'], $hideColumns[0] ?? null, 'The new flag should default existing users to visible.');

foreach (['fa', 'en', 'ru', 'zh'] as $language) {
    $translations = require __DIR__ . '/../lang/' . $language . '.php';
    $label = $translations['Admin']['report']['btnHideAboutBotNotice'] ?? null;
    assertAdminNoticeValue(true, is_string($label) && trim($label) !== '', "The {$language} dismiss label should exist.");
}

assertAdminNoticeValue(
    'دیگر نشانم نده',
    (require __DIR__ . '/../lang/fa.php')['Admin']['report']['btnHideAboutBotNotice'],
    'The Persian label should match the requested wording.'
);

echo "Admin about-bot notice tests passed.\n";
