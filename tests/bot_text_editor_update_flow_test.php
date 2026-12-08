<?php

require_once __DIR__ . '/../bot_text_editor.php';

function assertUpdateFlowSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function assertUpdateFlowTrue($actual, string $message): void
{
    if ($actual !== true) {
        throw new RuntimeException($message . "\nActual: " . var_export($actual, true));
    }
}

function assertUpdateFlowFalse($actual, string $message): void
{
    if ($actual !== false) {
        throw new RuntimeException($message . "\nActual: " . var_export($actual, true));
    }
}

function step($value, $fromId): void
{
    $GLOBALS['editorUpdateCalls'][] = ['step', $value, $fromId];
}

function deletemessage($chatId, $messageId): void
{
    $GLOBALS['editorUpdateCalls'][] = ['delete', $chatId, $messageId];
}

function sendmessage($chatId, $text, $keyboard, $parseMode)
{
    $GLOBALS['editorUpdateCalls'][] = ['send', $chatId, $text, $keyboard, $parseMode];
    return $GLOBALS['editorSendResult'];
}

function Editmessagetext($chatId, $messageId, $text, $keyboard, $parseMode = 'HTML')
{
    $GLOBALS['editorUpdateCalls'][] = ['edit', $chatId, $messageId, $text, $keyboard, $parseMode];
    return $GLOBALS['editorEditResult'];
}

function savedata($type, $field, $value): void
{
    $GLOBALS['editorUpdateCalls'][] = ['savedata', $type, $field, $value];
}

function keyboard_list_text($lang): string
{
    return 'list-markup:' . $lang;
}

function keyboard_text_button_details($lang, $key)
{
    if ($key !== 'textbot.sell') {
        return null;
    }
    return [
        'text' => 'Button details for ' . $lang,
        'keyboard' => 'details-markup:' . $lang,
    ];
}

function telegram($method, $data)
{
    $GLOBALS['editorUpdateCalls'][] = ['telegram', $method, $data];
    return ['ok' => true];
}

function resetEditorUpdateCalls(): void
{
    $GLOBALS['editorUpdateCalls'] = [];
    $GLOBALS['editorSendResult'] = ['ok' => true];
    $GLOBALS['editorEditResult'] = ['ok' => true];
}

$GLOBALS['editorUpdateCalls'] = [];
$GLOBALS['editorSendResult'] = ['ok' => true];
$GLOBALS['editorEditResult'] = ['ok' => true];
$GLOBALS['textbotlang'] = [
    'Admin' => ['askNewText' => 'Send the replacement text.'],
    'bottext' => [
        'home_text' => 'Editor for {lang}',
        'langs' => ['fa' => 'Persian', 'en' => 'English', 'ru' => 'Russian', 'zh' => 'Chinese'],
        'items' => [
            ['key' => 'textbot.sell'],
            ['key' => 'users.text_start'],
        ],
        'reset_hint' => 'Send 0 to restore the default.',
        'premium_emoji_hint' => 'Premium emoji hint.',
        'msg_closed' => 'Closed.',
        'button_action_error' => 'Action failed.',
    ],
];
$GLOBALS['adminrulecheck'] = ['rule' => 'administrator'];
$GLOBALS['admin_ids'] = ['123456789'];
$GLOBALS['from_id'] = 123456789;
$GLOBALS['message_id'] = 42;
$GLOBALS['callback_query_id'] = 'callback-42';
$GLOBALS['backadmin'] = 'reply-keyboard-markup';

// Recreate the callback fields decoded by botapi.php from a real Telegram update.
$update = [
    'callback_query' => [
        'id' => $GLOBALS['callback_query_id'],
        'from' => ['id' => $GLOBALS['from_id']],
        'data' => 'bt_details|fa|textbot.sell',
        'message' => ['message_id' => $GLOBALS['message_id']],
    ],
];
$datain = $update['callback_query']['data'] ?? '';
$fromId = $update['callback_query']['from']['id'] ?? 0;
$messageId = $update['message']['message_id'] ?? $update['callback_query']['message']['message_id'] ?? 0;
$GLOBALS['from_id'] = $fromId;
$GLOBALS['message_id'] = $messageId;
$GLOBALS['callback_query_id'] = $update['callback_query']['id'] ?? 0;

assertUpdateFlowTrue(
    botTextEditorShouldBypassUserFlow($datain, $fromId, $GLOBALS['admin_ids']),
    'Editor callbacks from admins must bypass customer handlers even when DB ids are strings and Telegram ids are integers.'
);
assertUpdateFlowFalse(
    botTextEditorShouldBypassUserFlow($datain, 999, $GLOBALS['admin_ids']),
    'Non-admin callbacks must not use the administrator text editor.'
);
assertUpdateFlowFalse(
    botTextEditorShouldBypassUserFlow('bt_details|bad-data', $fromId, $GLOBALS['admin_ids']),
    'Malformed payloads must not be treated as editor callbacks.'
);

assertUpdateFlowTrue(
    botTextEditorHandleAdminCallback($datain),
    'A valid administrator details callback must be handled by the production callback dispatcher.'
);
$detailsCall = null;
$callbackAck = null;
foreach ($GLOBALS['editorUpdateCalls'] as $call) {
    if ($call[0] === 'edit') {
        $detailsCall = $call;
    } elseif ($call[0] === 'telegram' && $call[1] === 'answerCallbackQuery') {
        $callbackAck = $call;
    }
}
assertUpdateFlowSame(
    ['edit', 123456789, 42, 'Button details for fa', 'details-markup:fa', 'HTML'],
    $detailsCall,
    'The details callback should edit the existing Telegram message with the selected button details.'
);
assertUpdateFlowSame(
    ['telegram', 'answerCallbackQuery', ['callback_query_id' => 'callback-42']],
    $callbackAck,
    'Successful editor callbacks must be acknowledged to Telegram.'
);

resetEditorUpdateCalls();
$listData = 'bt_list|fa';
assertUpdateFlowTrue(
    botTextEditorShouldBypassUserFlow($listData, $fromId, $GLOBALS['admin_ids']),
    'The return-to-list button must bypass customer handlers.'
);
assertUpdateFlowTrue(botTextEditorHandleAdminCallback($listData), 'The return-to-list callback must be handled.');
$listEditCall = null;
foreach ($GLOBALS['editorUpdateCalls'] as $call) {
    if ($call[0] === 'edit') {
        $listEditCall = $call;
        break;
    }
}
assertUpdateFlowSame(
    ['edit', 123456789, 42, 'Editor for Persian', 'list-markup:fa', 'HTML'],
    $listEditCall,
    'The back action must restore the language-specific list in the existing Telegram message.'
);

resetEditorUpdateCalls();
$languageData = 'bt_lang:en';
assertUpdateFlowTrue(
    botTextEditorShouldBypassUserFlow($languageData, $fromId, $GLOBALS['admin_ids']),
    'Language-switch buttons must bypass customer handlers.'
);
assertUpdateFlowTrue(botTextEditorHandleAdminCallback($languageData), 'The language-switch callback must be handled.');
$languageEditCall = null;
foreach ($GLOBALS['editorUpdateCalls'] as $call) {
    if ($call[0] === 'edit') {
        $languageEditCall = $call;
        break;
    }
}
assertUpdateFlowSame(
    ['edit', 123456789, 42, 'Editor for English', 'list-markup:en', 'HTML'],
    $languageEditCall,
    'The language selector must update the same Telegram message and its list.'
);

resetEditorUpdateCalls();
$editUpdate = $update;
$editUpdate['callback_query']['data'] = 'bt_edit|fa|textbot.sell';
$editData = $editUpdate['callback_query']['data'];
assertUpdateFlowTrue(
    botTextEditorShouldBypassUserFlow($editData, $fromId, $GLOBALS['admin_ids']),
    'The edit action must use the same callback bypass as list and details actions.'
);
assertUpdateFlowTrue(
    botTextEditorHandleAdminCallback($editData),
    'A valid administrator edit callback must start the existing text-input flow.'
);
$sendCall = null;
$editMessageCall = null;
$stepCall = null;
$deleteCall = null;
$savedataCalls = [];
foreach ($GLOBALS['editorUpdateCalls'] as $call) {
    if ($call[0] === 'send') {
        $sendCall = $call;
    } elseif ($call[0] === 'edit') {
        $editMessageCall = $call;
    } elseif ($call[0] === 'step') {
        $stepCall = $call;
    } elseif ($call[0] === 'delete') {
        $deleteCall = $call;
    } elseif ($call[0] === 'savedata') {
        $savedataCalls[] = $call;
    }
}
assertUpdateFlowSame(
    ['send', 123456789, "Send the replacement text.\n\nSend 0 to restore the default.", 'reply-keyboard-markup', 'HTML'],
    $sendCall,
    'The edit action must send a separate input prompt with the reply keyboard, not call editMessageText with an invalid reply keyboard.'
);
assertUpdateFlowSame(null, $editMessageCall, 'The edit action must not attach a reply keyboard to editMessageText.');
assertUpdateFlowSame(['step', 'get_new_text', 123456789], $stepCall, 'The existing get_new_text state must be entered only after Telegram accepts the prompt.');
assertUpdateFlowSame(['delete', 123456789, 42], $deleteCall, 'After sending the prompt, remove the stale inline editor message.');
assertUpdateFlowSame(
    [
        ['savedata', 'clear', 'bt_lang', 'fa'],
        ['savedata', 'save', 'bt_key', 'textbot.sell'],
    ],
    $savedataCalls,
    'The edit callback must save its language and dotted key through the existing Processing_value storage mechanism.'
);

resetEditorUpdateCalls();
$GLOBALS['editorSendResult'] = ['ok' => false, 'description' => 'mock send failure'];
assertUpdateFlowTrue(
    botTextEditorHandleAdminCallback($editData),
    'Failed API calls should still be handled and acknowledged as editor callbacks.'
);
$failureAck = null;
foreach ($GLOBALS['editorUpdateCalls'] as $call) {
    if ($call[0] === 'telegram' && $call[1] === 'answerCallbackQuery') {
        $failureAck = $call;
    }
}
assertUpdateFlowSame('home', $GLOBALS['editorUpdateCalls'][1][1] ?? null, 'A failed prompt send must not leave the user in edit mode.');
assertUpdateFlowSame(
    ['telegram', 'answerCallbackQuery', [
        'callback_query_id' => 'callback-42',
        'text' => 'Action failed.',
        'show_alert' => true,
    ]],
    $failureAck,
    'Telegram API failures must be surfaced instead of leaving the callback spinner hanging.'
);

$GLOBALS['adminrulecheck']['rule'] = 'Seller';
assertUpdateFlowFalse(
    botTextEditorHandleAdminCallback('bt_details|fa|textbot.sell'),
    'Non-administrator roles must not use the bot-text editor callback dispatcher.'
);

echo "Bot text editor Telegram update routing tests passed.\n";
