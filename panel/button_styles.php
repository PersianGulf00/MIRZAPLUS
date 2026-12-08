<?php
require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/icons.php';
require_once dirname(__DIR__) . '/bot_button_styles.php';
require_auth();

$styleOptions = ['primary', 'success', 'danger'];
$allowedOverrideStyles = array_merge(['default'], $styleOptions);
$storedConfig = normalizeBotInlineButtonStyleConfig(config_get('setting', 'inline_button_styles', null));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_post();

    if (!empty($_POST['reset_styles'])) {
        $newConfig = ['default' => '', 'overrides' => []];
    } else {
        $defaultStyle = (string) ($_POST['default_style'] ?? '');
        if ($defaultStyle !== '' && !in_array($defaultStyle, $styleOptions, true)) {
            http_response_code(422);
            die($textbotlang['panel']['buttonStyleInvalid']);
        }

        $labels = is_array($_POST['labels'] ?? null) ? $_POST['labels'] : [];
        $styles = is_array($_POST['styles'] ?? null) ? $_POST['styles'] : [];
        $overrides = [];
        foreach ($labels as $index => $rawLabel) {
            if (!is_string($rawLabel) || !is_string($styles[$index] ?? null)) {
                continue;
            }
            $label = trim($rawLabel);
            $style = $styles[$index];
            if ($label === '' || $style === '' || !in_array($style, $allowedOverrideStyles, true)) {
                continue;
            }
            if ((function_exists('mb_strlen') ? mb_strlen($label, 'UTF-8') : strlen($label)) > 64) {
                http_response_code(422);
                die($textbotlang['panel']['buttonStyleLabelTooLong']);
            }
            $overrides[$label] = $style;
        }
        $newConfig = ['default' => $defaultStyle, 'overrides' => $overrides];
    }

    config_set('setting', 'inline_button_styles', json_encode($newConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('success', $textbotlang['panel']['buttonStyleSaved']);
    header('Location: button_styles.php');
    exit;
}

$storedConfig = normalizeBotInlineButtonStyleConfig($storedConfig);
$pageTitle = $textbotlang['panel']['buttonStylePageTitle'];
$pageLede = $textbotlang['panel']['buttonStylePageLede'];
$activeNav = 'button_styles';
include __DIR__ . '/inc/layout_head.php';

$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$styleLabel = static function ($style) use ($textbotlang) {
    return match ($style) {
        'primary' => $textbotlang['panel']['buttonStyleBlue'],
        'success' => $textbotlang['panel']['buttonStyleGreen'],
        'danger' => $textbotlang['panel']['buttonStyleRed'],
        'default' => $textbotlang['panel']['buttonStyleTelegramDefault'],
        default => $textbotlang['panel']['buttonStyleInherit'],
    };
};
$renderStyleOptions = static function ($selected, bool $allowDefault = false) use ($styleOptions, $styleLabel, $escape, $textbotlang) {
    $values = ['' => $textbotlang['panel']['buttonStyleInherit']];
    if ($allowDefault) {
        $values['default'] = $textbotlang['panel']['buttonStyleTelegramDefault'];
    }
    foreach ($styleOptions as $value) {
        $values[$value] = $styleLabel($value);
    }
    foreach ($values as $value => $label) {
        echo '<option value="' . $escape($value) . '"' . ((string) $selected === (string) $value ? ' selected' : '') . '>' . $escape($label) . '</option>';
    }
};
?>

<div class="card fade-up" style="overflow:visible">
    <div class="card-body" style="display:flex;flex-direction:column;gap:18px">
        <div class="notice notice-warn" style="line-height:1.8">
            <?= $escape($textbotlang['panel']['buttonStyleTelegramLimit']) ?>
        </div>

        <form method="POST" id="button-style-form" style="display:flex;flex-direction:column;gap:22px">
            <input type="hidden" name="_csrf" value="<?= $escape(csrf_token()) ?>">

            <div class="field">
                <label for="default-style"><?= $escape($textbotlang['panel']['buttonStyleDefaultLabel']) ?></label>
                <select id="default-style" class="select" name="default_style">
                    <?php $renderStyleOptions($storedConfig['default']); ?>
                </select>
                <div class="field-hint"><?= $escape($textbotlang['panel']['buttonStyleDefaultHelp']) ?></div>
            </div>

            <section>
                <h2 style="font-size:1rem;font-weight:700;margin:0 0 6px"><?= $escape($textbotlang['panel']['buttonStyleOverridesTitle']) ?></h2>
                <p class="field-hint" style="margin:0 0 14px"><?= $escape($textbotlang['panel']['buttonStyleOverridesHelp']) ?></p>

                <div id="button-style-rules" style="display:flex;flex-direction:column;gap:10px">
                    <?php $rules = $storedConfig['overrides'] ?: ['' => '']; ?>
                    <?php foreach ($rules as $label => $style): ?>
                        <div class="button-style-rule" style="display:grid;grid-template-columns:minmax(0,1fr) minmax(120px,.55fr) auto;gap:8px;align-items:center">
                            <input class="input" type="text" name="labels[]" maxlength="128" dir="auto"
                                placeholder="<?= $escape($textbotlang['panel']['buttonStyleLabelPlaceholder']) ?>"
                                value="<?= $escape($label) ?>">
                            <select class="select" name="styles[]">
                                <?php $renderStyleOptions($style, true); ?>
                            </select>
                            <button type="button" class="btn btn-ghost btn-sm" data-remove-style-rule
                                aria-label="<?= $escape($textbotlang['panel']['buttonStyleRemoveRule']) ?>">
                                <?= icon('close', 14) ?> <?= $escape($textbotlang['panel']['buttonStyleRemoveRule']) ?>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">
                    <button type="button" class="btn btn-ghost btn-sm" id="add-button-style-rule">
                        <?= icon('plus', 14) ?> <?= $escape($textbotlang['panel']['buttonStyleAddRule']) ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <?= icon('check', 14) ?> <?= $escape($textbotlang['panel']['buttonStyleSave']) ?>
                    </button>
                    <button type="submit" name="reset_styles" value="1" class="btn btn-ghost"
                        onclick="return confirm(<?= htmlspecialchars(json_encode($textbotlang['panel']['buttonStyleResetConfirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)">
                        <?= $escape($textbotlang['panel']['buttonStyleReset']) ?>
                    </button>
                </div>
            </section>
        </form>
    </div>
</div>

<template id="button-style-rule-template">
    <div class="button-style-rule" style="display:grid;grid-template-columns:minmax(0,1fr) minmax(120px,.55fr) auto;gap:8px;align-items:center">
        <input class="input" type="text" name="labels[]" maxlength="128" dir="auto"
            placeholder="<?= $escape($textbotlang['panel']['buttonStyleLabelPlaceholder']) ?>">
        <select class="select" name="styles[]">
            <?php $renderStyleOptions('', true); ?>
        </select>
        <button type="button" class="btn btn-ghost btn-sm" data-remove-style-rule
            aria-label="<?= $escape($textbotlang['panel']['buttonStyleRemoveRule']) ?>">
            <?= icon('close', 14) ?> <?= $escape($textbotlang['panel']['buttonStyleRemoveRule']) ?>
        </button>
    </div>
</template>

<script>
(() => {
    const list = document.getElementById('button-style-rules');
    const template = document.getElementById('button-style-rule-template');
    const add = document.getElementById('add-button-style-rule');
    if (!list || !template || !add) return;
    add.addEventListener('click', () => list.appendChild(template.content.cloneNode(true)));
    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-remove-style-rule]');
        if (remove) remove.closest('.button-style-rule')?.remove();
        if (!list.querySelector('.button-style-rule')) list.appendChild(template.content.cloneNode(true));
    });
})();
</script>

<?php include __DIR__ . '/inc/layout_foot.php'; ?>
