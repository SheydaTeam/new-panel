/* Offline registration builders. Panel logo and icon stylesheet accept verbatim PHP. */
(function () {
	'use strict';
	const node = (id) => document.getElementById(id);
	const catalog = window.SheydaComponentCatalog;
	const picker = window.SheydaIconPicker;
	const reserved = ['__sheyda_panel_meta', '_page_parts', '__page_present', '__sheyda_panel_order'];
	const destinations = {
		Panel: 'Place this in a WordPress init callback (default priority 10). Build translated labels inside that callback.',
		Section: 'Insert after registering the owning $panel.',
		Page: 'Insert after registering $section. Automatic Pages require options_name on the owning Panel.',
		'Page Part': 'Insert after registering $page. On a Custom Page, place the Part in its render callback.',
		Component: 'Insert after registering $page. For a Page Part, use $part as the receiver.'
	};
	const { quote, literal, PhpExpression, accepts, validatePanelArgs, markField } = window.SheydaRegistration;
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
		optional(picker.menuValue(node('panel-menu-icon').value), 'menu_icon', args);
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
	function panelLiteral(panel) {
		if (Object.hasOwn(panel, 'logo')) panel.logo = new PhpExpression(panel.logo);
		return literal(panel);
	}
	const {fieldConfig, valueType, builderSchema, afterType, primary, autocompleteTokens, panelIconStyle} = window.SheydaGenerator;
	const shared = Object.keys(catalog.divider.schema);
	const {registrationHelp, attributeHelp, typeHelp, rowHelp, rowGuides, attributeGuides, componentGuide, describe, documentation} = window.SheydaFieldHelp;
	function setupHelp() {
		const required = ['entity', 'option', 'panel-schema-version', 'mode', 'icon', 'type', 'condition-relation'];
		for (const field of document.querySelectorAll('#builder :is(input,select,textarea), #condition-relation')) {
			markField(field, field.required || required.includes(field.id));
		}
		for (const [id, text] of Object.entries(registrationHelp)) describe(node(id), text);
		for (const button of document.querySelectorAll('#builder summary, dialog:not(#field-docs) button')) describe(button);
		documentation(node('entity'), 'guide-hierarchy');
		for (const field of node('panel-fields').querySelectorAll('input,select,textarea')) {
			documentation(field, 'panel-settings', field.id === 'option' ? 'options_name' : field.id.slice(6).replaceAll('-', '_'));
		}
		for (const key of ['icon', 'subtitle', 'enabled']) documentation(node(key), 'guide-part', key === 'enabled' ? 'default_enabled' : key);
		documentation(node('section-icon'), 'guide-section', 'icon');
		documentation(node('page-icon'), 'guide-page', 'icon');
		for (const id of ['panel-menu-icon', 'section-icon', 'page-icon', 'icon']) picker.attach(node(id), node(id).ariaLabel);
		documentation(node('mode'), 'guide-page', 'type');
		documentation(node('condition-relation'), 'condition-groups');
		documentation(node('condition-json'), 'condition-groups');
		documentation(node('css-json'), 'guide-mapping');
		function registrationDocs() {
			const [section, id, title] = {
				Panel: ['panel-settings', 'name', 'page_title'], Section: ['guide-section', 'id', 'label'],
				Page: ['guide-page', 'id', 'title'], 'Page Part': ['guide-part', 'id', 'title'],
				Component: ['guide-common', 'id', 'label']
			}[node('entity').value];
			documentation(node('identity'), section, id);
			documentation(node('title'), section, title);
		}
		node('entity').addEventListener('input', registrationDocs);
		registrationDocs();
	}
	setupHelp();
	function element(parent, tag, text = '') {
		const el = document.createElement(tag);
		el.textContent = text;
		if (tag === 'button' || tag === 'summary') describe(el);
		parent.append(el);
		return el;
	}
	function control(parent, label, choices, help = rowHelp[label]) {
		const wrapper = element(parent, 'label', label.replace(/ \(optional\)$/, ''));
		const input = element(wrapper, choices ? 'select' : 'input');
		markField(input, false);
		describe(input, help, label);
		if (rowGuides[label]) documentation(input, rowGuides[label]);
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
			remove.ariaDescription = `Delete this ${name} and its settings from the list.`;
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
		const icons = type === 'icon_picker';
		const keyHelp = 'Key is the CSS class list saved when the icon is selected, for example dashicons dashicons-admin-home (without dots).';
		const labelHelp = 'Label is the searchable name shown when you hover over the icon, for example Home.';
		if (icons) element(parent, 'p', 'Choose an icon or enter its CSS classes and label. A default or value chosen from the catalog is also included in the library.');
		return list(parent, 'option', row => {
			const key = control(row, 'Key', null, icons ? keyHelp : undefined);
			const label = control(row, 'Label', null, icons ? labelHelp : undefined);
			const icon = type === 'button_set' ? control(row, 'Icon', null, attributeHelp.icon) : null;
			if (icon) {
				documentation(icon, 'guide-button_set', 'icon');
				picker.attach(icon, 'Button Set option');
			}
			if (icons) {
				key.placeholder = 'dashicons dashicons-admin-home';
				label.placeholder = 'Home';
				picker.attach(key, 'Option key', label);
			}
			const url = type === 'image_select' ? control(row, 'Image URL') : null;
			row.addEventListener('input', () => {
				const started = Boolean(key.value || label.value || url?.value || icon?.value);
				markField(key, started);
				markField(label, started);
			});
			for (const field of [key, label, url]) if (field) documentation(field, componentGuide(type), icons ? 'library' : 'options');
			return () => {
				if (!key.value && !label.value && !url?.value && !icon?.value) return null;
				if (!key.value.trim()) invalid(key, 'Enter an option key.');
				if (!label.value.trim()) invalid(label, 'Enter an option label.');
				const choice = {value: key.value, label: label.value};
				if (icon?.value) choice.icon = icon.value;
				if (url?.value) choice.url = url.value;
				return choice;
			};
		}, true);
	}
	function populateTypes(select) {
		const types = Object.keys(catalog);
		for (const type of types) {
			const aliases = types.filter(other => other !== type && catalog[other].canonical === catalog[type].canonical);
			select.add(new Option(aliases.length ? `${type} (Alias: ${aliases.join(', ')})` : type, type));
		}
		select.value = 'input';
	}
	const componentRows = new WeakMap();
	function components(parent) {
		return list(parent, 'component', row => {
			row.open = true;
			const summary = element(row, 'summary', 'New component');
			summary.ariaDescription = 'Expand or collapse the settings for this nested component.';
			const id = control(row, 'Component ID');
			const label = control(row, 'Component label');
			const type = control(row, 'Registered type', []);
			for (const field of [id, label, type]) markField(field, true);
			populateTypes(type);
			function updateSummary() {
				summary.lastChild.data = `${label.value.trim() || id.value.trim() || 'New component'} (${type.value})`;
			}
			for (const input of [type, id, label]) input.addEventListener('input', updateSummary);
			updateSummary();
			const read = editor(element(row, 'div'), type);
			componentRows.set(row, {id, label, type, read});
			return () => read(id.value, label.value);
		});
	}
	function tabs(parent) {
		return list(parent, 'tab', row => {
			const key = control(row, 'Tab key');
			const label = control(row, 'Tab label');
			const icon = control(row, 'Icon', null, attributeHelp.icon);
			documentation(icon, 'guide-tab', 'icon');
			picker.attach(icon, 'Tab');
			markField(key, true);
			markField(label, true);
			const children = components(row);
			return () => ({kind: 'Tab', id: key.value, label: label.value, settings: icon.value ? {icon: icon.value} : {}, children: children()});
		});
	}
	function listAttribute(parent, key) {
		if (key === 'buttons') {
			const buttons = list(parent, 'button', row => {
				const id = control(row, 'Button key');
				const label = control(row, 'Button label');
				markField(id, true);
				markField(label, true);
				const url = control(row, 'Button URL');
				const icon = control(row, 'Icon', null, attributeHelp.icon);
				documentation(icon, 'guide-button', 'icon');
				picker.attach(icon, 'Button');
				return () => ({kind: 'Button', type: 'button', id: id.value, label: label.value,
					settings: {...(url.value && {url: url.value}), ...(icon.value && {icon: icon.value})}, choices: [], children: []});
			});
			return field => { field.buttons = buttons(); };
		}
		// Multi Text takes input types, and Color takes a list of color strings.
		const read = key === 'items' ? list(parent, 'item', row => {
			const type = control(row, 'Item type', ['text', 'tel', 'email', 'url', 'number', 'password']);
			markField(type, true);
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
		const content = control(row, 'Value (optional)');
		content.value = value === true ? '' : value;
		const refresh = () => markField(key, Boolean(key.value.trim() || content.value));
		row.addEventListener('input', refresh);
		refresh();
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
		edit.name = 'custom_attrs';
		documentation(edit, 'guide-common', 'custom_attrs');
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
				edit.lastChild.data = saved.size ? `Custom attributes (${saved.size})` : 'Custom attributes';
				dialog.close();
				update();
			};
			dialog.showModal();
		};
		return field => {
			if (saved.size) field.settings.custom_attrs = Object.fromEntries(saved);
		};
	}
	// A tab contributes its component ID, while a repeater also introduces a row scope.
	function conditionSources(edit) {
		const sources = new Map();
		const target = edit.closest('.component-row');
		if (!target) return sources;
		function ancestors(row) {
			const chain = [];
			for (let parent = row.parentElement.closest('.component-row'); parent; parent = parent.parentElement.closest('.component-row')) {
				chain.unshift(componentRows.get(parent));
			}
			return [{id: node('identity'), type: node('type')}, ...chain];
		}
		const scopes = ancestors(target).filter(field => field.type.value === 'repeater');
		for (const row of node('component-options').querySelectorAll('.component-row')) {
			const {id, label, type, read} = componentRows.get(row);
			if (target.contains(row) || row.contains(target) || !id.value || catalog[type.value].value === 'none') continue;
			const path = [];
			for (const parent of ancestors(row)) {
				path.push(parent.id.value);
				if (parent.type.value !== 'repeater') continue;
				const depth = scopes.findIndex(scope => scope.id === parent.id);
				if (depth < 0) path.push('*');
				else {
					const up = scopes.length - depth - 1;
					path.splice(0, path.length, up ? '@parent' + '.parent'.repeat(up - 1) : '@sibling');
				}
			}
			const name = [...path, id.value].join('.');
			let field;
			try { field = read(id.value, label.value); } catch { continue; } // Incomplete settings.
			sources.set(name, {label: `${label.value || id.value} (${name})`, type: valueType(field), choices: field.choices});
		}
		return sources;
	}
	const {conditions, conditionHelp} = window.SheydaConditionEditor({element, control, documentation, conditionSources, update});
	function cssMapping(row, mapping, inheritedSelector, variant = false) {
		const grid = element(row, 'div');
		grid.className = 'mapping';
		const inputs = {};
		function field(host, key, label, placeholder, choices) {
			const input = control(host, label, choices);
			documentation(input, 'guide-mapping');
			input.name = key;
			input.placeholder = placeholder;
			input.value = mapping[key] ?? (choices ? choices[0] : '');
			inputs[key] = input;
			return input;
		}
		field(grid, 'selector', 'Selector', inheritedSelector || '.example');
		const formats = ['raw', 'number', 'color', 'url'];
		if (variant) formats.unshift('');
		const format = field(grid, 'format', 'Format', '', formats);
		if (variant) format.options[0].text = 'Inherit';
		const unit = field(grid, 'unit', 'Unit', '', ['inherit', '', 'px', '%', 'em', 'rem', 'vh', 'vw']);
		unit.options[0].text = 'Inherit';
		unit.options[1].text = 'No unit';
		format.oninput = () => { unit.disabled = ['url', 'color'].includes(format.value); };
		format.oninput();
		field(grid, 'source', 'Source', variant ? 'Inherit' : 'value');
		const more = element(row, 'details');
		element(more, 'summary', 'More settings');
		const extra = element(more, 'div');
		extra.className = 'mapping';
		field(extra, 'fallback', 'Fallback', 'If the value is empty');
		field(extra, 'prefix', 'Prefix', 'Before the value');
		field(extra, 'suffix', 'Suffix', 'After the unit');
		if (!variant) field(extra, 'media_query', 'Media query', '(max-width: 600px)');
		return () => {
			const result = {};
			for (const [key, input] of Object.entries(inputs)) {
				const value = ['prefix', 'suffix'].includes(key) ? input.value : input.value.trim();
				if (key === 'unit' ? !input.disabled && value !== 'inherit' : value !== '') result[key] = value;
			}
			if (result.selector && !/^[ a-zA-Z0-9_#.,:>+~*()[\]="'|-]+$/.test(result.selector)) throw Error('Check the CSS selector.');
			if (result.media_query) checkMedia(result.media_query);
			return result;
		};
	}
	function checkMedia(query) {
		if (!/^[ a-z0-9():.,%/-]+$/i.test(query)) throw Error('Enter a media query without @media or braces.');
	}
	function cssEditor(parent) {
		const edit = element(parent, 'button', 'CSS properties');
		edit.type = 'button';
		edit.name = 'css';
		documentation(edit, 'guide-mapping');
		edit.setAttribute('aria-haspopup', 'dialog');
		let saved = {};
		edit.onclick = () => {
			const popup = node('css-editor');
			const rows = node('css-rows');
			const selector = parent.querySelector('[name=selector]').value;
			rows.replaceChildren();
			function preview() {
				const draft = new Map();
				node('css-error').textContent = '';
				node('css-warning').textContent = '';
				try {
					for (const row of rows.children) {
						const name = row.querySelector('[name=property]').value.trim();
						if (!/^[a-z][a-z0-9-]*$/.test(name)) throw Error('Enter a lowercase CSS property, such as font-size.');
						if (draft.has(name)) throw Error(`Use a responsive override for another ${name} rule.`);
						draft.set(name, row.readMapping());
					}
					const css = Object.fromEntries(draft);
					if (!selector.trim() && Object.values(css).some(item => !item.selector)) {
						node('css-warning').textContent = 'Properties without a selector need a selector in Shared attributes to produce CSS.';
					}
					node('css-json').value = JSON.stringify(css, null, 2);
					return css;
				} catch (error) {
					node('css-json').value = '';
					node('css-error').textContent = error.message;
				}
			}
			function removeButton(row, name, add) {
				const remove = element(row, 'button', 'Remove ' + name);
				remove.type = 'button';
				remove.onclick = () => { row.remove(); add.focus(); preview(); };
			}
			function insert(name = '', mapping = {}) {
				const row = element(rows, 'fieldset');
				const property = control(row, 'CSS property');
				markField(property, true);
				documentation(property, 'guide-mapping');
				property.name = 'property';
				property.value = name;
				property.placeholder = 'font-size';
				property.setAttribute('list', 'css-properties');
				const read = cssMapping(row, mapping, selector);
				const variants = element(row, 'div');
				const add = element(row, 'button', 'Add responsive override');
				add.type = 'button';
				function override(query = '', settings = {}) {
					const variant = element(variants, 'fieldset');
					const media = control(variant, 'Media query');
					markField(media, true);
					documentation(media, 'guide-mapping');
					media.name = 'query';
					media.placeholder = '(max-width: 600px)';
					media.value = query;
					variant.readMapping = cssMapping(variant, settings, 'Inherit', true);
					removeButton(variant, 'override', add);
					return media;
				}
				for (const [query, settings] of Object.entries(mapping.responsive || {})) override(query, settings);
				add.onclick = () => { override().focus(); preview(); };
				removeButton(row, 'property', node('css-add'));
				row.readMapping = () => {
					const result = read();
					const responsive = new Map();
					for (const variant of variants.children) {
						const query = variant.querySelector('[name=query]').value.trim();
						checkMedia(query);
						if (responsive.has(query)) throw Error('Use a different media query for each override.');
						responsive.set(query, variant.readMapping());
					}
					if (responsive.size) result.responsive = Object.fromEntries(responsive);
					return result;
				};
				return property;
			}
			for (const [name, mapping] of Object.entries(saved)) insert(name, mapping);
			preview();
			if (!rows.children.length) insert();
			node('css-add').onclick = () => { insert().focus(); preview(); };
			node('css-cancel').onclick = () => popup.close();
			popup.oninput = preview;
			popup.onsubmit = event => {
				event.preventDefault();
				const result = preview();
				if (!result) return;
				saved = result;
				edit.lastChild.data = rows.children.length ? `CSS properties (${rows.children.length})` : 'CSS properties';
				popup.close();
				update();
			};
			popup.showModal();
		};
		return field => { if (Object.keys(saved).length) field.settings.css = saved; };
	}
	function imageSize(parent) {
		const group = element(parent, 'fieldset');
		group.className = 'image-size';
		element(group, 'legend', 'Size');
		const dimensions = ['width', 'height'].map(name => {
			const label = name === 'width' ? 'Width' : 'Height';
			const input = control(group, `${label} (px)`, null, `Optional image ${name} in pixels. Leave blank to omit the ${name} attribute.`);
			input.name = name;
			input.type = 'number';
			input.min = '1';
			input.step = '1';
			documentation(input, 'guide-image', 'size');
			return input;
		});
		return field => {
			const size = {};
			for (const input of dimensions) {
				if (!input.value && !input.validity.badInput) continue;
				if (!input.validity.valid || !Number.isSafeInteger(input.valueAsNumber)) invalid(input, `Enter a positive whole number for image ${input.name}.`);
				size[input.name] = input.valueAsNumber;
			}
			if (Object.keys(size).length) field.settings.size = size;
		};
	}
	function fileLibrary(parent) {
		const select = control(parent, 'Library', ['image', 'audio', 'video', 'application/pdf', 'text/plain', 'application/zip'], attributeHelp.library);
		select.name = 'library';
		select.multiple = true;
		select.selectedIndex = -1;
		select.size = 6;
		documentation(select, 'guide-file_selector', 'library');
		element(parent, 'small', 'Hold Ctrl or ⌘ to select multiple types. Leave empty for all allowed types.');
		const row = element(parent, 'div');
		row.className = 'library-actions';
		const custom = control(row, 'Custom type', null, 'Enter a media category or MIME type, then press Enter or Add type.');
		custom.placeholder = 'image/webp';
		custom.spellcheck = false;
		documentation(custom, 'guide-file_selector', 'library');
		const add = element(row, 'button', 'Add type');
		const clear = element(row, 'button', 'Clear selection');
		add.type = clear.type = 'button';
		add.onclick = () => {
			const value = custom.value.trim().toLowerCase();
			if (!/^[a-z0-9][a-z0-9!#$&^_.+-]*(?:\/[a-z0-9][a-z0-9!#$&^_.+-]*)?$/.test(value)) {
				custom.setCustomValidity('Enter a media type such as image or image/webp.');
				custom.reportValidity();
				return;
			}
			let option = Array.from(select.options).find(item => item.value === value);
			if (!option) {
				option = new Option(value, value);
				select.add(option);
			}
			option.selected = true;
			option.scrollIntoView({block: 'nearest'});
			custom.value = '';
			custom.focus();
			update();
		};
		custom.oninput = () => custom.setCustomValidity('');
		custom.onkeydown = event => {
			if (event.key === 'Enter' && !event.isComposing) {
				event.preventDefault();
				add.click();
			}
		};
		clear.onclick = () => {
			select.selectedIndex = -1;
			update();
		};
		return field => {
			const types = Array.from(select.selectedOptions, option => option.value);
			if (types.length) field.settings.library = types;
		};
	}
	function selectProvider(parent) {
		const input = control(parent, 'Data', ['', ...catalog.select.providers], attributeHelp.data);
		input.name = 'data';
		input.options[0].text = 'Default (static options)';
		input.add(new Option('Custom…', 'custom'));
		const custom = control(parent, 'Custom provider ID', null, 'Enter the ID of a registered Select provider.');
		documentation(input, 'guide-select', 'data');
		documentation(custom, 'custom-provider-id');
		function sync() {
			custom.disabled = input.value !== 'custom';
			custom.parentElement.hidden = custom.disabled;
			markField(custom, !custom.disabled);
		}
		input.addEventListener('input', sync);
		sync();
		return field => {
			if (!input.value) return;
			if (!custom.disabled && !custom.value.trim()) invalid(custom, 'Enter a registered provider ID.');
			field.settings.data = custom.disabled ? input.value : custom.value.trim();
		};
	}
	function attribute(parent, key, rule, fallback, type) {
		if (type === 'select' && key === 'data') return selectProvider(parent);
		if (type === 'file_selector' && key === 'library') return fileLibrary(parent);
		if (type === 'file_selector' && key === 'dropzone') fallback ??= false;
		if (type === 'image' && key === 'size') return imageSize(parent);
		if (key === 'autocomplete') rule = autocompleteTokens;
		if (key === 'css') return cssEditor(parent);
		if (key === 'custom_attrs') return customAttributes(parent);
		if (rule === 'array' && ['items', 'swatches', 'buttons'].includes(key)) return listAttribute(parent, key);
		const choices = rule === 'boolean' ? [true, false] : Array.isArray(rule) ? rule : null;
		const stylesheet = type === 'icon_picker' && key === 'file_url';
		const label = stylesheet ? 'Stylesheet File url' : key.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase());
		if (Object.hasOwn(conditionHelp, key)) return conditions(parent, key, label);
		const help = typeHelp[type]?.[key] || attributeHelp[key];
		const input = control(parent, label + (rule === 'array' ? ' (JSON)' : ''), choices && ['', ...choices], help);
		input.name = key;
		const guide = shared.includes(key) ? 'guide-' + (attributeGuides[key] || 'common') : componentGuide(type);
		documentation(input, guide, key === 'title' ? 'label' : key);
		if (picker.isField(key, type)) picker.attach(input, label);
		if (choices) input.options[0].text = fallback === undefined ? 'Default' : `Default (${fallback})`;
		else if (rule === 'number' || rule === 'integer') {
			input.type = 'number';
			input.step = rule === 'integer' ? '1' : 'any';
		}
		if (fallback !== undefined) input.placeholder = String(fallback);
		if (stylesheet) {
			input.placeholder = 'THE_PLUGIN_URL . "/assets/icons.css"';
			input.spellcheck = false;
			element(input.parentElement, 'small', "Inserted as PHP exactly as entered. Quote plain URLs and handles, e.g. 'dashicons'.");
		}
		return field => {
			if (input.disabled) return;
			const expected = key === 'default' || key === 'value' ? valueType(field) : rule;
			if (key === 'min_date' || key === 'max_date') {
				input.placeholder = '2026-01-01 or 1767225600';
				if (input.value) field.settings[key] = input.value;
				return;
			}
			if (rule === 'any') {
				const hints = {array: 'JSON list or object', object: 'JSON list or object', boolean: 'true or false', none: 'Text or JSON', any: 'Text or JSON'};
				input.placeholder = hints[expected] || expected;
			}
			const raw = input.value;
			if (stylesheet) {
				if (raw.trim()) field.settings[key] = new PhpExpression(raw);
				return;
			}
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
	function dateCalendars(form) {
		const time = form.querySelector('[name=time_picker]');
		for (const input of form.querySelectorAll('[name=min_date], [name=max_date]')) {
			const row = document.createElement('div');
			row.className = 'date-bound';
			input.parentElement.before(row);
			row.append(input.parentElement);
			const button = element(row, 'button', 'Calendar');
			button.type = 'button';
			button.ariaLabel = `Persian calendar for ${input.ariaLabel}`;
			button.setAttribute('aria-haspopup', 'dialog');
			button.onclick = () => window.SheydaDateCalendar(input, time.value === 'true', input.ariaLabel);
		}
	}
	function filterInputOptions(form) {
		const select = form.querySelector('[name=input_type]');
		function refresh() {
			const visible = window.SheydaGenerator.inputOptions(select.value);
			for (const [key, show] of Object.entries(visible)) {
				const input = form.querySelector(`[name="${key}"]`);
				input.parentElement.hidden = !show;
				input.disabled = !show;
			}
		}
		select.addEventListener('input', refresh);
		refresh();
	}
	function editor(host, select) {
		const editors = new Map();
		const captions = document.createElement('div');
		select.labels[0].before(captions);
		function render() {
			const type = select.value;
			documentation(select, componentGuide(type));
			if (select.id === 'type') documentation(node('attributes'), componentGuide(type));
			if (editors.has(type)) {
				captions.replaceChildren(editors.get(type).heading);
				host.replaceChildren(editors.get(type).form);
				return;
			}
			host.replaceChildren();
			const form = element(host, 'div');
			const schema = builderSchema(type);
			const {defaults, canonical} = catalog[type];
			// Display these first, but read them in schema order for type-dependent values.
			const first = new Map();
			captions.replaceChildren();
			const heading = element(captions, 'div');
			for (const key of ['subtitle', 'description']) {
				first.set(key, attribute(heading, key, schema[key], defaults[key], type));
			}
			const choiceKey = schema.options ? 'options' : type === 'image_select' ? 'items' : type === 'icon_picker' ? 'library' : null;
			let choices = () => [];
			let children = () => [];
			for (const key of [...(afterType[canonical] || []), 'default', ...primary]) {
				if (!Object.hasOwn(schema, key) || first.has(key) || (type === 'button' && key === 'default')) continue;
				if (key === 'name') element(form, 'hr');
				if (key === choiceKey) choices = options(form, type);
				else if (key === 'fields') children = components(form);
				else if (key === 'tabs') children = tabs(form);
				else first.set(key, attribute(form, key, schema[key], defaults[key], type));
			}
			const more = document.createElement('details');
			element(more, 'summary', 'Shared attributes');
			const readers = [];
			for (const [key, rule] of Object.entries(schema)) {
				if (['id', 'label', 'fields', 'tabs', choiceKey].includes(key)) continue;
				if ((type === 'input' && key === 'state') || (type === 'button' && key === 'default')) continue;
				const target = shared.includes(key) ? more : form;
				readers.push(first.get(key) ?? attribute(target, key, rule, defaults[key], type));
			}
			form.append(more);
			if (type === 'input') filterInputOptions(form);
			const dependency = window.SheydaGenerator.dependentField(type);
			if (dependency) {
				const source = form.querySelector(`[name=${dependency.source}]`);
				const input = form.querySelector(`[name=${dependency.key}]`);
				function syncVisibility() {
					input.disabled = source.value !== String(dependency.value);
					input.parentElement.hidden = input.disabled;
				}
				source.addEventListener('input', syncVisibility);
				syncVisibility();
			}
			if (type === 'date_range' || type === 'datetime_picker') dateCalendars(form);
			editors.set(type, {form, heading, read(id, label) {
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
				return '$panel = new \\Sheyda\\Panel\\Panel\\Panel( ' + panelLiteral(panel) +
					' );\n$owner = \\Sheyda\\Panel\\Core\\Application::instance()->panel_manager()->register( $panel );\nif ( is_wp_error( $owner ) ) {\n    return;\n}';
			}
			case 'Section': {
				const section = {id, label: title};
				optional(node('section-icon').value, 'icon', section);
				return '$section = $panel->add_section( ' + literal(section) + ' );' + panelIconStyle(section);
			}
			case 'Page': {
				args.type = node('mode').value;
				optional(node('page-icon').value, 'icon', args);
				let definition = literal(args);
				if (args.type === 'custom') {
					definition = definition.slice(0, -1) + "    'render_callback' => static function ( $panel, $page, $context ): string {\n        return '<p>' . esc_html( $page->get_title() ) . '</p>';\n    },\n)";
				}
				return '$page = $section->add_page( ' + definition + ' );' + panelIconStyle(args);
			}
			case 'Page Part':
				if (!node('icon').value.trim()) throw Error('Enter the Page Part icon class.');
				Object.assign(args, {icon: node('icon').value, subtitle: node('subtitle').value, toggle: true, default_enabled: node('enabled').checked});
				return '$part = $page->add_part( ' + literal(args) + ' );' + panelIconStyle(args);
			case 'Component': {
				const {type, args} = fieldConfig(readComponent(id, title), new Set());
				const extra = JSON.parse(node('attributes').value.trim() || '{}');
				if (extra === null || Array.isArray(extra) || typeof extra !== 'object') throw Error('Attributes must be a JSON object.');
				for (const [key, value] of Object.entries(extra)) {
					if (key === 'id' || key === 'label') throw Error('Use the ID and label fields above.');
					if (!Object.hasOwn(builderSchema(type), key)) throw Error('Unknown attribute: ' + key);
					if (Object.hasOwn(args, key) && !(['fields', 'tabs'].includes(key) && !Object.keys(args[key]).length)) throw Error('Set ' + key + ' in the form or JSON only once.');
					const rule = catalog[type].schema[key];
					if (!accepts(rule.type || rule, value)) throw Error('Check the type or choices for ' + key + '.');
				}
				return '$field = $page->add_component( ' + quote(type) + ', ' + literal({...args, ...extra}) + ' );' + panelIconStyle({...args, ...extra});
			}
		}
	}
	populateTypes(node('type'));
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
		for (const [key, rule] of Object.entries(builderSchema(currentType))) {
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
		for (const [group, kind] of Object.entries({'panel-fields': 'Panel', 'section-fields': 'Section', 'page-fields': 'Page', 'part-fields': 'Page Part', 'component-fields': 'Component', catalog: 'Component'})) {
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
