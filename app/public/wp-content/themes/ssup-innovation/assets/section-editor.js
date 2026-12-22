/* Visual references for the theme's ACF editors. ACF owns the fields, actions and order. */
(function () {
	'use strict';
	const examples = window.ssupSectionExamples;
	const available = new Set(examples.names);
	const builders = new Set(['ssup_sections', 'ssup_catalog_sections', 'ssup_technology_sections', 'ssup_about_sections', 'ssup_page_sections', 'ssup_extra_sections']);

	function make(tag, className, text) {
		const node = document.createElement(tag);
		if (className) node.className = className;
		if (text) node.textContent = text;
		return node;
	}

	function imageFor(key) {
		const img = make('img', 'ssup-example-image');
		img.src = examples.base + encodeURIComponent(key) + '.webp';
		img.alt = '';
		img.loading = 'lazy';
		return img;
	}

	function openExample(key, title, trigger) {
		const dialog = make('dialog', 'ssup-example-dialog');
		const heading = make('h2', '', title);
		heading.id = 'ssup-example-heading';
		dialog.setAttribute('aria-labelledby', heading.id);
		const close = make('button', 'button', 'Close');
		close.type = 'button';
		const bar = make('div', 'ssup-example-dialog-bar');
		bar.append(heading, close);
		dialog.append(bar, make('p', '', 'Layout example · Reference image from the theme design.'), imageFor(key));
		document.body.append(dialog);
		dialog.addEventListener('click', e => { if (e.target === dialog || e.target === close) dialog.close(); });
		dialog.addEventListener('close', () => { dialog.remove(); trigger.focus(); }, {once: true});
		dialog.showModal();
		close.focus();
	}

	function exampleButton(key, title) {
		const button = make('button', 'ssup-example-button');
		button.type = 'button';
		const label = 'View layout example: ' + title;
		button.title = label;
		button.setAttribute('aria-label', label);
		button.setAttribute('aria-haspopup', 'dialog');
		button.append(imageFor(key));
		button.dataset.example = key;
		button.dataset.exampleTitle = title;
		return button;
	}

	function previewButton() {
		const native = document.getElementById('post-preview');
		if (!native) return null;
		const button = make('button', 'button ssup-preview-page', 'Preview page');
		button.type = 'button';
		button.title = 'Open the WordPress page preview in a new tab';
		button.addEventListener('click', () => native.click());
		return button;
	}

	// The homepage has its own FAQ field. Keep it in the same position as the shared FAQ.
	const standardLayouts = ['standard_text', 'standard_media', 'standard_gallery', 'standard_faq', 'faq', 'standard_cta'];
	const descriptions = {
		standard_text: 'A heading and formatted paragraphs.',
		standard_media: 'Place a photo to the left or right of your text.',
		standard_gallery: 'Arrange photos visitors can enlarge.',
		standard_faq: 'Add questions with expandable answers.',
		standard_cta: 'Highlight an invitation and link to the next step.',
		hero: 'Open with a headline, image or video and a button.',
		stats: 'Highlight key figures with short labels.',
		awards: 'Show the four latest awards from About.',
		banner: 'Feature ingredients in a rotating banner.',
		ingredients: 'Show ingredient cards and popular functions.',
		science: 'Introduce technologies and related ingredients.',
		research: 'Pair a research video or photo with a short story.',
		sustainability: 'Highlight a sustainability initiative and its impact.',
		updates: 'Share news and articles in a carousel.',
		partners: 'Display a row of partner logos.',
		faq: 'Add questions with expandable answers.',
		events: 'Highlight upcoming events and trade shows.',
		contact: 'Invite visitors to contact the team.',
		about_hero: 'Introduce SSUP with a headline and cover photo.',
		about_vision: 'Describe the vision and mission of SSUP.',
		about_film: 'Show a research video with a cover image.',
		about_awards: 'Manage the awards shared across the site.',
		about_team: 'Introduce the teams behind the research.',
		about_history: 'Tell the story of SSUP with a visual timeline.',
		about_partners: 'Show the brands that work with SSUP.',
		catalog_hero: 'Introduce the ingredient collection with a cover photo.',
		catalog_browse: 'Link to the Finder by function or technology.',
		catalog_signature: 'Show a selection of signature ingredients.',
		catalog_awards: 'Feature selected awards from About.',
		tech_hero: 'Open the page with a video and introduction.',
		tech_stats: 'Show key research figures and labels.',
		tech_featured: 'Showcase technologies and related ingredients.',
		tech_platforms: 'Display platforms as linked cards.',
		tech_awards: 'Show the four latest awards from About.',
	};

	function openPicker(model, trigger) {
		// Ask ACF for the current choices each time, including per-layout limits.
		const template = document.createElement('template');
		template.innerHTML = model.getPopupHTML();
		const links = new Map(Array.from(template.content.querySelectorAll('a[data-layout]'), link => [link.dataset.layout, link]));
		const dialog = make('dialog', 'ssup-layout-picker');
		const heading = make('h2', '', 'Add section');
		heading.id = 'ssup-picker-title';
		dialog.setAttribute('aria-labelledby', heading.id);
		const cancel = make('button', 'button', 'Cancel');
		cancel.type = 'button';
		const bar = make('div', 'ssup-example-dialog-bar');
		bar.append(heading, cancel);
		dialog.append(bar);
		function addGroup(title, names) {
			const grid = make('div', 'ssup-layout-choices');
			for (const key of names) {
				const option = links.get(key);
				if (!option) continue;
				const choice = make('button', 'ssup-layout-choice');
				choice.type = 'button';
				choice.dataset.layout = key;
				choice.disabled = option.classList.contains('disabled');
				if (available.has(key)) choice.append(imageFor(key));
				const label = option.title || option.textContent.trim();
				const copy = make('span');
				copy.append(make('strong', '', label), make('span', '', descriptions[key]));
				if (choice.disabled) copy.append(make('small', '', 'Layout limit reached'));
				choice.append(copy);
				grid.append(choice);
				links.delete(key);
			}
			if (grid.childElementCount) dialog.append(make('h3', '', title), grid);
		}
		addGroup('Standard layouts', standardLayouts);
		addGroup('Page designs', [...links.keys()]);

		let nextFocus = trigger;
		dialog.addEventListener('click', event => {
			if (event.target === cancel) return dialog.close();
			if (event.target === dialog) {
				const bounds = dialog.getBoundingClientRect();
				if (event.clientX < bounds.left || event.clientX > bounds.right ||
					event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
				return;
			}
			const choice = event.target.closest('.ssup-layout-choice');
			if (!choice || choice.disabled) return;
			// Match ACF's top, insert-before and bottom actions without duplicating form inputs.
			const before = trigger.dataset.context === 'top-actions' ? model.$layouts().first() : jQuery(trigger).closest('.layout');
			const row = model.add({layout: choice.dataset.layout, before: before.length ? before : false});
			if (!row?.length) return;
			nextFocus = row[0].querySelector('a[data-name="collapse-layout"]') || trigger;
			dialog.close();
			row[0].scrollIntoView({block: 'nearest'});
		});
		dialog.addEventListener('close', () => {
			dialog.remove();
			nextFocus.focus({preventScroll: true});
		}, {once: true});
		document.body.append(dialog);
		dialog.showModal();
		cancel.focus();
	}

	function summary(row, fields = row.querySelector(':scope > .acf-fields')) {
		if (!fields) return '';
		function textValue(name) {
			const field = fields.querySelector(':scope > .acf-field[data-name="' + name + '"]');
			const input = field?.querySelector('textarea, input[type="text"], select');
			const value = input?.matches('select') ? (input.value && input.selectedOptions[0]?.textContent) : input?.value;
			return (value || '').replace(/<[^>]*>|\s+/g, ' ').replace(/\s+/g, ' ').trim();
		}
		if (['stats', 'tech_stats'].includes(row.dataset.layout)) {
			const count = fields.querySelectorAll('.acf-repeater .acf-row:not(.acf-clone)').length;
			return count + (count === 1 ? ' statistic' : ' statistics');
		}
		if (row.dataset.layout === 'contact' && !textValue('heading')) return 'Uses the heading from Theme Settings';
		if (row.dataset.layout === 'about_film') {
			return fields.querySelector('.acf-file-uploader .file-info a')?.textContent.trim() || '16:9';
		}
		if (row.dataset.layout === 'standard_gallery' && !textValue('heading')) {
			const count = fields.querySelectorAll('.acf-gallery-attachment').length;
			return count + (count === 1 ? ' photo' : ' photos');
		}
		return textValue('heading') || textValue('label') || textValue('description') || textValue('body') ||
			fields.querySelector('.acf-repeater .acf-row:not(.acf-clone) [data-name="heading"] input[type=text]')?.value || '';
	}

	function updateRow(row) {
		const header = row.querySelector(':scope > .acf-fc-layout-actions-wrap');
		const handle = header?.querySelector('.acf-fc-layout-handle');
		if (!handle) return;
		const key = row.dataset.layout;
		if (available.has(key) && !header.querySelector('.ssup-example-button')) header.prepend(exampleButton(key, row.dataset.label || key));
		let heading = handle.querySelector('.ssup-layout-summary');
		if (!heading) {
			heading = make('span', 'ssup-layout-summary');
			handle.append(heading);
		}
		const copy = summary(row);
		if (heading.textContent !== copy) heading.textContent = copy;
		heading.hidden = !heading.textContent;
		if (row.hasAttribute('data-enabled')) {
			const model = acf.getField(jQuery(row.closest('.acf-field-flexible-content')));
			if (typeof model?.onClickToggleLayout === 'function') {
				let visibility = header.querySelector('.ssup-layout-visibility');
				if (!visibility) {
					visibility = make('button', 'ssup-layout-visibility');
					visibility.type = 'button';
					visibility.setAttribute('role', 'switch');
					visibility.setAttribute('aria-label', 'Show on page: ' + row.dataset.label);
					handle.after(visibility);
				}
				const shown = row.dataset.enabled === '1';
				visibility.setAttribute('aria-checked', String(shown));
				visibility.textContent = shown ? 'Shown' : 'Hidden';
				visibility.title = shown ? 'Hide this section on the page' : 'Show this section on the page';
			}
		}
		const controls = header.querySelector('.acf-fc-layout-controls');
		if (controls && !controls.querySelector('.ssup-move')) {
			for (const direction of ['up', 'down']) {
				const move = make('button', 'ssup-move dashicons dashicons-arrow-' + direction + '-alt2');
				move.type = 'button';
				move.dataset.move = direction;
				move.title = 'Move ' + direction;
				move.setAttribute('aria-label', 'Move ' + row.dataset.label + ' ' + direction);
				controls.insertBefore(move, controls.querySelector('[data-name="add-layout"]'));
			}
			for (const [name, action] of Object.entries({'add-layout': 'Insert before', 'duplicate-layout': 'Duplicate', 'remove-layout': 'Delete', 'more-layout-actions': 'More actions for', 'collapse-layout': 'Toggle'})) {
				controls.querySelector('[data-name="' + name + '"]')?.setAttribute('aria-label', action + ' ' + row.dataset.label);
			}
		}
		const toggle = header.querySelector('a[data-name="collapse-layout"]');
		toggle?.setAttribute('aria-expanded', String(!row.classList.contains('-collapsed')));
	}

	function prepareBuilder(field) {
		const group = field.dataset.name;
		const control = field.querySelector(':scope > .acf-input > .acf-flexible-content');
		const values = control?.querySelector(':scope > .values');
		if (!values || !builders.has(group) || control.classList.contains('ssup-section-builder')) return;
		control.classList.add('ssup-section-builder');
		const model = acf.getField(jQuery(field));
		const empty = control.querySelector(':scope > .no-value-message');
		if (empty && group === 'ssup_page_sections') empty.textContent = 'Select Add section to start building your page.';
		const rows = Array.from(values.children).filter(row => row.matches('.layout'));
		// Start with a page outline on first visit. Afterwards use ACF's own saved open/closed state.
		try {
			const id = document.getElementById('post_ID')?.value;
			const pref = 'ssup-editor-outline:' + id + ':' + group;
			if (id && rows.length && !localStorage.getItem(pref)) {
				if (!rows.some(row => row.classList.contains('-collapsed'))) rows.forEach(row => row.classList.add('-collapsed'));
				localStorage.setItem(pref, 'seen');
			}
		} catch { /* ACF retains its normal state when browser storage is unavailable. */ }
		const stateChanges = new MutationObserver(records => {
			new Set(records.map(record => record.target)).forEach(updateRow);
		});
		function attach(row) {
			updateRow(row);
			stateChanges.observe(row, {attributes: true, attributeFilter: ['class', 'data-enabled']});
		}
		rows.forEach(attach);
		function updateMoves() {
			const all = values.querySelectorAll(':scope > .layout');
			all.forEach((row, index) => {
				for (const move of row.querySelectorAll(':scope > .acf-fc-layout-actions-wrap .ssup-move')) {
					move.disabled = move.dataset.move === 'up' ? index === 0 : index === all.length - 1;
				}
			});
		}
		updateMoves();
		const announcement = make('span', 'screen-reader-text');
		announcement.setAttribute('role', 'status');
		control.append(announcement);
		const toolbar = make('div', 'ssup-editor-toolbar');
		const preview = previewButton();
		toolbar.append(make('span', '', 'Click Add section to choose a layout. Drag to reorder, click a thumbnail to preview, or click Shown to hide.'));
		if (preview) toolbar.append(preview);
		control.prepend(toolbar);
		// Leave the native picker available for older browsers or ACF versions.
		if (window.HTMLDialogElement?.prototype.showModal && model?.getPopupHTML && model.validateAdd && model.add && model.$layouts) {
			control.addEventListener('click', event => {
				const add = event.target.closest('[data-name="add-layout"]');
				if (!add || add.closest('.acf-flexible-content') !== control) return;
				event.preventDefault();
				event.stopPropagation();
				if (model.validateAdd()) openPicker(model, add);
			}, true);
		}
		control.addEventListener('click', e => {
			const button = e.target.closest('.ssup-layout-visibility, .ssup-move');
			const row = button?.closest('.layout');
			if (row?.parentElement !== values) return;
			if (!button.dataset.move) return model.onClickToggleLayout(e, jQuery(row));
			const up = button.dataset.move === 'up';
			const other = up ? row.previousElementSibling : row.nextElementSibling;
			if (!other?.matches('.layout')) return;
			// Follow ACF's drag lifecycle to preserve rich text and nested fields.
			acf.doAction('unmount', jQuery(row));
			if (up) other.before(row);
			else other.after(row);
			acf.doAction('remount', jQuery(row));
			model.render();
			model.$input().trigger('change');
			updateMoves();
			const position = Array.from(values.children).indexOf(row) + 1;
			announcement.textContent = row.dataset.label + ' moved to position ' + position + ' of ' + values.children.length + '.';
			(button.disabled ? row.querySelector('.ssup-move:enabled') : button)?.focus();
		});
		const changed = target => {
			const row = target.closest('.layout');
			if (row?.parentElement === values) updateRow(row);
		};
		field.addEventListener('input', e => changed(e.target));
		// ACF selectors dispatch changes through jQuery.
		jQuery(field).on('change.ssupSection', e => changed(e.target));
		new MutationObserver(records => {
			for (const rec of records) {
				for (const el of rec.addedNodes) if (el.nodeType === 1 && el.matches('.layout')) attach(el);
			}
			updateMoves();
		}).observe(values, {childList: true});
	}

	// Detail templates use native ACF accordions. Keep the underlying inputs so
	// validation can open panels and visibility changes never discard content.
	function prepareDetail(box) {
		if (box.classList.contains('ssup-fixed-editor')) return;
		const panels = box.querySelectorAll(':scope > .inside > .acf-accordion');
		if (!panels.length) return;
		box.classList.add('ssup-fixed-editor');
		const bar = make('div', 'ssup-editor-toolbar');
		bar.append(make('span', '', 'Open a section to edit its content. The template sets the order. Click Shown or Hidden to change visibility.'));
		const preview = previewButton();
		if (preview) bar.append(preview);
		panels[0].before(bar);
		let number = 0;
		for (const panel of panels) {
			const header = panel.querySelector(':scope > .acf-accordion-title');
			const content = panel.querySelector(':scope > .acf-accordion-content');
			const label = header?.querySelector('label');
			const group = content?.querySelector(':scope > .acf-fields > .acf-field-group');
			const fields = group?.querySelector(':scope > .acf-input > .acf-fields');
			if (!label || !fields) continue;
			const title = label.textContent.trim();
			const name = group.dataset.name;
			const key = {ssup_profile:'detail_summary', ssup_platform_intro:'tech_intro'}[name] || name.replace(/^ssup_/, '');
			const visible = fields.querySelector(':scope > [data-name="visible"]');
			const samples = fields.querySelector(':scope > [data-name="allow_sample"]');
			const checkbox = (samples || visible)?.querySelector('input[type="checkbox"]');
			panel.id = name.replace(/_/g, '-');
			content.id = panel.id + '-fields';
			const toggle = make('button', 'ssup-panel-toggle');
			toggle.type = 'button';
			toggle.setAttribute('aria-controls', content.id);
			if (visible) toggle.append(make('span', 'ssup-panel-number', String(++number)));
			const caption = make('span', 'ssup-panel-caption');
			const excerpt = make('span', 'ssup-layout-summary');
			caption.append(make('span', '', title), excerpt);
			toggle.append(caption);
			label.replaceWith(toggle);
			const sync = () => toggle.setAttribute('aria-expanded', String(panel.classList.contains('-open')));
			new MutationObserver(sync).observe(panel, {attributes: true, attributeFilter: ['class']});
			sync();
			const update = () => { excerpt.textContent = summary(panel, fields); };
			jQuery(fields).on('input.ssupDetail change.ssupDetail', update);
			update();
			if (available.has(key)) {
				const example = exampleButton(key, title);
				example.addEventListener('click', event => {
					event.stopPropagation();
					openExample(key, title, example);
				});
				header.prepend(example);
			}
			if (checkbox) {
				const button = make('button', 'ssup-layout-visibility');
				button.type = 'button';
				button.setAttribute('role', 'switch');
				button.setAttribute('aria-label', samples ? 'Allow sample requests' : 'Show on page: ' + title);
				const showStatus = () => {
					button.setAttribute('aria-checked', String(checkbox.checked));
					button.textContent = samples ? (checkbox.checked ? 'Samples on' : 'Samples off')
						: (checkbox.checked ? 'Shown' : 'Hidden');
				};
				button.addEventListener('click', event => {
					event.stopPropagation();
					checkbox.click();
				});
				jQuery(checkbox).on('change.ssupDetail', showStatus);
				if (visible) visible.hidden = true;
				header.append(button);
				showStatus();
			}
			header.addEventListener('click', () => {
				const hash = panel.classList.contains('-open') ? '' : '#' + panel.id;
				history.replaceState(history.state, '', location.pathname + location.search + hash);
			});
			if (location.hash === '#' + panel.id) {
				if (!panel.classList.contains('-open')) toggle.click();
				requestAnimationFrame(() => panel.scrollIntoView({block: 'start'}));
			}
		}
	}

	function enhance(scope) {
		scope.querySelectorAll('.ssup-settings-grid select').forEach(select => {
			select.onchange = () => {
				const link = select.parentElement.querySelector('[data-edit-menu]');
				const url = new URL(link.href);
				url.searchParams.set('menu', select.value);
				link.href = url.href;
				link.textContent = select.value === '0' ? 'Create menu ↗' : 'Edit menu ↗';
			};
		});
		scope.querySelectorAll('#acf-group_ssup_profile, #acf-group_ssup_platform').forEach(prepareDetail);
		if (scope.matches?.('.acf-field-flexible-content')) prepareBuilder(scope);
		scope.querySelectorAll('.acf-field-flexible-content').forEach(prepareBuilder);
	}
	document.addEventListener('click', e => {
		const trigger = e.target.closest('.ssup-example-button');
		if (trigger && available.has(trigger.dataset.example)) openExample(trigger.dataset.example, trigger.dataset.exampleTitle, trigger);
	});
	acf.addAction('append', $el => { if ($el?.[0]) enhance($el[0]); });
	acf.addAction('ready', function () {
		enhance(document);
	});
})();
