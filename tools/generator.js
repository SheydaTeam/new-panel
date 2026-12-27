/* Offline editor for Panels, standalone Components and Form-based Meta Boxes. */
(function () {
	'use strict';
	const $ = id => document.getElementById(id);
	const catalog = window.SheydaComponentCatalog;
	const generator = window.SheydaGenerator;
	const nativeTypes = ['input', 'textarea', 'switch', 'select', 'checkbox', 'radio', 'button_set', 'image_select', 'color', 'text_editor', 'image', 'divider', 'notice'];
	const field = (id, label) => ({kind: 'Component', id, label, type: 'input', settings: {}, choices: [], children: []});
	const branch = (kind, id, label, children=[]) => ({kind, id, label, children});
	const roots = {
		panel: branch('Panel', 'site_settings', 'Site settings', [
			branch('Section', 'general', 'General', [branch('Page', 'appearance', 'Appearance', [field('site_title', 'Site title')])])
		]),
		standalone: field('byline', 'Contributor'),
		metabox: {...branch('Meta Box', 'post_details', 'Post details', [field('credit', 'Credit line')]), postType: 'post'}
	};
	const selection = {...roots};
	let mode = 'panel';
	let output;
	const kinds = {Panel: 'Section', Section: 'Page', Page: 'Component', 'Meta Box': 'Component', Tab: 'Component'};
	const canonical = Object.keys(catalog).filter(type => catalog[type].canonical === type);
	function childKind(node) {
		if (node.type === 'repeater') return 'Component';
		if (node.type === 'tab') return 'Tab';
		return kinds[node.kind];
	}
	function element(tag, text, className) {
		const el = document.createElement(tag);
		if (text !== undefined) el.textContent = text;
		if (className) el.className = className;
		return el;
	}
	function button(text, action, className) {
		const el = element('button', text, className);
		el.type = 'button';
		el.addEventListener('click', action);
		return el;
	}
	function descendants(root) { return [root, ...root.children.flatMap(descendants)]; }
	function parent(node) { return descendants(roots[mode]).find(item => item.children.includes(node)); }
	function choose(node) {
		selection[mode] = node;
		refresh();
	}
	function add(owner) {
		const kind = childKind(owner);
		let count = 1;
		const ids = new Set(descendants(roots[mode]).map(n => n.id));
		const base = kind === 'Component' ? 'field' : kind.toLowerCase();
		while (ids.has(`${base}_${count}`)) count++;
		const id = `${base}_${count}`, label = `${kind} ${count}`;
		const node = kind === 'Component' ? field(id, label) : branch(kind, id, label);
		owner.children.push(node);
		choose(node);
		$('node-label').focus();
		$('node-label').select();
	}
	function outline() {
		const list = nodes => {
			const ul = element('ul');
			for (const node of nodes) {
				const li = element('li');
				const link = button(node.label || '(Untitled)', () => choose(node));
				link.dataset.kind = node.kind;
				link.dataset.id = node.id;
				link.append(element('small', node.kind === 'Component' ? node.type : node.kind));
				link.setAttribute('aria-current', String(node === selection[mode]));
				li.append(link);
				if (node.children.length) li.append(list(node.children));
				ul.append(li);
			}
			return ul;
		};
		$('outline').replaceChildren(list([roots[mode]]));
	}
	function control(label, id, value, onChange, options={}) {
		const wrap = element('div');
		const caption = element('label', label);
		caption.htmlFor = id;
		const el = element(options.items ? 'select' : options.multiline ? 'textarea' : 'input');
		if (options.items) {
			for (const item of options.items) {
				const [v, title] = Array.isArray(item) ? item : [item, item];
				el.add(new Option(title, v));
			}
		} else if (options.multiline) el.rows = 3;
		else el.type = options.number ? 'number' : 'text';
		if (options.placeholder) el.placeholder = options.placeholder;
		el.id = id;
		el.value = value;
		el.addEventListener(options.items ? 'change' : 'input', () => onChange(el.value));
		wrap.append(caption, el);
		const required = ['node-label', 'node-id', 'post-type', 'field-type', 'attr-name'].includes(id)
			|| /^choice-\d+-(value|label)$/.test(id) || Boolean(options.required);
		window.SheydaRegistration.markField(el, required, caption);
		return wrap;
	}
	const friendly = key => key.charAt(0).toUpperCase() + key.slice(1).replaceAll('_', ' ');
	function panelUI(node, host) {
		if (!node.settings) node.settings = {};
		const settings = node.settings;
		host.append(element('h3', 'Panel arguments'));
		const text = (key, label, placeholder = '') => host.append(control(label, 'panel-' + key.replaceAll('_', '-'),
			settings[key] ?? '', v => {settings[key] = v; preview();}, {placeholder}));
		const number = (key, label, placeholder = '') => host.append(control(label, 'panel-' + key.replaceAll('_', '-'),
			settings[key] ?? '', v => {settings[key] = v; preview();}, {number: true, placeholder}));
		const toggle = (key, label, fallback) => host.append(control(label, 'panel-' + key.replaceAll('_', '-'),
			String(settings[key] ?? fallback), v => {settings[key] = v === 'true'; preview();}, {items: ['true', 'false']}));
		text('options_name', 'Automatic settings Option', 'sheyda_panel_' + node.id);
		text('page_title', 'Page title', 'Defaults to the display label');
		text('menu_title', 'Menu title', 'Defaults to the display label');
		text('menu_slug', 'Menu slug', 'Defaults to the Panel name');
		text('menu_parent', 'Parent menu slug', 'Empty for a top-level menu');
		text('menu_icon', 'Menu icon', 'WordPress dashicon class or URL');
		number('menu_position', 'Menu position', 'WordPress menu position');
		text('menu_capability', 'Menu capability', 'manage_options');
		text('logo', 'Logo URL', 'THE_PLUGIN_URL . "/assets/logo.jpg"');
		phpHint(host, 'panel-logo');
		text('version', 'Version', 'Optional Client release version');
		number('schema_version', 'Schema version', '1');
		text('default_page', 'Default Page ID', 'Optional default Page ID');
		text('css_path', 'CSS output directory', 'Relative path under the Panel uploads directory');
		text('css_filename', 'CSS filename base', 'Defaults to panel-{name}');
		toggle('admin_bar', 'Admin bar link', false);
		toggle('sidebar', 'Sidebar', true);
		const i18n = typeof settings.i18n === 'string' ? settings.i18n : settings.i18n ? JSON.stringify(settings.i18n) : '';
		host.append(control('Panel i18n overrides (JSON object)', 'panel-i18n', i18n, v => {settings.i18n = v; preview();}, {multiline: true}));
	}
	function phpHint(host, id) {
		const hint = $('php-hint').content.firstElementChild.cloneNode(true);
		hint.id = id + '-hint';
		host.append(hint);
		$(id).setAttribute('aria-describedby', hint.id);
	}
	function choicesUI(node, host) {
		host.append(element('h3', 'Options'));
		if (node.type === 'icon_picker') {
			host.append(element('p', 'Each choice adds one icon to the Select icon dialog. Enter its CSS classes as Value (e.g. dashicons dashicons-admin-home) and the text shown beside it as Label (e.g. Home). Selecting the icon saves the class list.'));
		}
		node.choices.forEach((choice, index) => {
			const row = element('div', undefined, 'row');
			for (const key of ['value', 'label', ...(node.type === 'image_select' ? ['url'] : [])]) {
				row.append(control(friendly(key), `choice-${index}-${key}`, choice[key] || '', v => {choice[key] = v; preview();}));
			}
			row.append(button('Remove choice', () => {node.choices.splice(index, 1); refresh();}, 'quiet'));
			host.append(row);
		});
		host.append(button('Add choice', () => {
			let i = 1;
			while (node.choices.some(c => c.value === 'option_' + i)) i++;
			node.choices.push({value: 'option_' + i, label: 'Option ' + i});
			refresh();
		}));
	}
	function libraryUI(node, host) {
		const selected = node.settings.library;
		const types = new Set(['image', 'audio', 'video', 'application/pdf', 'text/plain', 'application/zip', ...selected]);
		host.append(control('Library', 'attr-library', '', () => {
			node.settings.library = Array.from(select.selectedOptions, option => option.value);
			preview();
		}, {items: [...types]}));
		const select = $('attr-library');
		select.multiple = true;
		for (const option of select.options) option.selected = selected.includes(option.value);
		host.append(control('Custom type', 'custom-type', '', () => custom.setCustomValidity(''), {placeholder: 'image/webp'}));
		const custom = $('custom-type');
		function insert() {
			const type = custom.value.trim().toLowerCase();
			if (!/^[a-z0-9][a-z0-9!#$&^_.+-]*(?:\/[a-z0-9][a-z0-9!#$&^_.+-]*)?$/.test(type)) {
				custom.setCustomValidity('Enter a media category or MIME type.');
				custom.reportValidity();
				return;
			}
			node.settings.library = [...new Set([...node.settings.library, type])];
			refresh();
			$('custom-type').focus();
		}
		custom.onkeydown = event => { if (event.key === 'Enter' && !event.isComposing) insert(); };
		host.append(button('Add type', insert), button('Clear selection', () => {
			select.selectedIndex = -1;
			select.dispatchEvent(new Event('change'));
		}));
	}
	function settingsUI(node, host) {
		const schema = generator.builderSchema(node.type);
		const {canonical, defaults} = catalog[node.type];
		const dependency = generator.dependentField(node.type);
		const visible = node.type === 'input' ? generator.inputOptions(node.settings.input_type) : {};
		const choiceKey = schema.options ? 'options' : node.type === 'image_select' ? 'items' : node.type === 'icon_picker' ? 'library' : null;
		const specific = Object.keys(schema).filter(key => !Object.hasOwn(catalog.divider.schema, key));
		const order = new Set([...(generator.afterType[canonical] || []), ...specific, 'default', ...generator.primary, ...Object.keys(schema)]);
		const properties = [...order].filter(key => {
			if (!Object.hasOwn(schema, key) || visible[key] === false || (node.type === 'input' && key === 'state')) return false;
			if (key === dependency?.key && node.settings[dependency.source] !== dependency.value) return false;
			if (mode === 'metabox' && ['select2', 'select2_options', 'ajax', 'lazy', 'enqueue_frontend'].includes(key)) return false;
			if (key === 'default') return generator.valueType(node) !== 'none';
			if (key === 'name') return node === roots.standalone;
			return !['id', 'label', 'value', 'title', 'ajax_action', 'input_id', 'button_id', 'nonce'].includes(key)
				&& (specific.includes(key) || ['string', 'boolean', 'integer', 'number', 'classes'].includes(schema[key]) || Array.isArray(schema[key]));
		});
		function label(key) {
			if (key === 'file_url') return 'Stylesheet File url';
			const rule = key === 'default' ? generator.valueType(node) : schema[key];
			return friendly(key) + (key !== 'size' && ['array', 'object'].includes(rule) ? ' (JSON)' : '');
		}
		function refreshAttribute(key, previousType) {
			if (generator.valueType(node) !== previousType) delete node.settings.default;
			refresh();
			($(key === 'size' ? 'attr-width' : 'attr-' + key) || $('new-attribute')).focus();
		}
		host.append(element('h3', 'Attributes'));
		if (schema.min_date) host.append($('date-limits-help').content.cloneNode(true));
		const remaining = [];
		for (const key of properties) {
			if (key === choiceKey) {
				if (!node.settings.data && !node.customProvider) choicesUI(node, host);
				continue;
			}
			if (key === 'fields' || key === 'tabs') {
				host.append(button('Add ' + childKind(node), () => add(node), 'add'));
				continue;
			}
			if (!Object.hasOwn(node.settings, key)) {
				remaining.push(key);
				continue;
			}
			if (key === 'name') host.append(element('hr'));
			const value = node.settings[key];
			const remove = button('Remove ' + friendly(key), () => {
				const previousType = generator.valueType(node);
				delete node.settings[key];
				if (key === 'data') node.customProvider = false;
				refreshAttribute(key, previousType);
			}, 'quiet');
			if (key === 'size') {
				const row = element('div', undefined, 'row');
				for (const dim of ['width', 'height']) row.append(control(friendly(dim) + ' (px)', 'attr-' + dim, value[dim] ?? '', v => {
					value[dim] = v; preview();
				}, {number: true}));
				host.append(row, remove);
				continue;
			}
			if (key === 'library') {
				libraryUI(node, host);
				host.append(remove);
				continue;
			}
			const rule = schema[key];
			const type = key === 'default' ? generator.valueType(node) : rule;
			const bool = type === 'boolean';
			const opts = {
				required: ['integer', 'number'].includes(type) || (key === 'default' && ['array', 'object'].includes(type)),
				items: bool ? ['true', 'false'] : Array.isArray(rule) ? rule : undefined,
				number: ['integer', 'number'].includes(type),
				multiline: ['array', 'object'].includes(type) || key === 'description'
			};
			if (key === 'autocomplete') opts.items = [['', 'Default'], ...generator.autocompleteTokens];
			if (key === 'data') opts.items = [['', 'Default (static options)'], ...catalog.select.providers, ['custom', 'Custom…']];
			if (key === 'dropzone') opts.items = [['', `Default (${defaults.dropzone ?? false})`], 'true', 'false'];
			const expression = key === 'file_url' && mode === 'panel';
			const display = expression ? value.source ?? value : value;
			host.append(control(label(key), 'attr-' + key, display, v => {
				const previousType = generator.valueType(node);
				node.settings[key] = rule === 'boolean' ? v === 'true' : v;
				if (expression && v.trim()) node.settings[key] = new window.SheydaRegistration.PhpExpression(v);
				if (key === 'dropzone' && !v) node.settings[key] = '';
				if (key === 'data') node.customProvider = v === 'custom';
				if (key === dependency?.source || key === 'data' || ['input_type', 'multiple', 'range'].includes(key)) {
					refreshAttribute(key, previousType);
				} else preview();
			}, opts));
			if (expression) phpHint(host, 'attr-file_url');
			if (key === 'file_url' && mode === 'standalone') {
				$('attr-file_url').placeholder = 'Plain URL or stylesheet handle for JSON';
			}
			if (key === 'data' && node.customProvider) {
				host.append(control('Custom provider ID', 'custom-provider-id', node.providerId || '', v => {
					node.providerId = v; preview();
				}, {required: true, placeholder: 'shop_brands'}));
				const link = element('a', 'Custom provider example');
				link.href = '../docs/index.html#custom-provider-id';
				link.target = '_blank';
				host.append(link);
			}
			if (key === 'min_date' || key === 'max_date') {
				const input = host.querySelector('#attr-' + key);
				input.placeholder = '2026-01-01 or 1767225600';
				input.setAttribute('aria-describedby', 'date-hint');
				const row = element('div', '', 'date-bound');
				const calendar = button('Calendar', () => window.SheydaDateCalendar(input, node.settings.time_picker === true, friendly(key)));
				calendar.ariaLabel = `Persian calendar for ${friendly(key)}`;
				calendar.setAttribute('aria-haspopup', 'dialog');
				input.before(row);
				row.append(input, calendar);
			}
			host.append(remove);
		}
		if (remaining.length) {
			host.append(control('Add an attribute', 'new-attribute', '', key => {
				if (!key) return;
				const rule = schema[key];
				const type = key === 'default' ? generator.valueType(node) : rule;
				let initial = catalog[node.type].defaults[key] ?? '';
				if (Array.isArray(rule)) initial = initial || rule[0];
				if (type === 'boolean') initial = key === 'default' ? 'false' : Boolean(initial);
				if (['array', 'object'].includes(type)) initial = '[]';
				if (key === 'size') initial = {};
				if (key === 'library') initial = [];
				if (key === 'dropzone' || key === 'ajax') initial = '';
				const previousType = generator.valueType(node);
				node.settings[key] = initial;
				refreshAttribute(key, previousType);
			}, {items: [['', 'Select an attribute…'], ...remaining.map(k => [k, label(k)])]}));
			$('new-attribute').querySelector('option[value="name"]')?.before(element('hr'));
		}
	}
	function edit() {
		const node = selection[mode], host = $('editor');
		host.replaceChildren();
		$('editor-heading').textContent = node.kind + ' settings';
		const owner = parent(node);
		$('remove').hidden = !owner;
		const row = element('div', undefined, 'row');
		row.append(control('Display label', 'node-label', node.label, v => {node.label = v; outline(); preview();}),
			control(node.kind === 'Panel' ? 'Panel name' : 'ID', 'node-id', node.id, v => {node.id = v; outline();preview();}));
		host.append(row);
		if (node.kind === 'Panel') panelUI(node, host);
		if (node.kind === 'Meta Box') host.append(control('Post type', 'post-type', node.postType, v => {node.postType = v;preview();}));
		if (node.kind === 'Component') {
			host.append(control('Registered type', 'field-type', node.type, v => {
				if ((node.children.length || Object.keys(node.settings).length || node.choices.length) && !window.confirm('Change type and clear this Component’s attributes, choices and children?')) { $('field-type').value = node.type; return; }
				node.type = v;
				delete node.customProvider;
				delete node.providerId;
				node.settings = {}; node.choices = []; node.children = [];
				if (catalog[v].schema.options || ['image_select', 'icon_picker'].includes(v)) node.choices.push({value: v === 'icon_picker' ? 'dashicons dashicons-admin-home' : 'first', label: v === 'icon_picker' ? 'Home' : 'First choice'});
				refresh();
			}, {items: (mode === 'metabox' ? nativeTypes : canonical).map(t => {
				const alias = Object.keys(catalog).find(key => key !== t && catalog[key].canonical === t);
				return [t, friendly(t) + (alias ? ` (Alias: ${alias})` : '')];
			})}));
			settingsUI(node, host);
		}
		if (node.kind !== 'Component' && childKind(node)) host.append(button('Add ' + childKind(node), () => add(node), 'add'));
		if (owner && owner.children.length > 1) {
			const order = element('div', undefined, 'actions add');
			for (const [label, step] of [['Move up', -1], ['Move down', 1]]) {
				const index = owner.children.indexOf(node), target = index + step;
				const move = button(label, () => {
					owner.children.splice(index, 1); owner.children.splice(target, 0, node);refresh();
				});
				move.disabled = target < 0 || target >= owner.children.length;
				order.append(move);
			}
			host.append(order);
		}
	}
	function preview() {
		$('status').textContent = '';
		const single = mode === 'standalone';
		$('format').hidden = $('format-label').hidden = !single;
		$('download').textContent = single ? 'Download config JSON' : 'Download plugin ZIP';
		const json = single && $('format').value === 'json';
		$('copy').textContent = json ? 'Copy JSON' : 'Copy PHP';
		$('instructions').textContent = single ?
			'Use the config and PHP example in your settings page’s render callback, after WordPress init. The host supplies the current value, form, save handler and any interactive scripts.' :
			'Activate Sheyda Panel, then upload this ZIP under Plugins → Add New → Upload Plugin and activate it. ' + (mode === 'panel' ? 'Open the generated menu to edit and save the Automatic Pages.' : 'Open the chosen post type in the editor. The box uses native Form controls and saves to post metadata.');
		try {
			output = generator.build(mode, roots[mode]);
			$('source').textContent = json ? output.json : output.php;
			$('error').hidden = true;
		} catch (error) {
			output = null; $('source').textContent = '';
			$('error').textContent = error.message;
			$('error').hidden = false;
		}
		$('copy').disabled = $('download').disabled = !output;
	}
	function refresh() { outline(); edit(); preview(); }
	for (const tab of document.querySelectorAll('[data-mode]')) tab.addEventListener('click', () => {
		mode = tab.dataset.mode;
		for (const other of document.querySelectorAll('[data-mode]')) other.setAttribute('aria-pressed', String(other === tab));
		refresh();
	});
	$('remove').addEventListener('click', () => {
		const node = selection[mode], owner = parent(node);
		if (!owner || (node.children.length && !window.confirm('Remove this item and its children?'))) return;
		owner.children.splice(owner.children.indexOf(node), 1);
		choose(owner);
	});
	$('format').addEventListener('change', preview);
	$('copy').addEventListener('click', async () => {
		try {
			await navigator.clipboard.writeText($('source').textContent);
			$('status').textContent = 'Copied to clipboard.';
		} catch {
			$('preview').open = true;
			const range = document.createRange();
			range.selectNodeContents($('source'));
			const selection = window.getSelection();
			selection.removeAllRanges();
			selection.addRange(range);
			$('status').textContent = 'Output selected. Use your browser’s Copy command.';
		}
	});
	$('download').addEventListener('click', () => {
		const single = mode === 'standalone';
		const blob = single ? new Blob([output.json], {type: 'application/json'}) : generator.pluginZip(output.file, output.php);
		const url = URL.createObjectURL(blob), link = element('a');
		link.href = url;
		link.download = output.file + (single ? '.json' : '.zip');
		document.body.append(link); link.click(); link.remove();
		setTimeout(() => URL.revokeObjectURL(url), 1000);
		$('status').textContent = 'Download started: ' + link.download;
	});
	refresh();
})();
