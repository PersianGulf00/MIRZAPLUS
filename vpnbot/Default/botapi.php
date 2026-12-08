<?php
require_once 'config.php';
require_once __DIR__ . '/../../bot_button_styles.php';
require_once __DIR__ . '/../../bot_catalog_buttons.php';

function agentBotMapButtonMarkup($replyMarkup, callable $handler)
{
    if (!is_string($replyMarkup) || stripos($replyMarkup, '<tg-emoji') === false) {
        return $replyMarkup;
    }
    $markup = json_decode($replyMarkup, true);
    if (!is_array($markup)) {
        return $replyMarkup;
    }
    $changed = false;
    foreach (['keyboard', 'inline_keyboard'] as $markupKey) {
        if (!isset($markup[$markupKey]) || !is_array($markup[$markupKey])) {
            continue;
        }
        foreach ($markup[$markupKey] as $rowKey => $row) {
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $buttonKey => $button) {
                if (!is_array($button) || !isset($button['text']) || !is_string($button['text'])) {
                    continue;
                }
                $updated = $handler($button);
                if ($updated !== $button) {
                    $markup[$markupKey][$rowKey][$buttonKey] = $updated;
                    $changed = true;
                }
            }
        }
    }
    if (!$changed) {
        return $replyMarkup;
    }
    $encoded = json_encode($markup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return $encoded === false ? $replyMarkup : $encoded;
}

function agentBotApplyCustomEmojiMarkup($replyMarkup)
{
    if (!function_exists('splitCustomEmojiLabel')) {
        return $replyMarkup;
    }
    return agentBotMapButtonMarkup($replyMarkup, function ($button) {
        $label = splitCustomEmojiLabel($button['text']);
        $button['text'] = $label['text'];
        if ($label['icon'] !== '' && !isset($button['icon_custom_emoji_id'])) {
            $button['icon_custom_emoji_id'] = $label['icon'];
        }
        return $button;
    });
}

function agentBotStripCustomEmojiMarkup($replyMarkup)
{
    if (!function_exists('stripCustomEmojiTags')) {
        return $replyMarkup;
    }
    return agentBotMapButtonMarkup($replyMarkup, function ($button) {
        $button['text'] = stripCustomEmojiTags($button['text']);
        unset($button['icon_custom_emoji_id']);
        return $button;
    });
}

function isTelegramChatIdEmpty($chat_id): bool
{
    if ($chat_id === null || $chat_id === false) {
        return true;
    }
    if (is_array($chat_id) || is_object($chat_id)) {
        return true;
    }
    $chat_id = trim((string) $chat_id);
    if ($chat_id === '') {
        return true;
    }
    return is_numeric($chat_id) && (int) $chat_id === 0;
}
function telegram($method, $datas = [], $botToken = null, $allowEmojiFallback = true, $allowButtonStyleFallback = true)
{
    global $ApiToken;
    if ($botToken !== null) {
        $ApiToken = $botToken;
    }
    foreach (['chat_id', 'from_chat_id'] as $chatIdKey) {
        if (array_key_exists($chatIdKey, $datas) && isTelegramChatIdEmpty($datas[$chatIdKey])) {
            return [
                'ok' => false,
                'error_code' => 400,
                'description' => 'Bad Request: chat_id is empty'
            ];
        }
    }

    $buttonStyleFallbackPayload = false;
    if ($allowButtonStyleFallback && isset($datas['reply_markup']) && is_string($datas['reply_markup'])) {
        $styleConfig = function_exists('config_get')
            ? config_get('setting', 'inline_button_styles', null)
            : null;
        $datas['reply_markup'] = applyBotInlineButtonStyles($datas['reply_markup'], $styleConfig);
        $buttonStyleFallbackPayload = stripBotInlineButtonStyles($datas['reply_markup']) !== $datas['reply_markup'];
    }

    $catalogButtonStylePayload = isset($datas['reply_markup']) && is_string($datas['reply_markup']) ? $datas : null;
    $premiumEmojiPayload = null;
    if ($allowEmojiFallback && isset($datas['reply_markup']) && is_string($datas['reply_markup']) && stripos($datas['reply_markup'], '<tg-emoji') !== false) {
        $premiumEmojiPayload = is_array($catalogButtonStylePayload) ? $catalogButtonStylePayload : $datas;
        $datas['reply_markup'] = restoreBotCatalogButtonStyles($datas['reply_markup']);
        $datas['reply_markup'] = agentBotApplyCustomEmojiMarkup($datas['reply_markup']);
    } elseif (isset($datas['reply_markup']) && is_string($datas['reply_markup'])) {
        $datas['reply_markup'] = restoreBotCatalogButtonStyles($datas['reply_markup']);
    }

    $url = "https://api.telegram.org/bot" . $ApiToken . "/" . $method;
    $ch = curl_init();
    if ($ch === false) {
        return ['ok' => false, 'description' => 'Unable to initialize cURL.'];
    }
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
    $res = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($res === false) {
        return ['ok' => false, 'description' => $curlError !== '' ? $curlError : 'Telegram request failed.'];
    }

    $decodedResponse = json_decode($res, true);
    if (!is_array($decodedResponse)) {
        return ['ok' => false, 'description' => 'Invalid response received from Telegram.'];
    }
    if (isset($decodedResponse['ok']) && !$decodedResponse['ok'] && ($decodedResponse['error_code'] ?? 0) === 400) {
        $description = (string) ($decodedResponse['description'] ?? '');
        $emojiRejected = stripos($description, 'emoji') !== false || stripos($description, 'entit') !== false;
        if ($allowEmojiFallback && $emojiRejected && is_array($premiumEmojiPayload)) {
            $retryData = $premiumEmojiPayload;
            $retryData['reply_markup'] = agentBotStripCustomEmojiMarkup($retryData['reply_markup']);
            return telegram($method, $retryData, $botToken, false, $allowButtonStyleFallback);
        }
        if ($allowButtonStyleFallback && stripos($description, 'style') !== false && $buttonStyleFallbackPayload) {
            $retryData = is_array($premiumEmojiPayload) ? $premiumEmojiPayload : $datas;
            $retryData['reply_markup'] = stripBotInlineButtonStyles($retryData['reply_markup']);
            return telegram($method, $retryData, $botToken, $allowEmojiFallback, false);
        }
    }

    return $decodedResponse;
}
function sendmessage($chat_id,$text,$keyboard,$parse_mode){
    if (isTelegramChatIdEmpty($chat_id)) {
        return ['ok' => false];
    }
    return telegram('sendmessage',[
        'chat_id' => $chat_id,
        'text' => $text,
        'reply_markup' => $keyboard,
        'parse_mode' => $parse_mode,
        
        ]);
}
function sendDocument($chat_id, $documentPath, $caption) {
        telegram('sendDocument',[
        'chat_id' => $chat_id,
        'document' => new CURLFile($documentPath),
        'caption' => $caption,
        ]);
}

function forwardMessage($chat_id,$message_id,$chat_id_user){
    telegram('forwardMessage',[
        'from_chat_id'=> $chat_id,
        'message_id'=> $message_id,
        'chat_id'=> $chat_id_user,
    ]);
}
function sendphoto($chat_id,$photoid,$caption){
    telegram('sendphoto',[
        'chat_id' => $chat_id,
        'photo'=> $photoid,
        'caption'=> $caption,
    ]);
}
function sendvideo($chat_id,$videoid,$caption){
    telegram('sendvideo',[
        'chat_id' => $chat_id,
        'video'=> $videoid,
        'caption'=> $caption,
    ]);
}
function Editmessagetext($chat_id, $message_id, $text, $keyboard,$parse_mode = 'HTML'){
    return telegram('editmessagetext', [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $text,
        'reply_markup' => $keyboard,
        'parse_mode' => $parse_mode,

    ]);
}
 function deletemessage($chat_id, $message_id){
  telegram('deletemessage', [
'chat_id' => $chat_id, 
'message_id' => $message_id,
]);
 }
function getFileddire($photoid){
  return telegram('getFile', [
'file_id' => $photoid, 
]);
 }
function pinmessage($from_id,$message_id){
  return telegram('pinChatMessage', [
'chat_id' => $from_id, 
'message_id' => $message_id, 
]);
 }
 function unpinmessage($from_id){
  return telegram('unpinAllChatMessages', [
'chat_id' => $from_id, 
]);
 }
  function answerInlineQuery($inline_query_id,$results){
  return telegram('answerInlineQuery', [
      "inline_query_id" => $inline_query_id,
        "results" => json_encode($results)
]);
 }
 function convertPersianNumbersToEnglish($string) {
    $persian_numbers = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $english_numbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    return str_replace($persian_numbers, $english_numbers, $string);
}
#-----------------------------#
$update = json_decode(file_get_contents("php://input"), true);
$from_id = $update['message']['from']['id'] ?? $update['callback_query']['from']['id'] ?? $update["inline_query"]['from']['id'] ?? 0;
$Chat_type = $update["message"]["chat"]["type"] ?? $update['callback_query']['message']['chat']['type'] ?? '';
$text = $update["message"]["text"]  ?? '';
$text =convertPersianNumbersToEnglish($text);
$text_inline = $update["callback_query"]["message"]['text'] ?? '';
$message_id = $update["message"]["message_id"] ?? $update["callback_query"]["message"]["message_id"] ?? 0;
$photo = $update["message"]["photo"] ?? 0;
$document = $update["message"]["document"] ?? 0;
$fileid = $update["message"]["document"]["file_id"] ?? 0;
$photoid = $photo ? end($photo)["file_id"] : '';
$caption = $update["message"]["caption"] ?? '';
$video = $update["message"]["video"] ?? 0;
$videoid = $video ? $video["file_id"] : 0;
$forward_from_id = $update["message"]["reply_to_message"]["forward_from"]["id"] ?? 0;
$datain = $update["callback_query"]["data"] ?? '';
$first_name = $update['message']['from']['first_name']  ?? $update["callback_query"]["from"]["first_name"] ?? $update["inline_query"]['from']['first_name'] ?? '';
$username = $update['message']['from']['username'] ?? $update['callback_query']['from']['username'] ?? $update["callback_query"]["from"]["username"] ?? 'NOT_USERNAME';
$user_phone =$update["message"]["contact"]["phone_number"] ?? 0;
$contact_id = $update["message"]["contact"]["user_id"] ?? 0;
$callback_query_id = $update["callback_query"]["id"] ?? 0;
$inline_query_id = $update["inline_query"]["id"] ?? 0;
$query = $update["inline_query"]["query"] ?? 0;