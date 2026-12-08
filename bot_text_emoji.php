<?php

/**
 * Editable bot-message body fields that support premium emoji insertion.
 * Button-label keys are intentionally excluded from this workflow.
 */
function bottextPremiumEmojiMessageKeys(): array
{
    return [
        'users.text_start',
        'textbot.afterPay',
        'textbot.afterText',
        'textbot.testExpired',
        'textbot.faqDesc',
        'textbot.tariffListDesc',
        'textbot.rules',
        'textbot.preInvoice',
    ];
}
