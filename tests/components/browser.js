/* Exercises emitted markup and the shipped libraries, including WordPress Quicktags. */
addEventListener('load', () =>
	setTimeout(async () => {
		const out = document.querySelector('#out');
		let count = 0;
		function check(value, label) {
			if (!value) throw Error(label);
			count++;
		}
		try {
			const api = window.SheydaPanelComponents;
			let keySequence = 0;
			async function press(key) {
				window.sheydaTestKey = { key, sequence: ++keySequence };
				for (let i = 0; i < 100 && window.sheydaTestKeyDone !== keySequence; i++)
					await new Promise((resolve) => setTimeout(resolve, 25));
				if (window.sheydaTestKeyDone !== keySequence) throw Error('Keyboard driver missed ' + key);
			}
			const field = (id, root = document) =>
				[...root.querySelectorAll('[data-sheyda-component]')].find(
					(el) => JSON.parse(el.dataset.sheydaComponent).path.at(-1) === id,
				);
			const click = (root, action) =>
				root.querySelector('[data-sheyda-action="' + action + '"]').click();
			const box = field('rows').querySelector('.shp_repeater-wrap');
			const rows = () =>
				[...box.querySelector(':scope > [data-sheyda-rows]').children].map(
					(slot) => slot.firstElementChild,
				);
			const order = () => JSON.parse(box.querySelector(':scope > [data-sheyda-order]').value);
			check(!api.instance(field('picker')), 'hidden Page must defer datepicker');
			document.querySelector('#page').hidden = false;
			api.refresh();
			check(
				field('divider_dependent').hidden && !field('separator').hidden,
				'a registered display-only Component has no value for is_set',
			);
			const contacts = field('contacts');
			const contactInputs = () => [...contacts.querySelectorAll('[data-sheyda-input]')];
			const label = contacts.querySelector('label[for]');
			click(contacts, 'multi-add');
			check(contactInputs().length === 1 && contactInputs()[0].type === 'email' && label.control === contactInputs()[0], 'first added input type and label');
			click(contacts, 'multi-add');
			click(contacts, 'multi-add');
			check(contactInputs().length === 2 && contactInputs()[1].type === 'tel', 'Multi Text maximum counts editable items');
			click(contacts, 'multi-remove');
			click(contacts, 'multi-remove');
			check(contactInputs().length === 1 && label.control === contactInputs()[0], 'minimum and label after first item removal');
			const titled = field('masked_heading');
			const heading = titled.querySelector('[data-sheyda-action="row-toggle"]');
			check(heading.textContent === 'Public caption', 'only registered public values in row title');
			field('caption', titled).querySelector('input').value = '';
			api.refresh();
			check(heading.textContent === heading.dataset.fallback && !!heading.textContent, 'cleared title restores translated row label');
			const lock = field('lock_actions').querySelector('[type=checkbox]');
			const link = field('action_link').querySelector('a');
			const choice = field('action_choice').querySelector('select');
			check(!link.hasAttribute('href') && choice.disabled, 'initial Automatic control lock');
			lock.click();
			api.refresh();
			check(
				link.getAttribute('href') === '#target' && !choice.disabled &&
					!choice.options[0].disabled && choice.options[1].disabled,
				'unlocking restores the link and preserves option-specific restrictions',
			);
			lock.click();
			api.refresh();
			check(!link.hasAttribute('href') && choice.disabled, 'live Condition relocks controls');
			const tabs = [...field('sections').querySelectorAll('[role=tab]')];
			for (const direction of ['ltr', 'rtl']) {
				tabs[0].parentNode.dir = direction;
				tabs[0].focus();
				tabs[0].dispatchEvent(new KeyboardEvent('keydown', { key: direction === 'ltr' ? 'ArrowRight' : 'ArrowLeft', bubbles: true }));
				api.refresh();
				check(document.activeElement === tabs[1] && tabs[1].tabIndex === 0 && tabs[0].tabIndex === -1, direction + ' keyboard tab selection');
				check(document.getElementById(tabs[1].getAttribute('aria-controls')).getAttribute('aria-labelledby') === tabs[1].id, direction + ' labelled panel');
				tabs[1].dispatchEvent(new KeyboardEvent('keydown', { key: 'Home', bubbles: true }));
				api.refresh();
				check(document.activeElement === tabs[0] && tabs[0].tabIndex === 0, direction + ' Home returns focus');
			}
			tabs[1].click();
			api.refresh();
			for (const name of ['picker', 'choices', 'color', 'range', 'code', 'slider', 'files'])
				check(api.instance(field(name)), name + ' library initialization: ' + field(name).innerText);
			const initialized = new Map(['picker', 'choices', 'color', 'range', 'code', 'slider', 'files'].map((id) => [id, api.instance(field(id))]));
			tabs[0].click();
			api.refresh();
			tabs[1].click();
			api.refresh();
			for (const [id, instance] of initialized)
				check(instance === api.instance(field(id)), id + ' reactivation reuses its library instance');
			const select = field('choices').querySelector('.select2-selection');
			select.focus();
			await press('Enter');
			check(!!document.querySelector('.select2-container--open .select2-dropdown'), 'keyboard opens Select2');
			await press('Escape');
			check(!document.querySelector('.select2-dropdown') && document.activeElement === select, 'Select2 restores keyboard focus');
			const opener = field('icons').querySelector('[data-sheyda-action=icon-open]');
			opener.focus();
			await press('Enter');
			const dialog = field('icons').querySelector('dialog');
			check(dialog.open && dialog.contains(document.activeElement) && !!dialog.getAttribute('aria-label'), 'labelled icon dialog receives keyboard focus (open=' + dialog.open + ', focus=' + document.activeElement.tagName + ')');
			await press('Escape');
			check(!dialog.open && document.activeElement === opener, 'Escape returns focus to the icon control');
			check(api.instance(field('picker')).setDate, 'actual persian-datepicker API');
			check(
				api.instance(field('range')).length === 2 && api.instance(field('code')).session,
				'two local date instances and actual Ace session',
			);
			check(
				jQuery(field('files')).data('sheydaPanelDropzone')?.options.params._wpnonce,
				'Dropzone uses authenticated WordPress upload parameters',
			);
			click(box, 'row-add');
			const first = rows()[0],
				key = first.dataset.row;
			check(
				/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/.test(key),
				'browser UUIDv4',
			);
			const editor = field('editor', first);
			check(editor.hidden && !api.instance(editor), 'hidden editor deferred');
			field('enabled', first).querySelector('[type=checkbox]').click();
			api.refresh();
			const area = editor.querySelector('textarea');
			check(
				!editor.hidden && area?.rows === 6 && area.name.includes('[' + key + '][editor]'),
				'UUID editor name and registered settings',
			);
			check(window.QTags?.getInstance(area.id), 'WordPress Quicktags initialized');
			const richId = field('rich', first).querySelector('textarea').id;
			for (let i = 0; i < 60 && !window.tinymce?.get(richId)?.initialized; i++)
				await new Promise((resolve) => setTimeout(resolve, 50));
			const rich = window.tinymce?.get(richId);
			check(
				rich?.initialized && rich.settings.toolbar1 === 'bold,italic',
				'WordPress TinyMCE initialized with trusted toolbar',
			);
			rich.setContent('<p>rich content</p>');
			area.value = 'edited';
			const inner = field('children', first);
			click(inner, 'row-add');
			const nested = inner.querySelector('[data-row]');
			field('label', nested).querySelector('input').value = 'child';
			check(
				api.instance(field('rows'))?.onSwapEnd && api.instance(inner)?.onSwapEnd,
				'Swapy initialized on both levels',
			);
			const direct = (row, action) =>
				row
					.querySelector(':scope > .shp_repeater-item-body > [data-sheyda-action="row-' + action + '"]')
					.click();
			direct(first, 'copy');
			const copy = rows()[1],
				key2 = copy.dataset.row;
			check(
				key !== key2 &&
					field('children', copy).querySelector('[data-row]').dataset.row !== nested.dataset.row,
				'fresh nested duplicate identities',
			);
			const secondArea = field('editor', copy).querySelector('textarea');
			check(
				secondArea?.value === 'edited' &&
					secondArea.id !== area.id &&
					field('label', copy).querySelector('input').value === 'child',
				'duplicate preserves live edits',
			);
			const move = copy.querySelector(':scope > .shp_repeater-item-body > [data-sheyda-action=row-up]');
			move.focus();
			await press('Enter');
			check(
				order().join() === [key2, key].join() && document.getElementById(area.id) === area,
				'move preserves order and editor identity',
			);
			// Deliver a pointer drag through the real Swapy listeners and layout rectangles.
			await new Promise((resolve) => setTimeout(resolve, 150));
			const handle = copy.querySelector('[data-swapy-handle]'),
				target = first.parentElement;
			const from = handle.getBoundingClientRect(),
				to = target.getBoundingClientRect();
			const points = [
				{ x: from.x + from.width / 2, y: from.y + from.height / 2 },
				{ x: to.x + to.width / 2, y: to.y + to.height / 2 },
			];
			async function drag(attempt) {
				window.sheydaTestDrag = { attempt, points };
				for (let i = 0; i < 150 && window.sheydaTestDropped !== attempt; i++)
					await new Promise((resolve) => setTimeout(resolve, 40));
				if (window.sheydaTestDropped !== attempt) throw Error('Missing drag ' + attempt);
			}
			const lockRows = field('lock_rows').querySelector('[type=checkbox]');
			lockRows.click();
			api.refresh();
			await drag(1);
			check(order().join() === [key2, key].join(), 'a disabled Repeater blocks pointer sorting');
			lockRows.click();
			api.refresh();
			await drag(2);
			check(order().join() === [key, key2].join(), 'Swapy drag updates canonical order');
			check(
				window.tinymce.get(richId) === rich && rich.getContent().includes('rich content'),
				'rich editor content and identity survive drag',
			);
			document.dispatchEvent(new Event('submit', { bubbles: true }));
			const submitted = new FormData(document.querySelector('#form'));
			check(
				submitted.get(document.getElementById(richId).name).includes('rich content'),
				'WordPress editor submit synchronization',
			);
			check(submitted.get(area.name) === 'edited', 'editable content submitted');
			direct(copy, 'remove');
			check(
				order().join() === key &&
					!window.QTags.getInstance(secondArea.id) &&
					window.QTags.getInstance(area.id),
				'editor teardown only on removed row',
			);
			check(!document.querySelector('[data-condition-error]'), 'no runtime diagnostics');
			const nav = document.createElement('button'),
				panelElement = document.querySelector('#page');
			document.body.append(nav);
			api.registerNavigation(nav, {
				panel: 'Fixture',
				type: 'page',
				id: 'other',
				definition: { name: '@page.custom.rows.*.enabled', operator: '===', value: false },
				targets: [panelElement],
			});
			api.refresh();
			check(
				nav.hidden && panelElement.hidden && !area.disabled,
				'navigation visibility never disables fields',
			);
			out.textContent = 'PASS ' + count + ' browser assertions';
		} catch (error) {
			out.textContent = 'FAIL ' + error.stack;
		}
	}, 100),
);
