(() => {
    'use strict';
    const form = document.getElementById('ssup-category-editor');
    if (!form) return;
    const host = document.getElementById('ssup-editor-groups');
    const save = document.getElementById('ssup-save-all');
    const feedback = document.getElementById('ssup-save-status');
    let state = JSON.parse(document.getElementById('ssup-editor-state').textContent);
    state.deleted_groups ??= [];
    state.deleted_subgroups ??= [];
    let pendingDelete = null;
    const clone = value => JSON.parse(JSON.stringify(value));
    let original = clone(state);
    let saving = false;
    let drag = null;
    let serial = 0;
    const searches = new Map();
    const openPanels = new Set();
    const temporary = () => `new-${Date.now().toString(36)}-${++serial}`;
    const isNew = id => id.startsWith('new-');
    const escape = value => String(value).replace(/[&<>"']/g, c => ({'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'}[c]));
    const changed = () => JSON.stringify(state) !== JSON.stringify(original);
    const groupFor = id => state.groups.find(group => group.id === id);
    const subgroupFor = (group, id) => group.subgroups.find(subgroup => subgroup.id === id);
    const tree = terms => {
        const rows = [];
        const walk = (parent, depth) => terms.filter(term => term.parent === parent).forEach(term => {
            rows.push({term, depth});
            walk(term.id, depth + 1);
        });
        walk('0', 0);
        return rows;
    };
    const descendants = (terms, id) => {
        const ids = new Set([id]);
        const walk = parent => terms.filter(term => term.parent === parent).forEach(term => {
            ids.add(term.id); walk(term.id);
        });
        walk(id);
        return ids;
    };
    function controls(index, length, name) {
        return `<div class="ssup-move-controls"><button type="button" class="ssup-drag" draggable="true" title="Drag to reorder ${escape(name)}" aria-label="Drag to reorder ${escape(name)}">⠿</button><button type="button" class="button" data-command="up" aria-label="Move ${escape(name)} up" ${index === 0 ? 'disabled' : ''}>↑</button><button type="button" class="button" data-command="down" aria-label="Move ${escape(name)} down" ${index === length - 1 ? 'disabled' : ''}>↓</button></div>`;
    }
    function termRow(term, depth, subgroup) {
        const siblings = subgroup.terms.filter(item => item.parent === term.parent);
        const excluded = descendants(subgroup.terms, term.id);
        const parents = tree(subgroup.terms).filter(row => !excluded.has(row.term.id));
        return `<div class="ssup-term-row ssup-sort-item" data-kind="term" data-id="${escape(term.id)}" style="--depth:${Math.min(depth, 5)}">
            ${controls(siblings.indexOf(term), siblings.length, term.name || 'New option')}
            <label class="ssup-name">Option name<input type="text" data-field="name" value="${escape(term.name)}" maxlength="200" required placeholder="Option name"></label>
            <label>Parent option<select data-field="parent"><option value="0">None — top level</option>${parents.map(row => `<option value="${escape(row.term.id)}" ${term.parent === row.term.id ? 'selected' : ''}>${escape('— '.repeat(row.depth) + (row.term.name || 'New option'))}</option>`).join('')}</select></label>
            <label>Status<select data-field="status" class="${term.status === 'pending' ? 'is-pending' : ''}"><option value="ready" ${term.status === 'ready' ? 'selected' : ''}>Ready</option><option value="pending" ${term.status === 'pending' ? 'selected' : ''}>Pending</option></select></label>
            <button type="button" class="ssup-delete" data-command="delete-term" aria-label="Delete ${escape(term.name || 'New option')}">Delete</button>
        </div>`;
    }
    function deleteControl(item, kind) {
        const label = kind === 'group' ? 'category' : 'subgroup';
        return `<button type="button" class="ssup-delete ssup-delete-category" data-command="${isNew(item.id) ? 'cancel-' : 'request-delete-'}${kind}">${isNew(item.id) ? 'Cancel' : 'Delete'} ${label}</button>`;
    }
    function deleteConfirmation(item, kind) {
        if (pendingDelete?.id !== item.id || pendingDelete.kind !== kind) return '';
        const label = kind === 'group' ? 'category' : 'subgroup';
        const count = kind === 'group' ? item.subgroups.reduce((sum, sub) => sum + sub.terms.length, 0) : item.terms.length;
        const contents = kind === 'group' ? `${item.subgroups.length} ${item.subgroups.length === 1 ? 'subgroup' : 'subgroups'} and ` : '';
        return `<div class="ssup-delete-confirm" role="group" aria-label="Confirm ${label} deletion"><strong>Delete ${label} “${escape(item.label)}”?</strong><p>Saving will permanently delete this ${label}, including ${contents}${count} ${count === 1 ? 'option' : 'options'}. Ingredients will be kept, but their links to these options will be removed.</p><button type="button" class="button ssup-confirm-delete" data-command="delete-${kind}">Delete ${label}</button> <button type="button" class="button" data-command="cancel-delete">Cancel</button></div>`;
    }
    function subgroupCard(subgroup, index, group) {
        return `<section class="ssup-subgroup ssup-sort-item" data-kind="subgroup" data-id="${escape(subgroup.id)}">
            <div class="ssup-card-heading">${controls(index, group.subgroups.length, subgroup.label || 'New subgroup')}<label class="ssup-name">Subgroup name<input type="text" data-field="label" value="${escape(subgroup.label)}" maxlength="80" required placeholder="Subgroup name" aria-describedby="ssup-subgroup-help-${escape(subgroup.id)}"></label>${deleteControl(subgroup, 'subgroup')}</div>
            <p class="ssup-field-help" id="ssup-subgroup-help-${escape(subgroup.id)}">A subgroup organizes options within a category, such as Technologies or Platforms. If there is only one subgroup, use the category name. The Finder shows it once.</p>
            ${deleteConfirmation(subgroup, 'subgroup')}
            <details class="ssup-options" data-panel="${escape(subgroup.id)}" ${openPanels.has(subgroup.id) ? 'open' : ''}>
                <summary>Manage options <span class="ssup-option-count">${subgroup.terms.length}</span><span class="ssup-summary-hint">Add, edit or reorder</span></summary>
                <div class="ssup-options-body"><div class="ssup-options-toolbar"><label>Search options<input type="search" data-search="${escape(subgroup.id)}" value="${escape(searches.get(subgroup.id) || '')}" placeholder="Search by name…"></label><button type="button" class="button" data-command="add-term">＋ Add option</button></div>
                    <p class="ssup-search-note" hidden>Clear the search to reorder options.</p>
                    <div class="ssup-term-list">${tree(subgroup.terms).map(row => termRow(row.term, row.depth, subgroup)).join('')}</div>
                    <p class="ssup-empty" ${subgroup.terms.length ? 'hidden' : ''}>No options yet. Click “Add option” to get started.</p>
                    <p class="ssup-search-empty" hidden>No matching options</p>
                </div>
            </details>
        </section>`;
    }
    function announce(message, error = false) {
        feedback.textContent = message;
        feedback.classList.toggle('is-error', error);
    }
    function updateStatus() {
        const dirty = changed();
        save.disabled = saving || !dirty;
        form.classList.toggle('has-changes', dirty);
        let reset = form.querySelector('[data-command="reset"]');
        if (!reset) {
            reset = document.createElement('button');
            reset.type = 'button'; reset.className = 'button'; reset.dataset.command = 'reset';
            reset.textContent = 'Discard changes';
            save.before(reset);
        }
        reset.hidden = !dirty; reset.disabled = saving;
        const removals = [[state.deleted_groups.length, 'categories'], [state.deleted_subgroups.length, 'subgroups'], [state.deleted.length, 'options']].filter(([count]) => count).map(([count, label]) => `${label} (${count})`).join(', ');
        announce(dirty ? `Unsaved changes${removals ? ` · Marked for deletion — ${removals}` : ''}` : 'All changes saved');
    }
    function render(focusId, field) {
        form.querySelectorAll('[data-panel]').forEach(panel => {
            if (panel.open) openPanels.add(panel.dataset.panel); else openPanels.delete(panel.dataset.panel);
        });
        host.innerHTML = state.groups.map((group, index) => `<section class="ssup-group ssup-sort-item" data-kind="group" data-id="${escape(group.id)}">
            <div class="ssup-card-heading">${controls(index, state.groups.length, group.label || 'New category')}<label class="ssup-name">Category name<input type="text" data-field="label" value="${escape(group.label)}" maxlength="80" required placeholder="e.g. Sustainability" aria-describedby="ssup-group-help-${escape(group.id)}"></label>${deleteControl(group, 'group')}</div>
            <p class="ssup-field-help" id="ssup-group-help-${escape(group.id)}">This heading appears in the Finder, for example Technology Platform.</p>
            ${deleteConfirmation(group, 'group')}
            <div class="ssup-subgroup-list">${group.subgroups.map((subgroup, i) => subgroupCard(subgroup, i, group)).join('')}</div>
            <button type="button" class="button ssup-add-subgroup" data-command="add-subgroup">＋ Add subgroup</button>
        </section>`).join('');
        form.hidden = false;
        form.querySelectorAll('[data-search]').forEach(applySearch);
        updateStatus();
        if (focusId) {
            const row = host.querySelector(`[data-id="${CSS.escape(focusId)}"]`);
            const target = field ? row?.querySelector(`[data-field="${CSS.escape(field)}"]`) : row?.querySelector('.ssup-drag');
            target?.focus({preventScroll: true});
            row?.scrollIntoView({block: 'nearest', behavior: 'smooth'});
        }
    }
    function context(element) {
        const row = element.closest('.ssup-sort-item');
        const groupNode = element.closest('[data-kind="group"]');
        if (!row || !groupNode) return null;
        const group = groupFor(groupNode.dataset.id);
        const subNode = element.closest('[data-kind="subgroup"]');
        const subgroup = subNode ? subgroupFor(group, subNode.dataset.id) : null;
        const kind = row.dataset.kind;
        const item = kind === 'group' ? group : kind === 'subgroup' ? subgroup : subgroup.terms.find(term => term.id === row.dataset.id);
        const collection = kind === 'group' ? state.groups : kind === 'subgroup' ? group.subgroups : subgroup.terms;
        const siblings = kind === 'term' ? collection.filter(term => term.parent === item.parent) : collection;
        return {row, kind, group, subgroup, item, collection, siblings};
    }
    function applySearch(input) {
        const query = input.value.trim().toLocaleLowerCase();
        const sub = input.closest('.ssup-subgroup');
        let visible = 0;
        sub.querySelectorAll('.ssup-term-row').forEach(row => {
            const match = row.querySelector('[data-field="name"]').value.toLocaleLowerCase().includes(query);
            row.hidden = !match;
            visible += match ? 1 : 0;
            row.querySelector('.ssup-move-controls').hidden = !!query;
        });
        sub.querySelector('.ssup-search-note').hidden = !query;
        sub.querySelector('.ssup-search-empty').hidden = !query || visible > 0;
    }
    form.addEventListener('input', event => {
        if (saving) return;
        const input = event.target;
        if (input.matches('[data-search]')) { searches.set(input.dataset.search, input.value); applySearch(input); return; }
        if (!input.matches('[data-field]')) return;
        const ctx = context(input);
        const key = input.dataset.field;
        // Parent changes are handled on change, before the previous relationship is lost.
        if (key === 'parent') return;
        if (key === 'label' && ctx.kind === 'group' && ctx.group.subgroups.length === 1 && ctx.group.subgroups[0].label === ctx.item.label) {
            ctx.group.subgroups[0].label = input.value;
            ctx.row.querySelector('[data-kind="subgroup"] [data-field="label"]').value = input.value;
        }
        ctx.item[key] = input.value;
        if (key === 'status') input.classList.toggle('is-pending', input.value === 'pending');
        updateStatus();
    });
    form.addEventListener('change', event => {
        if (saving || !event.target.matches('[data-field]')) return;
        const input = event.target;
        const ctx = context(input);
        const key = input.dataset.field;
        if (key === 'parent') {
            if (descendants(ctx.subgroup.terms, ctx.item.id).has(input.value)) return;
            ctx.item.parent = input.value;
            ctx.collection.splice(ctx.collection.indexOf(ctx.item), 1);
            ctx.collection.push(ctx.item);
        } else ctx.item[key] = input.value;
        if (ctx.kind === 'term' && key === 'parent') render(ctx.item.id, 'parent');
        else {
            if (ctx.kind === 'term' && key === 'name') {
                const labels = new Map(tree(ctx.subgroup.terms).map(row => [row.term.id, '— '.repeat(row.depth) + (row.term.name || 'New option')]));
                ctx.row.closest('.ssup-subgroup').querySelectorAll('[data-field="parent"] option').forEach(option => { if (labels.has(option.value)) option.textContent = labels.get(option.value); });
            }
            updateStatus();
        }
    });
    form.addEventListener('click', event => {
        const button = event.target.closest('[data-command]');
        if (!button || saving) return;
        const command = button.dataset.command;
        if (command === 'reset') {
            if (window.confirm('Discard all unsaved changes?')) { state = clone(original); pendingDelete = null; render(); }
            return;
        }
        if (command === 'add-group') {
            const group = {id: temporary(), label: '', subgroups: [{id: temporary(), label: '', terms: []}]};
            state.groups.push(group); render(group.id, 'label'); return;
        }
        const ctx = context(button);
        if (!ctx) return;
        if (command === 'request-delete-group' || command === 'request-delete-subgroup') {
            pendingDelete = {id: ctx.item.id, kind: ctx.kind};
            render();
            host.querySelector('.ssup-confirm-delete')?.focus();
        } else if (command === 'cancel-delete') {
            pendingDelete = null;
            render(ctx.item.id);
        } else if (command === 'delete-group' || command === 'delete-subgroup') {
            if (pendingDelete?.id !== ctx.item.id || pendingDelete.kind !== ctx.kind) return;
            if (ctx.kind === 'group') state.deleted_groups.push(ctx.item.id);
            else state.deleted_subgroups.push(ctx.item.id);
            ctx.collection.splice(ctx.collection.indexOf(ctx.item), 1);
            pendingDelete = null;
            render();
            save.focus({preventScroll: true});
        } else if (command === 'up' || command === 'down') {
            const index = ctx.siblings.indexOf(ctx.item);
            const other = ctx.siblings[index + (command === 'up' ? -1 : 1)];
            if (!other) return;
            const a = ctx.collection.indexOf(ctx.item), b = ctx.collection.indexOf(other);
            [ctx.collection[a], ctx.collection[b]] = [ctx.collection[b], ctx.collection[a]];
            render(ctx.item.id);
            announce(changed() ? `Moved ${ctx.item.label || ctx.item.name || 'item'} ${command === 'up' ? 'up' : 'down'}. Changes have not been saved.` : 'The order matches the saved version.');
        } else if (command === 'add-subgroup') {
            const sub = {id: temporary(), label: '', terms: []};
            ctx.group.subgroups.push(sub); render(sub.id, 'label');
        } else if (command === 'add-term') {
            const term = {id: temporary(), name: '', parent: '0', status: 'ready'};
            ctx.subgroup.terms.push(term); searches.delete(ctx.subgroup.id); render(term.id, 'name');
        } else if (command === 'delete-term') {
            if (!window.confirm(`Delete “${ctx.item.name || 'New option'}” when you save? Child options will move up one level. All ingredients will be kept.`)) return;
            ctx.subgroup.terms.forEach(term => { if (term.parent === ctx.item.id) term.parent = ctx.item.parent; });
            if (!isNew(ctx.item.id)) state.deleted.push(ctx.item.id);
            ctx.collection.splice(ctx.collection.indexOf(ctx.item), 1); render();
        } else if (command === 'cancel-group' || command === 'cancel-subgroup') {
            ctx.collection.splice(ctx.collection.indexOf(ctx.item), 1); render();
        }
    });
    form.addEventListener('keydown', event => {
        if (event.key === 'Escape' && pendingDelete) { const id = pendingDelete.id; pendingDelete = null; render(id); }
    });
    form.addEventListener('dragstart', event => {
        if (saving || !event.target.matches('.ssup-drag')) { event.preventDefault(); return; }
        const ctx = context(event.target);
        if (ctx.kind === 'term' && searches.get(ctx.subgroup.id)) { event.preventDefault(); return; }
        drag = ctx;
        ctx.row.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', ctx.item.id);
    });
    function dropTarget(event) {
        if (!drag) return null;
        const target = context(event.target);
        if (!target || drag.kind !== target.kind || drag.collection !== target.collection || drag.item === target.item || (drag.kind === 'term' && drag.item.parent !== target.item.parent)) return null;
        return target;
    }
    form.addEventListener('dragover', event => {
        const target = dropTarget(event);
        host.querySelectorAll('.is-drop-target').forEach(row => row.classList.remove('is-drop-target'));
        if (target) { event.preventDefault(); event.dataTransfer.dropEffect = 'move'; target.row.classList.add('is-drop-target'); }
    });
    form.addEventListener('drop', event => {
        const target = dropTarget(event);
        if (!target) return;
        event.preventDefault();
        const id = drag.item.id;
        const index = target.collection.indexOf(target.item);
        drag.collection.splice(drag.collection.indexOf(drag.item), 1);
        drag.collection.splice(index, 0, drag.item);
        drag = null; render(id); announce(changed() ? 'Order changed. Save to apply it.' : 'The order matches the saved version.');
    });
    form.addEventListener('dragend', () => {
        drag = null;
        host.querySelectorAll('.is-dragging, .is-drop-target').forEach(row => row.classList.remove('is-dragging', 'is-drop-target'));
    });
    form.addEventListener('invalid', event => {
        let panel = event.target.closest('details');
        while (panel) { panel.open = true; panel = panel.parentElement.closest('details'); }
    }, true);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving || !changed()) return;
        // Normalize the tree into the exact visual preorder, independent of earlier reparenting.
        state.groups.forEach(group => group.subgroups.forEach(sub => { sub.terms = tree(sub.terms).map(row => row.term); }));
        const body = new FormData(form);
        body.set('draft', JSON.stringify(state));
        saving = true;
        const controls = [...form.querySelectorAll('button, input, select')];
        const disabled = controls.map(control => control.disabled);
        controls.forEach(control => { control.disabled = true; });
        form.setAttribute('aria-busy', 'true');
        announce('Saving changes…');
        try {
            let response;
            try {
                response = await fetch(form.getAttribute('action'), {method: 'POST', body, mode: 'same-origin', credentials: 'same-origin', headers: {Accept: 'application/json'}});
            } catch (_) {
                throw new Error('Could not reach the server. Your edits are still on this page. Check your connection and try again.');
            }
            let result;
            try { result = await response.json(); } catch (_) { throw new Error('Could not confirm the save. Check Finder Categories in a new tab before trying again.'); }
            if (!response.ok || !result.success) throw new Error(result.data?.message || 'Could not save changes. Please try again.');
            state = result.data.state; original = clone(state); pendingDelete = null;
            saving = false;
            render();
            announce(result.data.message);
        } catch (error) {
            announce(error.message || 'Connection failed. Check your edits and try again.', true);
        } finally {
            saving = false;
            controls.forEach((control, index) => { if (control.isConnected) control.disabled = disabled[index]; });
            save.disabled = !changed();
            form.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('beforeunload', event => {
        if (changed()) { event.preventDefault(); event.returnValue = ''; }
    });
    render();
})();
