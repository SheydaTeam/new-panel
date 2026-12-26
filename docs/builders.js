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
	const primary = ['name', 'value', 'classes', 'wrap_classes', 'conditions', 'disabled_conditions', 'readonly_conditions', 'custom_attrs'];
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
	const componentRows = new WeakMap();
	function components(parent) {
		return list(parent, 'component', row => {
			row.open = true;
			const summary = element(row, 'summary');
			const id = control(row, 'Component ID');
			id.required = true;
			const label = control(row, 'Component label');
			label.required = true;
			const type = control(row, 'Registered type', Object.keys(catalog));
			type.value = 'input';
			function updateSummary() {
				summary.textContent = `${label.value.trim() || id.value.trim() || 'New component'} (${type.value})`;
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
		edit.name = 'custom_attrs';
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
	const conditionHelp = {
		conditions: 'Show this component when the following conditions match.',
		disabled_conditions: 'Disable this component when the following conditions match.',
		readonly_conditions: 'Make this component read-only when the following conditions match.'
	};
	const unary = ['empty', 'not_empty', 'is_null', 'is_set'];
	const numeric = ['>', '>=', '<', '<='];
	function conditionRow(parent, sources, saved = {}) {
		const row = element(parent, 'fieldset');
		const source = control(row, 'Component', []);
		for (const [path, field] of sources) source.add(new Option(field.label, path));
		source.add(new Option('Other component path…', ''));
		if (saved.name) source.value = sources.has(saved.name) ? saved.name : '';
		const path = control(row, 'Component path');
		path.placeholder = 'enabled or @sibling.enabled';
		if (!source.value && saved.name) path.value = saved.name;
		const operator = control(row, 'Operator', ['===', '!==', '==', '!=', ...numeric, 'contains', 'not_contains', 'in', 'not_in', ...unary]);
		const operand = element(row, 'div');
		const remove = element(row, 'button', 'Remove condition');
		remove.type = 'button';
		let readValue;
		function values(previous) {
			operand.replaceChildren();
			const op = operator.value;
			if (unary.includes(op)) return;
			const field = sources.get(source.value);
			const many = ['in', 'not_in'].includes(op) || (field?.type === 'array' && !op.includes('contains') && !numeric.includes(op));
			const number = numeric.includes(op) || ['number', 'integer'].includes(field?.type);
			const bool = field?.type === 'boolean';
			const choices = bool ? [{value: 'true', label: 'True'}, {value: 'false', label: 'False'}] : field?.choices;
			if (choices?.length && !numeric.includes(op)) {
				const select = control(operand, many ? 'Values' : 'Value', []);
				select.multiple = many;
				for (const choice of choices) select.add(new Option(choice.label, choice.value));
				const selected = [previous].flat().map(String);
				if (previous !== undefined) for (const item of select.options) item.selected = selected.includes(item.value);
				readValue = () => {
					const values = Array.from(select.selectedOptions, item => bool ? item.value === 'true' : item.value);
					if (!values.length) throw Error('Select at least one value.');
					return many ? values : values[0];
				};
			} else {
				const input = control(operand, many ? 'Values (comma-separated)' : 'Value');
				input.value = Array.isArray(previous) ? previous.join(', ') : previous ?? '';
				if (number && !many) { input.type = 'number'; input.step = 'any'; }
				const kind = !field && !number ? control(operand, 'Value type', ['text', 'number', 'boolean']) : null;
				if (kind && previous !== undefined) kind.value = ({boolean: 'boolean', number: 'number'})[typeof [previous].flat()[0]] || 'text';
				function parse(value) {
					if (number || kind?.value === 'number') {
						if (!value.trim() || !Number.isFinite(Number(value))) throw Error('Enter a number.');
						return Number(value);
					}
					if (kind?.value === 'boolean') {
						if (!['true', 'false'].includes(value)) throw Error('Enter true or false.');
						return value === 'true';
					}
					return value;
				}
				readValue = () => many ? input.value.split(',').map(item => parse(item.trim())) : parse(input.value);
			}
		}
		function choose(rule = {}) {
			path.parentElement.hidden = !!source.value;
			operator.value = rule.operator || (sources.get(source.value)?.type === 'array' ? 'contains' : '===');
			values(rule.value);
		}
		choose(saved);
		source.oninput = () => choose();
		operator.oninput = () => values();
		return {row, source, remove, read() {
			const name = source.value || path.value.trim();
			if (!/^(?:@(?:current|sibling|parent(?:\.parent)*)\.)?(?:[A-Za-z0-9_-]+|\*)(?:\.(?:[A-Za-z0-9_-]+|\*))*$/.test(name)) throw Error('Choose a component or enter its path.');
			const rule = {name, operator: operator.value};
			if (!unary.includes(rule.operator)) rule.value = readValue();
			return rule;
		}};
	}
	function conditions(parent, key, heading) {
		const label = {
			conditions: 'General conditions',
			disabled_conditions: 'Conditions to disabled',
			readonly_conditions: 'Conditions to readonly'
		}[key];
		const edit = element(parent, 'button', label);
		edit.type = 'button';
		edit.name = key;
		edit.setAttribute('aria-haspopup', 'dialog');
		let saved;
		edit.onclick = () => {
			const popup = node('condition-editor');
			const sources = conditionSources(edit);
			const rows = node('condition-rows');
			const relation = node('condition-relation');
			const add = node('condition-add');
			const rules = new Set();
			node('condition-heading').textContent = heading;
			node('condition-help').textContent = conditionHelp[key] + (sources.size ? '' : ' Enter the path of another field on this page.');
			rows.replaceChildren();
			relation.value = saved?.relation || 'AND';
			function preview() {
				node('condition-match').hidden = rules.size < 2;
				node('condition-error').textContent = '';
				try {
					const items = Array.from(rules, item => item.read());
					const result = items.length > 1 ? {relation: relation.value, conditions: items} : items[0];
					node('condition-json').value = JSON.stringify(result, null, 2) || 'No conditions';
					return result;
				} catch (error) {
					node('condition-error').textContent = error.message;
					node('condition-json').value = '';
					return null;
				}
			}
			function insert(rule) {
				const item = conditionRow(rows, sources, rule);
				rules.add(item);
				item.remove.onclick = () => { rules.delete(item); item.row.remove(); add.focus(); preview(); };
				return item;
			}
			for (const rule of saved?.conditions || [saved]) insert(rule);
			add.onclick = () => { insert().source.focus(); preview(); };
			popup.oninput = preview;
			popup.onsubmit = event => {
				event.preventDefault();
				const result = preview();
				if (result === null) return;
				saved = result;
				edit.textContent = rules.size ? `${label} (${rules.size})` : label;
				popup.close();
				update();
			};
			node('condition-cancel').onclick = () => popup.close();
			preview();
			popup.showModal();
		};
		return field => { if (saved) field.settings[key] = saved; };
	}
	function cssMapping(row, mapping, inheritedSelector, variant = false) {
		const grid = element(row, 'div');
		grid.className = 'mapping';
		const inputs = {};
		function field(host, key, label, placeholder, choices) {
			const input = control(host, label, choices);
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
				edit.textContent = rows.children.length ? `CSS properties (${rows.children.length})` : 'CSS properties';
				popup.close();
				update();
			};
			popup.showModal();
		};
		return field => { if (Object.keys(saved).length) field.settings.css = saved; };
	}
	const autocompleteTokens = [
		'on', 'off', 'username', 'current-password', 'new-password', 'one-time-code',
		'name', 'honorific-prefix', 'given-name', 'additional-name', 'family-name', 'honorific-suffix', 'nickname',
		'email', 'url', 'tel', 'tel-country-code', 'tel-national', 'tel-area-code', 'tel-local',
		'tel-local-prefix', 'tel-local-suffix', 'tel-extension', 'impp', 'organization', 'organization-title',
		'street-address', 'address-line1', 'address-line2', 'address-line3', 'address-level4', 'address-level3',
		'address-level2', 'address-level1', 'country', 'country-name', 'postal-code',
		'cc-name', 'cc-given-name', 'cc-additional-name', 'cc-family-name', 'cc-number', 'cc-exp',
		'cc-exp-month', 'cc-exp-year', 'cc-csc', 'cc-type', 'transaction-currency', 'transaction-amount',
		'language', 'bday', 'bday-day', 'bday-month', 'bday-year', 'sex', 'photo'
	];
	function attribute(parent, key, rule, fallback) {
		if (key === 'autocomplete') rule = autocompleteTokens;
		if (key === 'css') return cssEditor(parent);
		if (key === 'custom_attrs') return customAttributes(parent);
		if (rule === 'array' && ['items', 'swatches', 'buttons'].includes(key)) return listAttribute(parent, key);
		const choices = rule === 'boolean' ? [true, false] : Array.isArray(rule) ? rule : null;
		const label = key.replaceAll('_', ' ').replace(/^./, c => c.toUpperCase());
		if (Object.hasOwn(conditionHelp, key)) return conditions(parent, key, label);
		const input = control(parent, label + (rule === 'array' ? ' (JSON)' : ''), choices && ['', ...choices]);
		input.name = key;
		if (choices) input.options[0].text = fallback === undefined ? 'Default' : `Default (${fallback})`;
		else if (rule === 'number' || rule === 'integer') {
			input.type = 'number';
			input.step = rule === 'integer' ? '1' : 'any';
		}
		if (fallback !== undefined) input.placeholder = String(fallback);
		return field => {
			if (input.disabled) return;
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
	function filterInputOptions(form) {
		const select = form.querySelector('[name=input_type]');
		const text = ['text', 'tel', 'email', 'url', 'search', 'password'];
		const number = ['number', 'numeric', 'price'];
		const temporal = ['date', 'time', 'datetime-local', 'month', 'week'];
		function refresh() {
			const type = select.value || catalog.input.defaults.input_type;
			const numeric = number.includes(type);
			const bounds = numeric || type === 'range';
			const visible = {
				unit_label: type === 'price',
				show_icon: type === 'password',
				hide_icon: type === 'password',
				// The registered min/max schema only accepts numbers, not date strings.
				min: bounds, max: bounds, step: bounds || temporal.includes(type),
				arrows: numeric,
				icon: type !== 'hidden',
				placeholder: text.includes(type) || numeric,
				max_length: text.includes(type),
				autocomplete: !['hidden', 'range', 'color'].includes(type)
			};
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
			if (editors.has(type)) {
				captions.replaceChildren(editors.get(type).heading);
				host.replaceChildren(editors.get(type).form);
				return;
			}
			host.replaceChildren();
			const form = element(host, 'div');
			const {schema, defaults} = catalog[type];
			// Display these first, but read them in schema order for type-dependent values.
			const first = new Map();
			captions.replaceChildren();
			const heading = element(captions, 'div');
			for (const key of ['subtitle', 'description']) {
				first.set(key, attribute(heading, key, schema[key], defaults[key]));
			}
			for (const key of type === 'input' ? ['input_type', 'default', 'placeholder', ...primary] : primary) {
				if (Object.hasOwn(schema, key)) first.set(key, attribute(form, key, schema[key], defaults[key]));
			}
			const choiceKey = schema.options ? 'options' : type === 'image_select' ? 'items' : type === 'icon_picker' ? 'library' : null;
			const choices = choiceKey ? options(form, type) : () => [];
			const children = type === 'repeater' ? components(form) : type === 'tab' ? tabs(form) : () => [];
			const more = document.createElement('details');
			element(more, 'summary', 'Shared attributes');
			const readers = [];
			for (const [key, rule] of Object.entries(schema)) {
				if (['id', 'label', 'fields', 'tabs', choiceKey].includes(key)) continue;
				if (type === 'input' && key === 'state') continue;
				const target = shared.includes(key) && key !== 'default' ? more : form;
				readers.push(first.get(key) ?? attribute(target, key, rule, defaults[key]));
			}
			form.append(more);
			if (type === 'input') filterInputOptions(form);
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
