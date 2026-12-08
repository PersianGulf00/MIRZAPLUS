<?php

function botAdminAboutBotNoticeHidden($user): bool
{
    return is_array($user) && (string) ($user['hide_about_bot_notice'] ?? '0') === '1';
}

function botAdminAboutBotNoticeMarkup(array $reportTranslations): array
{
    return [
        'inline_keyboard' => [
            [[
                'text' => (string) ($reportTranslations['btnDonate'] ?? ''),
                'url' => 'https://t.me/VPNSTOREP',
            ]],
            [[
                'text' => (string) ($reportTranslations['btnHideAboutBotNotice'] ?? ''),
                'callback_data' => 'hide_about_bot_notice',
            ]],
        ],
    ];
}
