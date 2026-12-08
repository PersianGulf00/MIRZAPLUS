<?php
require_once __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/icons.php';
require_once dirname(__DIR__) . '/bot_menu_customization.php';
require_auth();

$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$settingKeyboard = config_get('setting', 'keyboardmain', null);
$legacyCustomerLayout = botFixedMenuCustomerRowsFromKeyboardConfig($settingKeyboard);
if (!$legacyCustomerLayout) {
    $legacyCustomerLayout = botFixedMenuCustomerDefaultLayout();
}
$customerAvailableIds = [];
foreach ($legacyCustomerLayout as $row) {
    foreach ($row as $buttonId) {
        if (!in_array($buttonId, $customerAvailableIds, true)) {
            $customerAvailableIds[] = $buttonId;
        }
    }
}
if (!$customerAvailableIds) {
    $customerAvailableIds = array_keys(botFixedMenuCustomerButtonDefinitions());
}

$customization = normalizeBotFixedMenuCustomization(config_get('setting', 'bot_fixed_menu_customization', null));
$buttonLabelTranslations = [$textbotlang];
foreach (['fa', 'en', 'ru', 'zh'] as $botLanguage) {
    $translations = require dirname(__DIR__) . '/lang/' . $botLanguage . '.php';
    if (is_array($translations)) {
        if (function_exists('bottext_apply_overrides')) {
            bottext_apply_overrides($translations, $botLanguage);
        }
        $buttonLabelTranslations[] = $translations;
    }
}
$menu = $_POST['menu'] ?? $_GET['menu'] ?? 'customer';
if (!in_array($menu, ['customer', 'admin'], true)) {
    $menu = 'customer';
}
$role = $_POST['role'] ?? $_GET['role'] ?? 'administrator';
$role = botFixedMenuAdminRoleKey($role);
if ($role === '') {
    $role = 'administrator';
}
$menuKey = botFixedMenuKey($menu, $role);
$roleQuery = $role;
$defaultLayout = $menu === 'customer'
    ? $legacyCustomerLayout
    : botFixedMenuAdminDefaultLayout($role);
$allowedIds = $menu === 'customer'
    ? $customerAvailableIds
    : array_keys(botFixedMenuAdminButtonDefinitions($role));
$menuSettings = botFixedMenuSettingsFor($customization, $menuKey);
$layout = botFixedMenuCompleteLayout($menuSettings['layout'], $allowedIds, $defaultLayout);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_post();

    if (!empty($_POST['reset_menu'])) {
        $customization['menus'][$menuKey] = ['layout' => [], 'labels' => []];
        config_set('setting', 'bot_fixed_menu_customization', json_encode($customization, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        flash('success', $textbotlang['panel']['botMenuButtonsResetDone']);
        header('Location: bot_menu_buttons.php?menu=' . rawurlencode($menu) . '&role=' . rawurlencode($roleQuery));
        exit;
    }

    $rawLayoutJson = $_POST['layout'] ?? '';
    $rawLayout = is_string($rawLayoutJson) ? json_decode($rawLayoutJson, true) : null;
    if (!is_array($rawLayout)) {
        http_response_code(422);
        die($textbotlang['panel']['botMenuButtonsLayoutInvalid']);
    }
    $savedLayout = botFixedMenuCompleteLayout($rawLayout, $allowedIds, $defaultLayout);

    $rawLabels = is_array($_POST['labels'] ?? null) ? $_POST['labels'] : [];
    $labels = [];
    foreach ($allowedIds as $buttonId) {
        $rawLabel = $rawLabels[$buttonId] ?? '';
        if (!is_string($rawLabel)) {
            http_response_code(422);
            die($textbotlang['panel']['botMenuButtonsLabelInvalid']);
        }
        $label = trim($rawLabel);
        if ($label === '') {
            continue;
        }
        $labelLength = function_exists('mb_strlen') ? mb_strlen($label, 'UTF-8') : preg_match_all('/./us', $label);
        if ($labelLength === false) {
            http_response_code(422);
            die($textbotlang['panel']['botMenuButtonsLabelInvalid']);
        }
        if ($labelLength > 64) {
            http_response_code(422);
            die($textbotlang['panel']['botMenuButtonsLabelTooLong']);
        }
        if (!botFixedMenuValidLabel($label)) {
            http_response_code(422);
            die($textbotlang['panel']['botMenuButtonsLabelInvalid']);
        }
        $labels[$buttonId] = $label;
    }

    $candidateCustomization = $customization;
    $candidateCustomization['menus'][$menuKey] = ['layout' => $savedLayout, 'labels' => $labels];
    foreach ($labels as $buttonId => $label) {
        if (botFixedMenuLabelConflict($label, $menuKey, $buttonId, $candidateCustomization, $buttonLabelTranslations, $customerAvailableIds)) {
            http_response_code(422);
            die($textbotlang['panel']['botMenuButtonsLabelConflict']);
        }
    }

    $customization = normalizeBotFixedMenuCustomization($candidateCustomization);
    config_set('setting', 'bot_fixed_menu_customization', json_encode($customization, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('success', $textbotlang['panel']['botMenuButtonsSaved']);
    header('Location: bot_menu_buttons.php?menu=' . rawurlencode($menu) . '&role=' . rawurlencode($roleQuery));
    exit;
}

$menuSettings = botFixedMenuSettingsFor($customization, $menuKey);
$layout = botFixedMenuCompleteLayout($menuSettings['layout'], $allowedIds, $defaultLayout);
$buttonDefinitions = $menu === 'customer'
    ? botFixedMenuCustomerButtonDefinitions()
    : botFixedMenuAdminButtonDefinitions($role);
$pageTitle = $textbotlang['panel']['botMenuButtonsPageTitle'];
$pageLede = $textbotlang['panel']['botMenuButtonsPageLede'];
$activeNav = 'bot_menu_buttons';
include __DIR__ . '/inc/layout_head.php';

$customerUrl = 'bot_menu_buttons.php?menu=customer';
$adminUrl = 'bot_menu_buttons.php?menu=admin&role=' . rawurlencode($roleQuery);
$initialLayoutJson = json_encode($layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($initialLayoutJson === false) {
    $initialLayoutJson = '[]';
}
?>

<style>
    .bot-menu-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 18px}
    .bot-menu-tab{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border:1px solid var(--line);border-radius:12px;color:var(--text2);text-decoration:none;background:var(--card);font-weight:700}
    .bot-menu-tab.active{color:var(--text);border-color:var(--primary);background:color-mix(in srgb,var(--primary) 14%,var(--card))}
    .bot-menu-note{margin-bottom:14px;line-height:1.8}
    .bot-menu-role{max-width:360px;margin:0 0 16px}
    .bot-menu-workspace{display:flex;flex-direction:column;gap:12px}
    .bot-menu-row{display:flex;gap:10px;align-items:stretch;flex-wrap:wrap;min-height:68px;padding:9px;border:1px dashed var(--line);border-radius:14px;background:color-mix(in srgb,var(--card) 78%,transparent)}
    .bot-menu-row:empty:after{content:attr(data-empty-label);display:flex;align-items:center;color:var(--text3);padding:8px}
    .bot-menu-button{display:grid;grid-template-columns:30px minmax(180px,1fr);gap:10px;align-items:start;flex:1 1 260px;max-width:420px;padding:12px;border:1px solid var(--line);border-radius:12px;background:var(--card);box-shadow:0 3px 12px rgba(0,0,0,.08)}
    .bot-menu-button.dragging{opacity:.45}
    .bot-menu-drag{display:flex;align-items:center;justify-content:center;width:28px;height:34px;border:1px solid var(--line);border-radius:8px;color:var(--text2);cursor:grab;user-select:none;touch-action:none}
    .bot-menu-drag:active{cursor:grabbing}
    .bot-menu-button-main{min-width:0}
    .bot-menu-default{display:block;margin:0 0 9px;font-weight:700;line-height:1.5;overflow-wrap:anywhere}
    .bot-menu-button label{display:block;margin-bottom:5px;font-size:.82rem;color:var(--text2)}
    .bot-menu-button .input{width:100%;box-sizing:border-box}
    .bot-menu-row-actions{display:flex;align-items:center;gap:7px;margin-inline-start:auto}
    .bot-menu-row-actions button{border:0;background:transparent;color:var(--text3);cursor:pointer}
    .bot-menu-row-actions button:not(:disabled){color:var(--no)}
    .bot-menu-tools{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:16px}
    .bot-menu-footer{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding-top:16px;border-top:1px solid var(--line)}
    .bot-menu-label-hint{font-size:.78rem;color:var(--text3);line-height:1.7;margin-top:4px}
    @media(max-width:640px){.bot-menu-button{max-width:none;flex-basis:100%}.bot-menu-row{gap:7px;padding:7px}}
</style>

<div class="bot-menu-tabs">
    <a class="bot-menu-tab <?= $menu === 'customer' ? 'active' : '' ?>" href="<?= $escape($customerUrl) ?>">
        <?= $escape($textbotlang['panel']['botMenuButtonsCustomerMenu']) ?>
    </a>
    <a class="bot-menu-tab <?= $menu === 'admin' ? 'active' : '' ?>" href="<?= $escape($adminUrl) ?>">
        <?= $escape($textbotlang['panel']['botMenuButtonsAdminMenu']) ?>
    </a>
</div>

<?php if ($menu === 'admin'): ?>
    <form method="GET" class="bot-menu-role">
        <input type="hidden" name="menu" value="admin">
        <label for="bot-menu-role" class="field-label"><?= $escape($textbotlang['panel']['botMenuButtonsAdminRole']) ?></label>
        <select class="select" id="bot-menu-role" name="role" onchange="this.form.submit()">
            <option value="administrator" <?= $role === 'administrator' ? 'selected' : '' ?>><?= $escape($textbotlang['panel']['botMenuButtonsRoleAdministrator']) ?></option>
            <option value="seller" <?= $role === 'seller' ? 'selected' : '' ?>><?= $escape($textbotlang['panel']['botMenuButtonsRoleSeller']) ?></option>
            <option value="support" <?= $role === 'support' ? 'selected' : '' ?>><?= $escape($textbotlang['panel']['botMenuButtonsRoleSupport']) ?></option>
        </select>
    </form>
<?php endif; ?>

<div class="notice notice-info bot-menu-note"><?= $escape($textbotlang['panel']['botMenuButtonsScopeNote']) ?></div>
<div class="notice notice-warn bot-menu-note"><?= $escape($textbotlang['panel']['botMenuButtonsTelegramLimit']) ?></div>

<div class="card fade-up" style="overflow:visible">
    <div class="card-body" style="display:flex;flex-direction:column;gap:18px">
        <form method="POST" id="bot-menu-form">
            <input type="hidden" name="_csrf" value="<?= $escape(csrf_token()) ?>">
            <input type="hidden" name="menu" value="<?= $escape($menu) ?>">
            <input type="hidden" name="role" value="<?= $escape($role) ?>">
            <input type="hidden" name="layout" id="bot-menu-layout" value="<?= $escape($initialLayoutJson) ?>">

            <h2 style="font-size:1rem;font-weight:700;margin:0 0 5px"><?= $escape($textbotlang['panel']['botMenuButtonsLayoutHeading']) ?></h2>
            <p class="field-hint" style="margin:0 0 14px"><?= $escape($textbotlang['panel']['botMenuButtonsDragHint']) ?></p>

            <div class="bot-menu-workspace" id="bot-menu-workspace">
                <?php foreach ($layout as $row): ?>
                    <div class="bot-menu-row" data-menu-row data-empty-label="<?= $escape($textbotlang['panel']['botMenuButtonsEmptyRow']) ?>">
                        <?php foreach ($row as $buttonId): ?>
                            <?php if (!isset($buttonDefinitions[$buttonId])) continue; ?>
                            <?php $defaultLabel = botFixedMenuDefaultLabel($menu, $buttonId, $textbotlang, $role); ?>
                            <?php $customLabel = $menuSettings['labels'][$buttonId] ?? ''; ?>
                            <div class="bot-menu-button" data-button-id="<?= $escape($buttonId) ?>">
                                <span class="bot-menu-drag" draggable="true" data-drag-handle title="<?= $escape($textbotlang['panel']['botMenuButtonsDragHint']) ?>" aria-label="<?= $escape($textbotlang['panel']['botMenuButtonsDragHint']) ?>">⠿</span>
                                <div class="bot-menu-button-main">
                                    <span class="bot-menu-default"><?= $escape($defaultLabel) ?></span>
                                    <label for="label-<?= $escape($buttonId) ?>"><?= $escape($textbotlang['panel']['botMenuButtonsCustomLabel']) ?></label>
                                    <input class="input" type="text" id="label-<?= $escape($buttonId) ?>" name="labels[<?= $escape($buttonId) ?>]" maxlength="64" dir="auto" value="<?= $escape($customLabel) ?>" placeholder="<?= $escape($textbotlang['panel']['botMenuButtonsLabelPlaceholder']) ?>">
                                    <div class="bot-menu-label-hint"><?= $escape($textbotlang['panel']['botMenuButtonsDefaultHint']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bot-menu-tools">
                <button type="button" class="btn btn-ghost btn-sm" id="bot-menu-add-row"><?= icon('plus', 14) ?> <?= $escape($textbotlang['panel']['botMenuButtonsAddRow']) ?></button>
            </div>

            <div class="bot-menu-footer">
                <button type="submit" class="btn btn-primary"><?= icon('check', 14) ?> <?= $escape($textbotlang['panel']['botMenuButtonsSave']) ?></button>
                <button type="submit" name="reset_menu" value="1" class="btn btn-ghost" onclick="return confirm(<?= htmlspecialchars(json_encode($textbotlang['panel']['botMenuButtonsResetConfirm'], JSON_UNESCAPED_UNICODE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>)"><?= $escape($textbotlang['panel']['botMenuButtonsReset']) ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const workspace = document.getElementById('bot-menu-workspace');
    const form = document.getElementById('bot-menu-form');
    const layoutInput = document.getElementById('bot-menu-layout');
    const addRow = document.getElementById('bot-menu-add-row');
    if (!workspace || !form || !layoutInput) return;

    let dragged = null;
    const emptyLabel = <?= json_encode($textbotlang['panel']['botMenuButtonsEmptyRow'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function updateLayout() {
        const layout = Array.from(workspace.querySelectorAll('[data-menu-row]'))
            .map(row => Array.from(row.querySelectorAll('[data-button-id]')).map(button => button.dataset.buttonId))
            .filter(row => row.length > 0);
        layoutInput.value = JSON.stringify(layout);
    }

    function cleanEmptyRows() {
        workspace.querySelectorAll('[data-menu-row]').forEach(row => {
            if (!row.querySelector('[data-button-id]') && row.dataset.userCreated !== 'true') row.remove();
        });
    }

    workspace.addEventListener('dragstart', event => {
        const handle = event.target.closest('[data-drag-handle]');
        if (!handle) return;
        dragged = handle.closest('[data-button-id]');
        if (!dragged) return;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragged.dataset.buttonId);
        setTimeout(() => dragged.classList.add('dragging'), 0);
    });

    workspace.addEventListener('dragend', () => {
        if (dragged) dragged.classList.remove('dragging');
        dragged = null;
        cleanEmptyRows();
        updateLayout();
    });

    workspace.addEventListener('dragover', event => {
        if (!dragged) return;
        const row = event.target.closest('[data-menu-row]');
        if (!row) return;
        event.preventDefault();
        const target = event.target.closest('[data-button-id]');
        if (target && target !== dragged && target.parentElement === row) {
            const rect = target.getBoundingClientRect();
            const after = event.clientY > rect.top + rect.height / 2;
            row.insertBefore(dragged, after ? target.nextSibling : target);
        } else if (event.target === row || !target) {
            row.appendChild(dragged);
        }
        updateLayout();
    });

    workspace.addEventListener('drop', event => {
        if (!dragged) return;
        const row = event.target.closest('[data-menu-row]');
        if (row && !row.contains(dragged)) row.appendChild(dragged);
        event.preventDefault();
        updateLayout();
    });

    if (addRow) {
        addRow.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'bot-menu-row';
            row.dataset.menuRow = '';
            row.dataset.userCreated = 'true';
            row.dataset.emptyLabel = emptyLabel;
            workspace.appendChild(row);
            row.scrollIntoView({behavior: 'smooth', block: 'nearest'});
        });
    }

    form.addEventListener('submit', updateLayout);
})();
</script>

<?php include __DIR__ . '/inc/layout_foot.php'; ?>
