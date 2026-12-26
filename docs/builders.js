/* Offline registration builders. User input is always treated as data. */
(function () {
	'use strict';
	const node = (id) => document.getElementById(id);
	const catalog = window.SheydaComponentCatalog;
	const reserved = ['__sheyda_panel_meta', '_page_parts', '__page_present', '__sheyda_panel_order'];
	const destinations = {
		Panel: 'Place this in a WordPress init callback (default priority 10). Build translated labels inside that callback.',
		Section: 'Insert after registering the owning $panel.',
		Page: 'Insert after registering $section. Automatic Pages require options_name on the owning Panel.',
		'Page Part': 'Insert after registering $page. On a Custom Page, place the Part in its render callback.',
		Component: 'Insert after registering $page. For a Page Part, use $part as the receiver.'
	};
	const { quote, literal, accepts, validatePanelArgs } = window.SheydaRegistration;
	function optional(value, key, args) {
		if (value.trim() !== '') args[key] = value;
	}
	function panelArguments(id, title) {
		const option = node('option').value;
		if (!option.trim()) throw Error('Enter a WordPress Option name.');
		const args = {name: id, page_title: title, options_name: option};
		optional(node('panel-menu-title').value, 'menu_title', args);
		optional(node('panel-menu-slug').value, 'menu_slug', args);
		optional(node('panel-menu-parent').value, 'menu_parent', args);
		optional(node('panel-menu-icon').value, 'menu_icon', args);
		const position = node('panel-menu-position').value;
		if (position.trim() !== '') {
			const parsed = Number(position);
			if (!Number.isFinite(parsed)) throw Error('Enter a finite number for Panel menu_position.');
			args.menu_position = parsed;
		}
		optional(node('panel-menu-capability').value, 'menu_capability', args);
		optional(node('panel-logo').value, 'logo', args);
		optional(node('panel-version').value, 'version', args);
		const schema = node('panel-schema-version').value;
		if (schema.trim() === '' || !Number.isSafeInteger(Number(schema)) || Number(schema) < 0) throw Error('Enter a non-negative integer for Panel schema_version.');
		if (Number(schema) !== 1) args.schema_version = Number(schema);
		if (node('panel-admin-bar').checked) args.admin_bar = true;
		optional(node('panel-css-path').value, 'css_path', args);
		optional(node('panel-css-filename').value, 'css_filename', args);
		optional(node('panel-default-page').value, 'default_page', args);
		if (node('panel-sidebar').value === 'false') args.sidebar = false;
		const i18nText = node('panel-i18n').value.trim();
		if (i18nText !== '' && i18nText !== '{}') {
			let i18n;
			try {
				i18n = JSON.parse(i18nText);
			} catch {
				throw Error('Enter valid JSON for Panel i18n overrides.');
			}
			if (i18n === null || Array.isArray(i18n) || typeof i18n !== 'object') throw Error('Panel i18n overrides must be a JSON object.');
			args.i18n = i18n;
		}
		return validatePanelArgs(args);
	}
	const {fieldConfig, valueType} = window.SheydaGenerator;
	const shared = Object.keys(catalog.divider.schema);
	function element(parent, tag, text = '') {
		const el = document.createElement(tag);
		el.textContent = text;
		parent.append(el);
		return el;
	}
	function control(parent, label, choices) {
		const wrapper = element(parent, 'label', label);
		const input = element(wrapper, choices ? 'select' : 'input');
		if (choices) for (const choice of choices) input.add(new Option(choice, choice));
		return input;
	}
	function invalid(input, message) {
		input.setAttribute('aria-invalid', 'true');
		input.setAttribute('aria-describedby', 'message');
		throw Error(message);
	}
	// Each row owns its controls and a reader, including any nested lists.
	function list(parent, name, makeRow, initial = false) {
		const rows = element(parent, 'div');
		const add = element(parent, 'button', 'Add ' + name);
		const readers = new Map();
		function insert() {
			const row = element(rows, name === 'component' ? 'details' : 'div');
			row.className = name + '-row';
			readers.set(row, makeRow(row));
			const remove = element(row, 'button', 'Remove ' + name);
			remove.onclick = () => {
				readers.delete(row);
				row.remove();
				add.focus();
				update();
			};
			return row;
		}
		if (initial) insert();
		add.onclick = () => {
			insert().querySelector('input,select').focus();
			update();
		};
		return () => Array.from(readers.values(), read => read()).filter(Boolean);
	}
	function options(parent, type) {
		element(parent, 'h3', 'Options');
		return list(parent, 'option', row => {
			const key = control(row, 'Key');
			const label = control(row, 'Label');
			const url = type === 'image_select' ? control(row, 'Image URL') : null;
			return () => {
				if (!key.value && !label.value && !url?.value) return null;
				if (!key.value.trim()) invalid(key, 'Enter an option key.');
				if (!label.value.trim()) invalid(label, 'Enter an option label.');
				const choice = {value: key.value, label: label.value};
				if (url?.value) choice.url = url.value;
				return choice;
			};
		}, true);
	}
	function components(parent) {
		return list(parent, 'component', row => {
			row.open = true;
			const summary = element(row, 'summary');
			const type = control(row, 'Registered type', Object.keys(catalog));
			type.value = 'input';
			const id = control(row, 'Component ID');
			id.required = true;
			const label = control(row, 'Component label');
			label.required = true;
			function updateSummary() {
				summary.textContent = `${label.value.trim() || id.value.trim() || 'New component'} (${type.value})`;
			}
			for (const input of [type, id, label]) input.addEventListener('input', updateSummary);
			updateSummary();
			const read = editor(element(row, 'div'), type);
			return () => read(id.value, label.value);
		});
	}
	function tabs(parent) {
		return list(parent, 'tab', row => {
			const key = control(row, 'Tab key');
			const label = control(row, 'Tab label');
			const children = components(row);
			return () => ({kind: 'Tab', id: key.value, label: label.value, children: children()});
		});
	}
	function listAttribute(parent, key) {
		if (key === 'buttons') {
			const buttons = list(parent, 'button', row => {
				const id = control(row, 'Button key');
				const label = control(row, 'Button label');
				const url = control(row, 'Button URL');
				return () => ({kind: 'Button', type: 'button', id: id.value, label: label.value,
					settings: url.value ? {url: url.value} : {}, choices: [], children: []});
			});
			return field => { field.buttons = buttons(); };
		}
		// Multi Text takes input types, and Color takes a list of color strings.
		const read = key === 'items' ? list(parent, 'item', row => {
			const type = control(row, 'Item type', ['text', 'tel', 'email', 'url', 'number', 'password']);
			return () => ({type: type.value});
		}) : list(parent, 'swatch', row => {
			const color = control(row, 'Swatch color');
			return () => color.value.trim();
		});
		return field => {
			const values = read();
			if (values.length) field.settings[key] = values;
		};
	}
	const dialog = node('custom-attrs');
	const attrRows = node('attrs-rows');
	function addAttribute(name = '', value = '') {
		const row = element(attrRows, 'div');
		const key = control(row, 'Attribute name');
		key.value = name;
		key.spellcheck = false;
		key.setAttribute('aria-describedby', 'attrs-help');
		control(row, 'Value (optional)').value = value === true ? '' : value;
		const remove = element(row, 'button', 'Remove');
		remove.type = 'button';
		remove.onclick = () => {
			row.remove();
			node('attrs-add').focus();
		};
		return key;
	}
	node('attrs-add').onclick = () => addAttribute().focus();
	node('attrs-cancel').onclick = () => dialog.close();
	dialog.onclose = () => { if (!dialog.open) dialog.onsubmit = null; };
	function customAttributes(parent) {
		const edit = element(parent, 'button', 'Custom attributes');
		edit.type = 'button';
		edit.setAttribute('aria-haspopup', 'dialog');
		let saved = new Map();
		edit.onclick = () => {
			attrRows.replaceChildren();
			for (const [name, value] of saved) addAttribute(name, value);
			if (!saved.size) addAttribute();
			dialog.onsubmit = event => {
				event.preventDefault();
				const draft = new Map();
				for (const row of attrRows.children) {
					const [key, value] = row.querySelectorAll('input');
					const name = key.value.trim();
					if (!name && !value.value) continue;
					// Match Components/Html.php::custom(). True renders a bare attribute.
					if (!/^(?:aria-[a-z-]+|data-(?!sheyda)[a-z0-9_-]+|title|dir|lang|spellcheck|inputmode)$/.test(name) || draft.has(name)) {
						key.setCustomValidity(draft.has(name) ? 'This attribute is already listed.' : 'Enter a supported attribute name.');
						key.reportValidity();
						key.setCustomValidity('');
						return;
					}
					draft.set(name, value.value || true);
				}
				saved = draft;
				edit.textContent = saved.size ? `Custom attributes (${saved.size})` : 'Custom attributes';
				dialog.close();
				update();
			};
			dialog.showModal();
		};
		return field => {
			if (saved.size) field.settings.custom_attrs = Object.fromEntries(saved);
		};
	}
	function attribute(parent, key, rule, fallback) {
		if (key === 'custom_attrs') return customAttributes(parent);
		if (rule === 'array' && ['items', 'swatches', 'buttons'].includes(key)) return listAttribute(parent, key);
		const choices = rule === 'boolean' ? [true, false] : Array.isArray(rule) ? rule : null;
		const label = key.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase());
		const input = control(parent, label + (rule === 'array' ? ' (JSON)' : ''), choices && ['', ...choices]);
		input.name = key;
		if (choices) input.options[0].text = fallback === undefined ? 'Default' : `Default (${fallback})`;
		else if (rule === 'number' || rule === 'integer') {
			input.type = 'number';
			input.step = rule === 'integer' ? '1' : 'any';
		}
		if (fallback !== undefined) input.placeholder = String(fallback);
		return field => {
			const expected = key === 'default' || key === 'value' ? valueType(field) : rule;
			if (rule === 'any') {
				const hints = {array: 'JSON list or object', object: 'JSON list or object', boolean: 'true or false', none: 'Text or JSON', any: 'Text or JSON'};
				input.placeholder = hints[expected] || expected;
			}
			const raw = input.value;
			if (input.validity.badInput) invalid(input, `Enter a number for ${label}.`);
			if (!raw) return;
			let value = raw;
			if (rule === 'boolean') value = raw === 'true';
			if (expected === 'boolean' && !['true', 'false'].includes(raw)) invalid(input, `Enter true or false for ${label}.`);
			if (rule === 'array' || (rule === 'any' && key !== 'default' && expected !== 'string')) {
				try { value = JSON.parse(raw); } catch {
					if (!['any', 'none'].includes(expected)) invalid(input, `Enter valid JSON for ${label}.`);
				}
				if (expected !== 'none' && !accepts(expected, value)) invalid(input, `Check the ${expected} value for ${label}.`);
			}
			field.settings[key] = value;
		};
	}
	function editor(host, select) {
		const editors = new Map();
		function render() {
			const type = select.value;
			if (editors.has(type)) {
				host.replaceChildren(editors.get(type).form);
				return;
			}
			host.replaceChildren();
			const form = element(host, 'div');
			const {schema, defaults} = catalog[type];
			const choiceKey = schema.options ? 'options' : type === 'image_select' ? 'items' : type === 'icon_picker' ? 'library' : null;
			const choices = choiceKey ? options(form, type) : () => [];
			const children = type === 'repeater' ? components(form) : type === 'tab' ? tabs(form) : () => [];
			const more = document.createElement('details');
			element(more, 'summary', 'Shared attributes');
			const readers = [];
			for (const [key, rule] of Object.entries(schema)) {
				if (['id', 'label', 'fields', 'tabs', choiceKey].includes(key)) continue;
				const target = shared.includes(key) && !['description', 'default'].includes(key) ? more : form;
				readers.push(attribute(target, key, rule, defaults[key]));
			}
			form.append(more);
			editors.set(type, {form, read(id, label) {
				const field = {kind: 'Component', type, id, label, settings: {}, choices: choices(), children: children()};
				for (const read of readers) read(field);
				return field;
			}});
		}
		select.addEventListener('input', render);
		render();
		return (id, label) => editors.get(select.value).read(id, label);
	}
	function registration(entity, id, title) {
		if (!/^[A-Za-z0-9_-]+$/.test(id) || (['Page', 'Component'].includes(entity) && reserved.includes(id))) throw Error('Choose a unique path-safe registration ID.');
		if (!title.trim()) throw Error('Enter a display title.');
		const args = {id, title};
		switch (entity) {
			case 'Panel': {
				const panel = panelArguments(id, title);
				return '$panel = new \\Sheyda\\Panel\\Panel\\Panel( ' + literal(panel) +
					' );\n$owner = \\Sheyda\\Panel\\Core\\Application::instance()->panel_manager()->register( $panel );\nif ( is_wp_error( $owner ) ) {\n    return;\n}';
			}
			case 'Section': return '$section = $panel->add_section( ' + literal({id, label: title}) + ' );';
			case 'Page': {
				args.type = node('mode').value;
				let definition = literal(args);
				if (args.type === 'custom') {
					definition = definition.slice(0, -1) + "    'render_callback' => static function ( $panel, $page, $context ): string {\n        return '<p>' . esc_html( $page->get_title() ) . '</p>';\n    },\n)";
				}
				return '$page = $section->add_page( ' + definition + ' );';
			}
			case 'Page Part':
				if (!node('icon').value.trim()) throw Error('Enter the Page Part icon class.');
				Object.assign(args, {icon: node('icon').value, subtitle: node('subtitle').value, toggle: true, default_enabled: node('enabled').checked});
				return '$part = $page->add_part( ' + literal(args) + ' );';
			case 'Component': {
				const {type, args} = fieldConfig(readComponent(id, title), new Set());
				const extra = JSON.parse(node('attributes').value);
				if (extra === null || Array.isArray(extra) || typeof extra !== 'object') throw Error('Attributes must be a JSON object.');
				for (const [key, value] of Object.entries(extra)) {
					if (key === 'id' || key === 'label') throw Error('Use the ID and label fields above.');
					if (!Object.hasOwn(catalog[type].schema, key)) throw Error('Unknown attribute: ' + key);
					if (Object.hasOwn(args, key) && !(['fields', 'tabs'].includes(key) && !Object.keys(args[key]).length)) throw Error('Set ' + key + ' in the form or JSON only once.');
					const rule = catalog[type].schema[key];
					if (!accepts(rule.type || rule, value)) throw Error('Check the type or choices for ' + key + '.');
				}
				return '$field = $page->add_component( ' + quote(type) + ', ' + literal({...args, ...extra}) + ' );';
			}
		}
	}
	for (const type of Object.keys(catalog)) node('type').add(new Option(type, type));
	node('type').value = 'input';
	const readComponent = editor(node('component-options'), node('type'));
	const advanced = new Map();
	let currentType = node('type').value;
	function showSchema() {
		advanced.set(currentType, node('attributes').value);
		currentType = node('type').value;
		node('attributes').value = advanced.get(currentType) ?? '{}';
		const record = catalog[node('type').value];
		node('catalog-title').textContent = 'Attributes for ' + node('type').value;
		node('value-type').textContent = 'Canonical type: ' + record.canonical + '. Value with default arguments: ' + record.value + '.';
		const rows = document.createDocumentFragment();
		for (const [key, rule] of Object.entries(record.schema)) {
			const row = document.createElement('tr');
			for (const cell of [key, typeof rule === 'string' ? rule : JSON.stringify(rule), Object.hasOwn(record.defaults, key) ? JSON.stringify(record.defaults[key]) : '—']) {
				const td = document.createElement('td');
				td.textContent = cell;
				row.append(td);
			}
			rows.append(row);
		}
		node('properties').replaceChildren(rows);
	}
	function update() {
		for (const field of node('component-options').querySelectorAll('[aria-invalid]')) {
			field.removeAttribute('aria-invalid');
			field.removeAttribute('aria-describedby');
		}
		const entity = node('entity').value;
		for (const [group, kind] of Object.entries({'panel-fields': 'Panel', 'page-fields': 'Page', 'part-fields': 'Page Part', 'component-fields': 'Component', catalog: 'Component'})) {
			node(group).hidden = entity !== kind;
		}
		node('placement').textContent = destinations[entity];
		node('message').textContent = '';
		try {
			node('snippet').textContent = registration(entity, node('identity').value, node('title').value);
		} catch (error) {
			node('snippet').textContent = '';
			node('message').textContent = error instanceof SyntaxError ? 'Enter valid JSON attributes.' : error.message;
		}
	}
	node('builder').addEventListener('input', update);
	node('type').addEventListener('input', showSchema);
	showSchema();
	update();
}());
