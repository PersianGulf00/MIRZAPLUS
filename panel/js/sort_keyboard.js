(() => {
    'use strict';

    const root = document.getElementById('root');
    if (!root) return;

    const colorOptions = [
        { value: '', label: 'Default', swatch: 'default' },
        { value: 'primary', label: 'Blue', swatch: 'primary' },
        { value: 'success', label: 'Green', swatch: 'success' },
        { value: 'danger', label: 'Red', swatch: 'danger' },
    ];

    let nextId = 0;
    const makeId = (prefix) => `${prefix}-${++nextId}`;
    const clone = (value) => JSON.parse(JSON.stringify(value));
    const state = {
        labels: {},
        rows: [],
        available: [],
        initialLayout: [],
        loading: true,
        saving: false,
        error: '',
        notice: '',
        noticeTimer: null,
        dialog: null,
        dragSource: null,
    };

    function makeButton(data) {
        return { id: makeId('button'), data: clone(data) };
    }

    function normalizeRows(value) {
        if (!Array.isArray(value)) return [];
        return value.map((row) => {
            if (!Array.isArray(row)) return [];
            return row.filter((button) => button && typeof button === 'object' && typeof button.text === 'string' && button.text.trim() !== '')
                .map((button) => clone(button));
        }).filter((row) => row.length > 0);
    }

    function normalizeAvailable(value) {
        if (!Array.isArray(value)) return [];
        return value.flatMap((row) => Array.isArray(row) ? row : [])
            .filter((button) => button && typeof button === 'object' && typeof button.text === 'string' && button.text.trim() !== '')
            .map(makeButton);
    }

    function setLayout(rawRows) {
        state.rows = normalizeRows(rawRows).map((row) => ({
            id: makeId('row'),
            items: row.map(makeButton),
        }));
    }

    function serializedLayout() {
        return state.rows
            .map((row) => row.items.map((item) => clone(item.data)))
            .filter((row) => row.length > 0);
    }

    function isDirty() {
        return JSON.stringify(serializedLayout()) !== JSON.stringify(state.initialLayout);
    }

    function findRow(rowId) {
        return state.rows.find((row) => row.id === rowId) || null;
    }

    function findItem(itemId) {
        for (const row of state.rows) {
            const item = row.items.find((button) => button.id === itemId);
            if (item) return { item, row };
        }
        return null;
    }

    function findAvailable(itemId) {
        return state.available.find((item) => item.id === itemId) || null;
    }

    function labelFor(itemOrData) {
        const data = itemOrData && itemOrData.data ? itemOrData.data : itemOrData;
        return state.labels[data.text] || data.text || 'Button';
    }

    function makeElement(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    function makeActionButton(action, text, className, extra = {}) {
        const button = makeElement('button', className, text);
        button.type = 'button';
        button.dataset.action = action;
        Object.entries(extra).forEach(([key, value]) => {
            button.dataset[key] = value;
        });
        return button;
    }

    function showNotice(message, kind = 'success') {
        state.notice = message;
        state.noticeKind = kind;
        if (state.noticeTimer) window.clearTimeout(state.noticeTimer);
        render();
        state.noticeTimer = window.setTimeout(() => {
            state.notice = '';
            render();
        }, 3500);
    }

    function makeButtonCard(item, kind, row = null, index = null) {
        const card = makeElement('article', `key-card ${kind === 'layout' ? 'layout-key-card' : 'available-key-card'}`);
        card.draggable = true;
        card.dataset.itemId = item.id;
        if (kind === 'layout') {
            card.dataset.dragLayout = 'true';
            card.dataset.rowId = row.id;
            card.dataset.itemIndex = String(index);
            card.dataset.dropItem = 'true';
            card.dataset.dropRow = row.id;
            card.dataset.dropIndex = String(index);
        } else {
            card.dataset.dragAvailable = 'true';
        }

        const face = makeElement('button', `key-face${item.data.style ? ` style-${item.data.style}` : ''}`);
        face.type = 'button';
        face.dataset.action = kind === 'layout' ? 'edit-item' : 'add-available';
        face.dataset.itemId = item.id;
        face.setAttribute('aria-label', kind === 'layout' ? `Edit ${labelFor(item)}` : `Add ${labelFor(item)}`);

        const title = makeElement('span', 'key-label', labelFor(item));
        face.append(title);
        const hint = makeElement('span', 'key-hint', kind === 'layout' ? 'Select to edit · drag to move' : 'Click or drag to add');
        face.append(hint);
        card.append(face);
        return card;
    }

    function makeRow(row, index) {
        const section = makeElement('section', 'keyboard-row');
        section.dataset.rowId = row.id;
        section.setAttribute('aria-label', `Keyboard row ${index + 1}`);

        const header = makeElement('div', 'row-heading');
        const titleWrap = makeElement('div', 'row-title-wrap');
        const number = makeElement('span', 'row-number', String(index + 1).padStart(2, '0'));
        const title = makeElement('div', 'row-title-block');
        title.append(makeElement('strong', '', `Row ${index + 1}`));
        title.append(makeElement('span', 'row-count', `${row.items.length} ${row.items.length === 1 ? 'button' : 'buttons'}`));
        titleWrap.append(number, title);

        const controls = makeElement('div', 'row-controls');
        controls.append(makeActionButton('add-to-row', '+ Add button', 'text-action', { rowId: row.id }));
        const up = makeActionButton('move-row-up', '↑', 'icon-action', { rowId: row.id });
        up.title = 'Move row up';
        up.setAttribute('aria-label', 'Move row up');
        up.disabled = index === 0;
        const down = makeActionButton('move-row-down', '↓', 'icon-action', { rowId: row.id });
        down.title = 'Move row down';
        down.setAttribute('aria-label', 'Move row down');
        down.disabled = index === state.rows.length - 1;
        const remove = makeActionButton('remove-row', '×', 'icon-action remove-row-action', { rowId: row.id });
        remove.title = 'Remove row';
        remove.setAttribute('aria-label', 'Remove row');
        controls.append(up, down, remove);
        header.append(titleWrap, controls);
        section.append(header);

        const items = makeElement('div', `row-items${row.items.length ? '' : ' row-items-empty'}`);
        items.dataset.dropRow = row.id;
        items.dataset.dropIndex = String(row.items.length);
        if (row.items.length === 0) {
            items.append(makeElement('div', 'empty-row-prompt', 'Drop a button here, or use “Add button”.'));
        } else {
            row.items.forEach((item, itemIndex) => {
                items.append(makeButtonCard(item, 'layout', row, itemIndex));
            });
            const tail = makeElement('div', 'row-drop-tail', 'Drop at end of row');
            tail.dataset.dropRow = row.id;
            tail.dataset.dropIndex = String(row.items.length);
            items.append(tail);
        }
        section.append(items);
        return section;
    }

    function makeAvailableCard(item) {
        return makeButtonCard(item, 'available');
    }

    function addField(labelText, control, note = '') {
        const field = makeElement('label', 'form-field');
        field.append(makeElement('span', 'field-label', labelText));
        field.append(control);
        if (note) field.append(makeElement('span', 'field-note', note));
        return field;
    }

    function makeSelect(options, value, action, className = 'form-select') {
        const select = makeElement('select', className);
        select.dataset.action = action;
        options.forEach((option) => {
            const node = makeElement('option', '', option.label);
            node.value = option.value;
            node.selected = option.value === value;
            select.append(node);
        });
        return select;
    }

    function dialogTargetItems(dialog) {
        const target = findRow(dialog.rowId);
        if (!target) return [];
        if (dialog.type === 'edit' && target.id === dialog.sourceRowId) {
            return target.items.filter((item) => item.id !== dialog.sourceId);
        }
        return target.items;
    }

    function positionLabel(items, index) {
        if (items.length === 0) return 'First position';
        if (index === 0) return `First · before ${labelFor(items[0])}`;
        if (index === items.length) return `Last · after ${labelFor(items[items.length - 1])}`;
        return `Before ${labelFor(items[index])}`;
    }

    function makeDialog() {
        const dialog = state.dialog;
        if (!dialog) return null;

        const overlay = makeElement('div', 'modal-overlay');
        overlay.dataset.action = 'close-dialog-overlay';
        const panel = makeElement('section', 'edit-dialog');
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-modal', 'true');
        panel.setAttribute('aria-labelledby', 'keyboard-dialog-title');

        const heading = makeElement('div', 'dialog-heading');
        const headingText = makeElement('div', 'dialog-heading-text');
        headingText.append(makeElement('h2', '', dialog.type === 'edit' ? 'Edit button' : 'Add a button'));
        headingText.append(makeElement('p', '', dialog.type === 'edit'
            ? 'Choose a new row and exact position, or drag the button directly in the layout.'
            : 'Select where this button should appear. You can fine-tune its position at any time.'));
        headingText.querySelector('h2').id = 'keyboard-dialog-title';
        heading.append(headingText, makeActionButton('close-dialog', '×', 'dialog-close', {}));
        panel.append(heading);

        const form = makeElement('div', 'dialog-form');
        const buttonOptions = [];
        if (dialog.type === 'edit') {
            const current = findItem(dialog.sourceId);
            if (current) buttonOptions.push({ value: current.item.id, label: `${labelFor(current.item)} · current` });
        }
        state.available.forEach((item) => {
            buttonOptions.push({ value: item.id, label: labelFor(item) });
        });
        if (buttonOptions.length === 0) {
            buttonOptions.push({ value: '', label: 'No available buttons' });
        }
        const chosenItem = dialog.type === 'edit'
            ? findItem(dialog.sourceId)?.item
            : findAvailable(dialog.selectedItemId);
        const selectedItemId = dialog.selectedItemId || chosenItem?.id || buttonOptions[0].value;
        form.append(addField('Button', makeSelect(buttonOptions, selectedItemId, 'dialog-button-select')));

        const rowOptions = state.rows.map((row, index) => ({
            value: row.id,
            label: `Row ${index + 1} · ${row.items.length} ${row.items.length === 1 ? 'button' : 'buttons'}`,
        }));
        rowOptions.push({ value: '__new__', label: 'Create a new row at the end' });
        if (!rowOptions.some((option) => option.value === dialog.rowId)) {
            dialog.rowId = state.rows[0]?.id || '__new__';
        }
        form.append(addField('Row', makeSelect(rowOptions, dialog.rowId, 'dialog-row-select')));

        const targetItems = dialog.rowId === '__new__' ? [] : dialogTargetItems(dialog);
        const positionOptions = targetItems.map((item, index) => ({
            value: String(index),
            label: positionLabel(targetItems, index),
        }));
        positionOptions.push({
            value: String(targetItems.length),
            label: targetItems.length === 0 ? 'First position' : 'Last position',
        });
        if (dialog.rowId === '__new__') {
            positionOptions.length = 0;
            positionOptions.push({ value: '0', label: 'First position in the new row' });
        }
        const maxPosition = Math.max(0, positionOptions.length - 1);
        dialog.targetIndex = Math.min(Math.max(Number(dialog.targetIndex) || 0, 0), maxPosition);
        form.append(addField('Position', makeSelect(positionOptions, String(dialog.targetIndex), 'dialog-position-select'),
            'Choose any gap in the row; rows are not limited to two buttons.'));

        const colorGroup = makeElement('fieldset', 'color-field');
        colorGroup.append(makeElement('legend', 'field-label', 'Button color'));
        const palette = makeElement('div', 'color-palette');
        colorOptions.forEach((option) => {
            const colorButton = makeActionButton('select-color', '', `color-choice color-${option.swatch}${dialog.style === option.value ? ' is-selected' : ''}`, { color: option.value });
            colorButton.setAttribute('aria-label', option.label);
            colorButton.setAttribute('aria-pressed', dialog.style === option.value ? 'true' : 'false');
            colorButton.append(makeElement('span', 'color-dot'));
            colorButton.append(makeElement('span', 'color-label', option.label));
            palette.append(colorButton);
        });
        colorGroup.append(palette);
        form.append(colorGroup);
        panel.append(form);

        const actions = makeElement('div', 'dialog-actions');
        if (dialog.type === 'edit') {
            actions.append(makeActionButton('remove-item', 'Remove from keyboard', 'button danger-outline'));
        }
        actions.append(makeActionButton('close-dialog', 'Cancel', 'button secondary-button'));
        const apply = makeActionButton('apply-dialog', dialog.type === 'edit' ? 'Apply changes' : 'Add button', 'button primary-button');
        if (!selectedItemId) apply.disabled = true;
        actions.append(apply);
        panel.append(actions);
        overlay.append(panel);
        return overlay;
    }

    function render() {
        if (!root) return;
        root.replaceChildren();

        const app = makeElement('main', 'keyboard-app');
        const shell = makeElement('div', 'keyboard-shell');

        const header = makeElement('header', 'page-header');
        const titleBlock = makeElement('div', 'page-title-block');
        titleBlock.append(makeElement('span', 'eyebrow', 'WEB PANEL · KEYBOARD'));
        titleBlock.append(makeElement('h1', '', 'Arrange keyboard buttons'));
        titleBlock.append(makeElement('p', '', 'Move each button independently. Drag it into a row, or select it to choose an exact row and position.'));
        header.append(titleBlock);
        const summary = makeElement('div', 'layout-summary');
        const buttonCount = state.rows.reduce((total, row) => total + row.items.length, 0);
        summary.append(makeElement('strong', '', String(buttonCount)));
        summary.append(makeElement('span', '', `${state.rows.length} ${state.rows.length === 1 ? 'row' : 'rows'}`));
        header.append(summary);
        shell.append(header);

        if (state.notice) {
            const notice = makeElement('div', `status-message ${state.noticeKind === 'error' ? 'status-error' : 'status-success'}`, state.notice);
            notice.setAttribute('role', 'status');
            shell.append(notice);
        }

        if (state.loading) {
            shell.append(makeElement('div', 'loading-card', 'Loading keyboard buttons…'));
            app.append(shell);
            root.append(app);
            return;
        }

        if (state.error) {
            const error = makeElement('div', 'error-card', state.error);
            error.setAttribute('role', 'alert');
            const retry = makeActionButton('retry-load', 'Try again', 'button primary-button');
            error.append(retry);
            shell.append(error);
            app.append(shell);
            root.append(app);
            return;
        }

        const toolbar = makeElement('div', 'toolbar');
        const toolbarNote = makeElement('p', 'toolbar-note', 'Drag a button to another row or position. Use the edit dialog for precise placement and color.');
        toolbar.append(toolbarNote);
        const toolbarActions = makeElement('div', 'toolbar-actions');
        toolbarActions.append(makeActionButton('add-row', '+ Add row', 'button secondary-button'));
        if (isDirty()) {
            toolbarActions.append(makeActionButton('reset', 'Discard changes', 'button secondary-button'));
            const save = makeActionButton('save', state.saving ? 'Saving…' : 'Save layout', 'button primary-button');
            save.disabled = state.saving || serializedLayout().length === 0;
            toolbarActions.append(save);
        }
        toolbar.append(toolbarActions);
        shell.append(toolbar);

        const columns = makeElement('div', 'keyboard-columns');
        const layoutPanel = makeElement('section', 'panel-card layout-panel');
        const layoutHeading = makeElement('div', 'panel-heading');
        const layoutHeadingText = makeElement('div', 'panel-heading-text');
        layoutHeadingText.append(makeElement('h2', '', 'Your keyboard'));
        layoutHeadingText.append(makeElement('p', '', 'Each card is one button. Add as many as you need to a row.'));
        layoutHeading.append(layoutHeadingText);
        layoutHeading.append(makeElement('span', 'panel-count', `${buttonCount} buttons`));
        layoutPanel.append(layoutHeading);

        const rowList = makeElement('div', 'row-list');
        if (state.rows.length === 0) {
            const empty = makeElement('div', 'layout-empty');
            empty.append(makeElement('strong', '', 'No rows yet'));
            empty.append(makeElement('span', '', 'Add a row, then drag a button here or use the Add button control.'));
            empty.append(makeActionButton('add-row', '+ Create first row', 'button primary-button'));
            rowList.append(empty);
        } else {
            state.rows.forEach((row, index) => rowList.append(makeRow(row, index)));
        }
        layoutPanel.append(rowList);
        columns.append(layoutPanel);

        const availablePanel = makeElement('section', 'panel-card available-panel');
        availablePanel.dataset.dropAvailable = 'true';
        const availableHeading = makeElement('div', 'panel-heading');
        const availableHeadingText = makeElement('div', 'panel-heading-text');
        availableHeadingText.append(makeElement('h2', '', 'Available buttons'));
        availableHeadingText.append(makeElement('p', '', 'Drag a button into a row, or click it to choose its position.'));
        availableHeading.append(availableHeadingText);
        availableHeading.append(makeElement('span', 'panel-count', String(state.available.length)));
        availablePanel.append(availableHeading);
        const availableList = makeElement('div', `available-list${state.available.length ? '' : ' available-list-empty'}`);
        if (state.available.length === 0) {
            availableList.append(makeElement('div', 'available-empty', 'All available buttons are in the layout.'));
        } else {
            state.available.forEach((item) => availableList.append(makeAvailableCard(item)));
        }
        availablePanel.append(availableList);
        availablePanel.append(makeElement('p', 'delete-hint', 'To remove a button, drag it here or select it and choose “Remove from keyboard”.'));
        columns.append(availablePanel);

        shell.append(columns);
        app.append(shell);
        root.append(app);

        const dialog = makeDialog();
        if (dialog) root.append(dialog);
    }

    function openAddDialog(itemId, rowId = null) {
        const item = findAvailable(itemId);
        if (!item) return;
        state.dialog = {
            type: 'add',
            selectedItemId: item.id,
            rowId: rowId && findRow(rowId) ? rowId : (state.rows[0]?.id || '__new__'),
            targetIndex: 0,
            style: item.data.style || '',
        };
        if (state.dialog.rowId !== '__new__') {
            state.dialog.targetIndex = findRow(state.dialog.rowId).items.length;
        }
        render();
    }

    function openEditDialog(itemId) {
        const found = findItem(itemId);
        if (!found) return;
        state.dialog = {
            type: 'edit',
            sourceId: found.item.id,
            sourceRowId: found.row.id,
            selectedItemId: found.item.id,
            rowId: found.row.id,
            targetIndex: found.row.items.indexOf(found.item),
            style: found.item.data.style || '',
        };
        render();
    }

    function applyDialog() {
        const dialog = state.dialog;
        if (!dialog) return;

        const isEdit = dialog.type === 'edit';
        const original = isEdit ? findItem(dialog.sourceId) : null;
        const selected = isEdit && dialog.selectedItemId === dialog.sourceId
            ? original?.item
            : findAvailable(dialog.selectedItemId);
        if (!selected) {
            showNotice('Choose an available button first.', 'error');
            return;
        }

        let targetRow = dialog.rowId === '__new__' ? null : findRow(dialog.rowId);
        if (!targetRow) {
            targetRow = { id: makeId('row'), items: [] };
            state.rows.push(targetRow);
        }

        let item = selected;
        if (isEdit && original) {
            original.row.items = original.row.items.filter((button) => button.id !== original.item.id);
            if (selected.id !== original.item.id) state.available.push(original.item);
        }
        if (selected === findAvailable(selected.id)) {
            state.available = state.available.filter((button) => button.id !== selected.id);
        }

        item.data = clone(item.data);
        if (dialog.style) item.data.style = dialog.style;
        else delete item.data.style;

        const maxPosition = targetRow.items.length;
        const targetIndex = Math.min(Math.max(Number(dialog.targetIndex) || 0, 0), maxPosition);
        targetRow.items.splice(targetIndex, 0, item);
        state.dialog = null;
        render();
    }

    function removeCurrentItem() {
        const dialog = state.dialog;
        if (!dialog || dialog.type !== 'edit') return;
        const found = findItem(dialog.sourceId);
        if (found) {
            found.row.items = found.row.items.filter((item) => item.id !== found.item.id);
            state.available.push(found.item);
        }
        state.dialog = null;
        render();
    }

    function removeRow(rowId) {
        const index = state.rows.findIndex((row) => row.id === rowId);
        if (index < 0) return;
        const row = state.rows[index];
        if (row.items.length > 0 && !window.confirm(`Remove Row ${index + 1} and return its buttons to Available buttons?`)) return;
        state.available.push(...row.items);
        state.rows.splice(index, 1);
        render();
    }

    function moveRow(rowId, direction) {
        const index = state.rows.findIndex((row) => row.id === rowId);
        const targetIndex = index + direction;
        if (index < 0 || targetIndex < 0 || targetIndex >= state.rows.length) return;
        [state.rows[index], state.rows[targetIndex]] = [state.rows[targetIndex], state.rows[index]];
        render();
    }

    function moveItemToPosition(source, targetRowId, requestedIndex) {
        const targetRow = findRow(targetRowId);
        if (!targetRow) return;
        let item = null;
        let sourceRow = null;
        let sourceIndex = -1;

        if (source.type === 'available') {
            item = findAvailable(source.itemId);
            if (!item) return;
            state.available = state.available.filter((button) => button.id !== item.id);
        } else {
            const found = findItem(source.itemId);
            if (!found) return;
            item = found.item;
            sourceRow = found.row;
            sourceIndex = sourceRow.items.indexOf(item);
            sourceRow.items.splice(sourceIndex, 1);
        }

        let targetIndex = requestedIndex;
        if (sourceRow === targetRow && sourceIndex < targetIndex) targetIndex -= 1;
        targetIndex = Math.min(Math.max(targetIndex, 0), targetRow.items.length);
        targetRow.items.splice(targetIndex, 0, item);
        render();
    }

    function removeItemToAvailable(itemId) {
        const found = findItem(itemId);
        if (!found) return;
        found.row.items.splice(found.row.items.indexOf(found.item), 1);
        state.available.push(found.item);
        render();
    }

    function clearDragStyles() {
        root.querySelectorAll('.drop-before, .drop-after, .drop-active, .is-dragging').forEach((node) => {
            node.classList.remove('drop-before', 'drop-after', 'drop-active', 'is-dragging');
        });
    }

    function dropTargetFromEvent(event) {
        const card = event.target.closest('[data-drop-item]');
        if (card) {
            const rect = card.getBoundingClientRect();
            const insertAfter = event.clientX >= rect.left + rect.width / 2;
            return {
                element: card,
                rowId: card.dataset.dropRow,
                index: Number(card.dataset.dropIndex) + (insertAfter ? 1 : 0),
                marker: insertAfter ? 'drop-after' : 'drop-before',
            };
        }
        const slot = event.target.closest('[data-drop-row][data-drop-index]');
        if (slot) {
            return {
                element: slot,
                rowId: slot.dataset.dropRow,
                index: Number(slot.dataset.dropIndex),
                marker: 'drop-active',
            };
        }
        return null;
    }

    function cookieValue(name) {
        const prefix = `${name}=`;
        const part = document.cookie.split(';').map((value) => value.trim()).find((value) => value.startsWith(prefix));
        return part ? decodeURIComponent(part.slice(prefix.length)) : '';
    }

    async function loadKeyboard() {
        state.loading = true;
        state.error = '';
        render();
        try {
            const endpoint = new URL('../api/keyboard', window.location.href);
            const response = await fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(`Could not load keyboard (${response.status}).`);
            const data = await response.json();
            state.labels = data && data.text && typeof data.text === 'object' ? data.text : {};
            const rawRows = normalizeRows(data?.userlist);
            state.initialLayout = clone(rawRows);
            setLayout(rawRows);
            state.available = normalizeAvailable(data?.keylist);
            state.loading = false;
            render();
        } catch (error) {
            state.loading = false;
            state.error = error instanceof Error ? error.message : 'Could not load keyboard buttons.';
            render();
        }
    }

    async function saveKeyboard() {
        if (state.saving) return;
        const layout = serializedLayout();
        if (layout.length === 0) {
            showNotice('Add at least one button before saving.', 'error');
            return;
        }
        const token = cookieValue('XSRF-TOKEN');
        if (!token) {
            showNotice('Security token is missing. Reload the page and try again.', 'error');
            return;
        }

        state.saving = true;
        render();
        try {
            const url = new URL(window.location.href);
            url.searchParams.delete('action');
            url.searchParams.delete('_csrf');
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-XSRF-TOKEN': token,
                },
                body: JSON.stringify(layout),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.ok) {
                throw new Error(response.status === 403 ? 'Your security token expired. Reload the page and try again.' : 'Save failed. Check the layout and try again.');
            }
            state.rows = state.rows.filter((row) => row.items.length > 0);
            state.initialLayout = clone(layout);
            state.saving = false;
            showNotice('Keyboard layout saved successfully.');
        } catch (error) {
            state.saving = false;
            showNotice(error instanceof Error ? error.message : 'Save failed. Try again.', 'error');
        }
    }

    function resetChanges() {
        if (!window.confirm('Discard all unsaved changes and restore the layout loaded from the server?')) return;
        setLayout(state.initialLayout);
        state.dialog = null;
        loadKeyboard();
    }

    root.addEventListener('click', (event) => {
        const control = event.target.closest('[data-action]');
        if (!control) {
            if (event.target.classList.contains('modal-overlay')) state.dialog = null, render();
            return;
        }
        const action = control.dataset.action;
        switch (action) {
            case 'save':
                saveKeyboard();
                break;
            case 'reset':
                resetChanges();
                break;
            case 'retry-load':
                loadKeyboard();
                break;
            case 'add-row':
                state.rows.push({ id: makeId('row'), items: [] });
                render();
                break;
            case 'add-to-row':
                if (state.available.length === 0) {
                    showNotice('There are no available buttons to add.', 'error');
                    break;
                }
                openAddDialog(state.available[0].id, control.dataset.rowId);
                break;
            case 'add-available':
                openAddDialog(control.dataset.itemId);
                break;
            case 'edit-item':
                openEditDialog(control.dataset.itemId);
                break;
            case 'apply-dialog':
                applyDialog();
                break;
            case 'remove-item':
                removeCurrentItem();
                break;
            case 'remove-row':
                removeRow(control.dataset.rowId);
                break;
            case 'move-row-up':
                moveRow(control.dataset.rowId, -1);
                break;
            case 'move-row-down':
                moveRow(control.dataset.rowId, 1);
                break;
            case 'select-color':
                if (state.dialog) {
                    state.dialog.style = control.dataset.color || '';
                    render();
                }
                break;
            case 'close-dialog':
                state.dialog = null;
                render();
                break;
            case 'close-dialog-overlay':
                if (event.target === control) {
                    state.dialog = null;
                    render();
                }
                break;
            default:
                break;
        }
    });

    root.addEventListener('change', (event) => {
        const control = event.target.closest('[data-action]');
        if (!control || !state.dialog) return;
        if (control.dataset.action === 'dialog-button-select') {
            state.dialog.selectedItemId = control.value;
            const selected = state.dialog.type === 'edit' && control.value === state.dialog.sourceId
                ? findItem(control.value)?.item
                : findAvailable(control.value);
            if (selected && !state.dialog.style) state.dialog.style = selected.data.style || '';
            render();
        } else if (control.dataset.action === 'dialog-row-select') {
            state.dialog.rowId = control.value;
            const target = findRow(control.value);
            state.dialog.targetIndex = target ? dialogTargetItems(state.dialog).length : 0;
            render();
        } else if (control.dataset.action === 'dialog-position-select') {
            state.dialog.targetIndex = Number(control.value) || 0;
            render();
        }
    });

    root.addEventListener('dragstart', (event) => {
        const card = event.target.closest('[data-drag-layout], [data-drag-available]');
        if (!card || !event.dataTransfer) return;
        state.dragSource = card.dataset.dragLayout === 'true'
            ? { type: 'layout', itemId: card.dataset.itemId }
            : { type: 'available', itemId: card.dataset.itemId };
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', card.dataset.itemId);
        window.setTimeout(() => card.classList.add('is-dragging'), 0);
    });

    root.addEventListener('dragover', (event) => {
        if (!state.dragSource) return;
        const target = dropTargetFromEvent(event);
        const availablePanel = event.target.closest('[data-drop-available]');
        if (!target && !availablePanel) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
        clearDragStyles();
        if (target) target.element.classList.add(target.marker);
        else if (availablePanel && state.dragSource.type === 'layout') availablePanel.classList.add('drop-active');
    });

    root.addEventListener('drop', (event) => {
        if (!state.dragSource) return;
        const target = dropTargetFromEvent(event);
        const availablePanel = event.target.closest('[data-drop-available]');
        if (!target && !availablePanel) return;
        event.preventDefault();
        const source = state.dragSource;
        state.dragSource = null;
        clearDragStyles();
        if (target) moveItemToPosition(source, target.rowId, target.index);
        else if (availablePanel && source.type === 'layout') removeItemToAvailable(source.itemId);
    });

    root.addEventListener('dragend', () => {
        state.dragSource = null;
        clearDragStyles();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && state.dialog) {
            state.dialog = null;
            render();
        }
    });

    loadKeyboard();
})();
