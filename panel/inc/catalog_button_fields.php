<?php
$catalogAppearanceIdPrefix = $catalogAppearanceIdPrefix ?? 'catalog';
$catalogAppearanceValues = is_array($catalogAppearanceValues ?? null) ? $catalogAppearanceValues : [];
$catalogAppearanceStyle = (string) ($catalogAppearanceValues['button_style'] ?? '');
$catalogAppearanceEmojiId = (string) ($catalogAppearanceValues['button_custom_emoji_id'] ?? '');
$catalogAppearanceFallback = (string) ($catalogAppearanceValues['button_emoji_fallback'] ?? '');
?>
<div class="field full">
  <label for="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_style"><?= htmlspecialchars($textbotlang['panel']['catalogButtonStyleLabel']) ?></label>
  <select name="button_style" id="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_style" class="select">
    <option value=""<?= $catalogAppearanceStyle === '' ? ' selected' : '' ?>><?= htmlspecialchars($textbotlang['panel']['catalogButtonColorDefault']) ?></option>
    <option value="primary"<?= $catalogAppearanceStyle === 'primary' ? ' selected' : '' ?>><?= htmlspecialchars($textbotlang['panel']['catalogButtonColorBlue']) ?></option>
    <option value="success"<?= $catalogAppearanceStyle === 'success' ? ' selected' : '' ?>><?= htmlspecialchars($textbotlang['panel']['catalogButtonColorGreen']) ?></option>
    <option value="danger"<?= $catalogAppearanceStyle === 'danger' ? ' selected' : '' ?>><?= htmlspecialchars($textbotlang['panel']['catalogButtonColorRed']) ?></option>
  </select>
</div>
<div class="field">
  <label for="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_custom_emoji_id"><?= htmlspecialchars($textbotlang['panel']['catalogButtonEmojiId']) ?></label>
  <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="64" name="button_custom_emoji_id" id="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_custom_emoji_id" class="input" value="<?= htmlspecialchars($catalogAppearanceEmojiId) ?>" placeholder="1234567890123456789">
</div>
<div class="field">
  <label for="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_emoji_fallback"><?= htmlspecialchars($textbotlang['panel']['catalogButtonEmojiFallback']) ?></label>
  <input type="text" maxlength="16" name="button_emoji_fallback" id="<?= htmlspecialchars($catalogAppearanceIdPrefix) ?>_button_emoji_fallback" class="input" value="<?= htmlspecialchars($catalogAppearanceFallback) ?>" placeholder="✨">
</div>
<p class="field full" style="margin:0;font-size:.8rem;color:var(--mute)"><?= htmlspecialchars($textbotlang['panel']['catalogButtonAppearanceHelp']) ?></p>
