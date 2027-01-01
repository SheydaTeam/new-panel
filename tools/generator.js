/* Offline editor for Panels, standalone Components and Form-based Meta Boxes. */
(function () {
	'use strict';
	const $ = id => document.getElementById(id);
	const catalog = window.SheydaComponentCatalog;
	const generator = window.SheydaGenerator;
	const picker = window.SheydaIconPicker;
	const nativeTypes = ['input', 'textarea', 'switch', 'select', 'checkbox', 'radio', 'button_set', 'image_select', 'color', 'text_editor', 'image', 'divider', 'notice'];
	const field = (id, label) => ({kind: 'Component', id, label, type: 'input', settings: {}, choices: [], children: []});
	const branch = (kind, id, label, children=[]) => ({kind, id, label, children, settings: {}});
	function pagePart(id, label, children=[]) {
		const part = branch('Page Part', id, label, children);
		part.settings.icon = 'dashicons dashicons-admin-settings';
		return part;
	}
	const roots = {
		panel: branch('Panel', 'site_settings', 'Site settings', [
			branch('Section', 'general', 'General', [branch('Page', 'appearance', 'Appearance', [
				pagePart('identity', 'Site identity', [field('site_title', 'Site title')])
			])])
		]),
		standalone: field('byline', 'Contributor'),
		metabox: {...branch('Meta Box', 'post_details', 'Post details', [field('credit', 'Credit line')]), postType: 'post'}
	};
	const selection = {...roots};
	const collapsed = new WeakSet();
	let mode = 'panel';
	let output;
	const kinds = {Panel: 'Section', Section: 'Page', 'Page Part': 'Component', 'Meta Box': 'Component', Tab: 'Component'};
	const canonical = Object.keys(catalog).filter(type => catalog[type].canonical === type);
	function childKind(node) {
		if (node.kind === 'Page') return node.type === 'custom' ? 'Component' : 'Page Part';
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
	function changePageType(page, type) {
		if ((page.type ?? 'automatic') === type) return;
		if (type === 'custom') {
			page.savedParts = page.children;
			page.children = page.savedParts.flatMap(part => part.children);
		} else {
			const parts = page.savedParts || [];
			if (!parts.length && page.children.length) parts.push(pagePart('page_part_1', 'Page Part 1'));
			// Restore membership by object identity so renamed and deleted fields stay edited.
			const owners = new Map();
			for (const part of parts) {
				for (const field of part.children) owners.set(field, part);
				part.children = [];
			}
			for (const field of page.children) (owners.get(field) || parts.at(-1)).children.push(field);
			page.children = parts;
			delete page.savedParts;
		}
		page.type = type;
		refresh();
		$('page-type').focus();
	}
	function add(owner, after) {
		const kind = childKind(owner);
		let count = 1;
		const ids = new Set(descendants(roots[mode]).map(n => n.id));
		const base = kind === 'Component' ? 'field' : kind.toLowerCase().replaceAll(' ', '_');
		while (ids.has(`${base}_${count}`)) count++;
		const id = `${base}_${count}`, label = `${kind} ${count}`;
		const node = kind === 'Component' ? field(id, label) : kind === 'Page Part' ? pagePart(id, label) : branch(kind, id, label);
		const index = after ? owner.children.indexOf(after) + 1 : owner.children.length;
		owner.children.splice(index, 0, node);
		for (let branch = owner; branch; branch = parent(branch)) collapsed.delete(branch);
		choose(node);
		$('node-label').focus();
		$('node-label').select();
	}
	const sorters = [];
	function reposition(nodes, from, to) {
		const [moved] = nodes.splice(from, 1);
		nodes.splice(to, 0, moved);
		outline();
		if (nodes.includes(selection[mode])) updateMoveButtons(nodes);
		preview();
		$('status').textContent = `${moved.label || moved.kind} moved to position ${to + 1} of ${nodes.length}.`;
	}
	function updateMoveButtons(nodes) {
		const index = nodes.indexOf(selection[mode]);
		$('move-up').disabled = index === 0;
		$('move-down').disabled = index === nodes.length - 1;
	}
	function labelToggle(toggle, node) {
		toggle.title = `${collapsed.has(node) ? 'Expand' : 'Collapse'} ${node.label || node.kind}`;
		toggle.setAttribute('aria-label', toggle.title);
	}
	function branchToggle(node, children) {
		const toggle = button('', () => {
			if (children.hidden) collapsed.delete(node);
			else collapsed.add(node);
			sync();
		}, 'outline-toggle');
		function sync() {
			children.hidden = collapsed.has(node);
			toggle.setAttribute('aria-expanded', String(!children.hidden));
			labelToggle(toggle, node);
		}
		toggle.setAttribute('aria-controls', children.id);
		sync();
		return toggle;
	}
	function outline() {
		for (const sorter of sorters) sorter.destroy();
		sorters.length = 0;
		const groups = new Map();
		let branchIndex = 0;
		const list = nodes => {
			const ul = element('ul');
			const sortable = nodes.length > 1 && window.Swapy?.createSwapy;
			if (sortable) groups.set(ul, nodes);
			for (const [index, node] of nodes.entries()) {
				const li = element('li');
				const item = sortable ? element('div') : li;
				if (sortable) {
					// Slot indices belong to this sibling list, independent of editable registration IDs.
					li.dataset.swapySlot = item.dataset.swapyItem = String(index);
					const handle = element('span');
					handle.dataset.swapyHandle = '';
					handle.title = `Drag to reorder this ${node.kind.toLowerCase()}`;
					handle.setAttribute('aria-hidden', 'true');
					handle.onpointerdown = event => {
						if (event.isPrimary && event.button === 0) handle.setPointerCapture(event.pointerId);
						else event.stopPropagation();
					};
					handle.onpointercancel = outline;
					item.append(handle);
					li.append(item);
				}
				const link = button(node.label || '(Untitled)', () => choose(node));
				link.dataset.kind = node.kind;
				link.dataset.id = node.id;
				link.append(element('small', node.kind === 'Component' ? node.type : node.kind));
				link.setAttribute('aria-current', String(node === selection[mode]));
				item.append(link);
				if (node.children.length) {
					const children = list(node.children);
					if (['Section', 'Page', 'Page Part'].includes(node.kind)) {
						children.id = `outline-children-${++branchIndex}`;
						item.prepend(branchToggle(node, children));
					}
					item.append(children);
				}
				ul.append(li);
			}
			return ul;
		};
		$('outline').replaceChildren(list([roots[mode]]));
		$('order-hint').hidden = !groups.size;
		for (const [ul, nodes] of groups) {
			const sorter = window.Swapy.createSwapy(ul, {
				swapMode: 'drop', dragAxis: 'y', autoScrollOnDrag: true,
				animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'none' : 'dynamic'
			});
			// Insert at the target position without exchanging the two branches. Let Swapy finish
			// the pointer event before rebuilding the outline and its nested instances.
			sorter.onBeforeSwap(({fromSlot, toSlot}) => {
				queueMicrotask(() => {
					if (ul.isConnected) reposition(nodes, Number(fromSlot), Number(toSlot));
				});
				return false;
			});
			sorters.push(sorter);
		}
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
		if (options.icon) picker.attach(el, label);
		return wrap;
	}
	const friendly = key => key.charAt(0).toUpperCase() + key.slice(1).replaceAll('_', ' ');
	function panelUI(node, host) {
		const settings = node.settings;
		host.append(element('h3', 'Panel arguments'));
		const text = (key, label, placeholder = '') => host.append(control(label, 'panel-' + key.replaceAll('_', '-'),
			settings[key] ?? '', v => {settings[key] = v; preview();}, {placeholder, icon: key === 'menu_icon'}));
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
		host.append(control('Sidebar', 'panel-sidebar', String(settings.sidebar ?? true), v => {
			settings.sidebar = v === 'custom' ? v : v === 'true';
			refresh(); $('panel-sidebar').focus();
		}, {items: ['true', 'false', ['custom', 'Custom configuration']]}));
		if (settings.sidebar === 'custom') host.append(control('Sidebar settings (JSON object)', 'panel-sidebar-settings',
			settings.sidebarSettings ?? '{"enabled":true}', v => {settings.sidebarSettings = v; preview();}, {multiline: true}));
		const i18n = typeof settings.i18n === 'string' ? settings.i18n : settings.i18n ? JSON.stringify(settings.i18n) : '';
		host.append(control('Panel i18n overrides (JSON object)', 'panel-i18n', i18n, v => {settings.i18n = v; preview();}, {multiline: true}));
	}
	function phpHint(host, id, template = 'php-hint') {
		const hint = $(template).content.firstElementChild.cloneNode(true);
		hint.id = id + '-hint';
		host.append(hint);
		$(id).setAttribute('aria-describedby', hint.id);
	}
	function branchUI(node, host) {
		const {kind, settings} = node, part = kind === 'Page Part';
		const prefix = part ? 'part' : kind.toLowerCase();
		function option(key, label, options = {}) {
			const id = prefix + '-' + key.replaceAll('_', '-');
			host.append(control(label, id, settings[key] ?? '', v => {settings[key] = v; preview();}, options));
			if (key.endsWith('_callback')) phpHint(host, id, 'callback-hint');
		}
		if (kind === 'Page') option('label', 'Sidebar label', {placeholder: 'Defaults to the page title'});
		option('icon', 'Icon', {icon: true, required: part, placeholder: 'dashicons dashicons-admin-settings'});
		if (kind !== 'Page') option('classes', 'CSS classes');
		if (part) {
			option('subtitle', 'Subtitle');
			option('toggle', 'Toggle settings (JSON object)', {multiline: true, placeholder: 'Leave blank for the default toggle'});
			host.append(control('Enabled by default', 'part-default-enabled', String(settings.default_enabled ?? true), v => {
				settings.default_enabled = v === 'true'; preview();
			}, {items: ['true', 'false']}));
		}
		if (node.type === 'custom') {
			option('render_callback', 'Render callback', {placeholder: 'Leave blank to generate a renderer'});
			option('save_callback', 'Save callback');
		}
		conditions(host, 'condition', kind + ' visibility', settings.condition, saved => {
			settings.condition = saved; preview();
		}, !part);
	}
	function choicesUI(node, host) {
		host.append(element('h3', 'Options'));
		if (node.type === 'icon_picker') {
			host.append(element('p', 'Choose an icon or enter its CSS classes and label. A default or value chosen from the catalog is also included in the library.'));
		}
		node.choices.forEach((choice, index) => {
			const row = element('div', undefined, 'row');
			for (const key of ['value', 'label', ...(node.type === 'image_select' ? ['url'] : [])]) {
				row.append(control(friendly(key), `choice-${index}-${key}`, choice[key] || '', v => {choice[key] = v; preview();}));
			}
			if (node.type === 'icon_picker') {
				const [value, label] = row.querySelectorAll('input');
				picker.attach(value, `Choice ${index + 1}`, label);
			} else {
				const more = element('details');
				more.append(element('summary', 'Choice settings'));
				if (node.type === 'button_set') more.append(control('Icon', `choice-${index}-icon`, choice.icon || '', v => {
					if (v) choice.icon = v;
					else delete choice.icon;
					preview();
				}, {icon: true}));
				more.append(control('Extra options (JSON object)', `choice-${index}-extra`, choice.extra || '',
					v => {choice.extra = v; preview();}, {multiline: true, placeholder: '{"disabled":true,"group":"More"}'}));
				row.append(more);
			}
			row.append(button('Remove choice', () => {node.choices.splice(index, 1); refresh();}, 'quiet'));
			host.append(row);
		});
		host.append(button('Add choice', () => {
			let i = 1;
			while (node.choices.some(c => c.value === 'option_' + i)) i++;
			node.choices.push(node.type === 'icon_picker' ? {value: '', label: ''} : {value: 'option_' + i, label: 'Option ' + i});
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
	function conditionSources() {
		const target = selection[mode], sources = new Map();
		const ancestors = [];
		let root = target;
		while (['Component', 'Tab', 'Page Part'].includes(root.kind)) {
			const owner = parent(root);
			if (!owner) break;
			ancestors.unshift(owner);
			root = owner;
		}
		const scopes = ancestors.filter(item => item.type === 'repeater');
		function visit(item, path) {
			if (item === target) return;
			if (item.kind === 'Component') {
				path = [...path, item.id];
				const name = path.join('.'), type = generator.valueType(item);
				if (!ancestors.includes(item) && item.id && type !== 'none') {
					sources.set(name, {label: `${item.label} (${name})`, type, choices: item.settings.data ? [] : item.choices});
				}
				if (item.type === 'repeater') {
					const depth = scopes.indexOf(item), up = scopes.length - depth - 1;
					if (depth < 0) path.push('*');
					else path = [up ? '@parent' + '.parent'.repeat(up - 1) : '@sibling'];
				}
			}
			for (const child of item.children) visit(child, path);
		}
		if (target.kind === 'Page' || target.kind === 'Section') {
			for (const section of roots.panel.children) for (const page of section.children) {
				for (const child of page.children) visit(child, ['@page', page.id]);
			}
		} else visit(root, []);
		return sources;
	}
	const {conditions, conditionHelp} = window.SheydaConditionEditor({
		conditionSources,
		element(parent, tag, text) {
			const child = element(tag, text);
			if (tag === 'button' && parent.closest('#condition-rows')) window.SheydaFieldHelp.describe(child);
			parent.append(child);
			return child;
		},
		control(parent, label, choices) {
			const wrap = element('label', label);
			const input = element(choices ? 'select' : 'input');
			for (const choice of choices || []) input.add(new Option(choice, choice));
			wrap.append(input);
			parent.append(wrap);
			window.SheydaRegistration.markField(input, false);
			window.SheydaGeneratorHelp.condition(input, label, ['Page', 'Section'].includes(selection[mode].kind));
			return input;
		}
	});
	function settingsUI(node, host) {
		const schema = generator.builderSchema(node.type);
		const {canonical, defaults} = catalog[node.type];
		const dependency = generator.dependentField(node.type);
		const visible = node.type === 'input' ? generator.inputOptions(node.settings.input_type) : {};
		const choiceKey = schema.options ? 'options' : node.type === 'image_select' ? 'items' : node.type === 'icon_picker' ? 'library' : null;
		const specific = Object.keys(schema).filter(key => !Object.hasOwn(catalog.divider.schema, key));
		const order = new Set([...(generator.afterType[canonical] || []), ...specific, 'default', ...generator.primary, ...Object.keys(schema)]);
		const properties = [...order].filter(key => {
			if (!Object.hasOwn(schema, key) || visible[key] === false || (mode !== 'panel' && node.type === 'input' && key === 'state')) return false;
			if (key === dependency?.key && node.settings[dependency.source] !== dependency.value) return false;
			if (mode === 'metabox' && ['select2', 'select2_options', 'ajax', 'lazy', 'enqueue_frontend'].includes(key)) return false;
			if (key === 'default' || key === 'value') return generator.valueType(node) !== 'none';
			if (key === 'name') return mode !== 'metabox';
			return !['id', 'label', 'ajax_action', 'input_id', 'button_id', 'nonce'].includes(key) && !Object.hasOwn(conditionHelp, key);
		});
		const attributeType = key => ['default', 'value'].includes(key) ? generator.valueType(node) : schema[key];
		function label(key) {
			if (key === 'file_url') return 'Stylesheet File url';
			const rule = attributeType(key);
			return friendly(key) + (key !== 'size' && ['array', 'object'].includes(rule) ? ' (JSON)' : '');
		}
		function refreshAttribute(key, previousType) {
			if (generator.valueType(node) !== previousType) {
				delete node.settings.default;
				delete node.settings.value;
			}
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
				const label = key === 'fields' && node !== roots.standalone ? 'Add Repeater field' : 'Add ' + childKind(node);
				host.append(button(label, () => add(node), 'add'));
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
			const type = attributeType(key);
			const bool = type === 'boolean';
			const opts = {
				icon: picker.isField(key, node.type),
				required: ['integer', 'number'].includes(type) || (['default', 'value'].includes(key) && ['array', 'object'].includes(type)),
				items: bool ? ['true', 'false'] : Array.isArray(rule) ? rule : undefined,
				number: ['integer', 'number'].includes(type),
				multiline: ['array', 'object'].includes(type) || key === 'description'
			};
			if (['selectors', 'classes'].includes(rule)) opts.placeholder = 'Text or a JSON list of strings';
			if (key === 'default_tab') opts.placeholder = 'Tab ID or a JSON list of tab IDs';
			if (key === 'title') opts.placeholder = 'Fallback heading; the display label takes precedence';
			if (key === 'autocomplete') opts.items = [['', 'Default'], ...generator.autocompleteTokens];
			if (key === 'data') opts.items = [['', 'Default (static options)'], ...catalog.select.providers, ['custom', 'Custom…']];
			if (key === 'dropzone') opts.items = [['', `Default (${defaults.dropzone ?? false})`], 'true', 'false'];
			const expression = key === 'file_url' && mode === 'panel';
			const display = expression ? value.source ?? value : value;
			host.append(control(label(key), 'attr-' + key, display, v => {
				const previousType = generator.valueType(node);
				node.settings[key] = bool ? v === 'true' : v;
				if (expression && v.trim()) node.settings[key] = new window.SheydaRegistration.PhpExpression(v);
				if (key === 'dropzone' && !v) node.settings[key] = '';
				if (key === 'data') node.customProvider = v === 'custom';
				if (key === dependency?.source || key === 'data' || ['input_type', 'multiple', 'range'].includes(key)) {
					refreshAttribute(key, previousType);
				} else preview();
			}, opts));
			if (expression) phpHint(host, 'attr-file_url');
			if (rule === 'callable') phpHint(host, 'attr-' + key, 'callback-hint');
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
				const type = attributeType(key);
				let initial = catalog[node.type].defaults[key] ?? '';
				if (Array.isArray(rule)) initial = initial || rule[0];
				if (type === 'boolean') initial = Boolean(initial);
				if (['array', 'object'].includes(type)) initial = ['custom_attrs', 'validation', 'css', 'i18n'].includes(key) ? '{}' : '[]';
				if (key === 'size') initial = {};
				if (key === 'library') initial = [];
				if (key === 'dropzone' || key === 'ajax') initial = '';
				const previousType = generator.valueType(node);
				node.settings[key] = initial;
				refreshAttribute(key, previousType);
			}, {items: [['', 'Select an attribute…'], ...remaining.map(k => [k, label(k)])]}));
			$('new-attribute').querySelector('option[value="name"]')?.before(element('hr'));
		}
		const actions = element('div', undefined, 'actions');
		for (const key of Object.keys(conditionHelp)) {
			if (!Object.hasOwn(schema, key)) continue;
			conditions(actions, key, null, node.settings[key], saved => {
				if (saved) node.settings[key] = saved;
				else delete node.settings[key];
				preview();
			});
		}
		if (actions.childElementCount) host.append(element('h3', 'Conditions'), actions);
	}
	function edit() {
		const node = selection[mode], host = $('editor');
		host.replaceChildren();
		$('editor-heading').textContent = node.kind + ' settings';
		const owner = parent(node);
		$('remove').hidden = !owner;
		const row = element('div', undefined, 'row');
		function updateIdentity() {
			const link = $('outline').querySelector('[aria-current=true]');
			link.firstChild.textContent = node.label || '(Untitled)';
			link.dataset.id = node.id;
			const toggle = link.parentElement.querySelector(':scope > .outline-toggle');
			if (toggle) labelToggle(toggle, node);
			preview();
		}
		row.append(control(['Page', 'Page Part'].includes(node.kind) ? 'Title' : 'Display label', 'node-label', node.label, v => {node.label = v; updateIdentity();}),
			control(node.kind === 'Panel' ? 'Panel name' : 'ID', 'node-id', node.id, v => {node.id = v; updateIdentity();}));
		host.append(row);
		if (node.kind === 'Panel') panelUI(node, host);
		if (node.kind === 'Page') {
			const type = control('Page type', 'page-type', node.type ?? 'automatic', v => changePageType(node, v),
				{items: [['automatic', 'Automatic'], ['custom', 'Custom']], required: true});
			const help = element('small', node.type === 'custom'
				? 'Add components directly to this page. Supply values and a save callback in PHP.'
				: 'Add a Page Part, then select it to add components. Automatic pages save settings for you.');
			help.id = 'page-type-help';
			type.querySelector('select').setAttribute('aria-describedby', help.id);
			type.append(help);
			host.append(type);
		}
		if (['Section', 'Page', 'Page Part'].includes(node.kind)) branchUI(node, host);
		if (node.kind === 'Tab') {
			const settings = node.settings;
			host.append(control('Icon', 'tab-icon', settings.icon ?? '', v => {settings.icon = v; preview();}, {icon: true}),
				control('Icon alignment', 'tab-icon-align', settings.icon_align ?? 'start', v => {settings.icon_align = v; preview();}, {items: ['start', 'end']}),
				control('Disabled', 'tab-disabled', String(settings.disabled ?? false), v => {settings.disabled = v === 'true'; preview();}, {items: ['true', 'false']}));
			for (const key of ['condition', 'disabled_condition']) conditions(host, key, null, settings[key], saved => {
				if (saved) settings[key] = saved;
				else delete settings[key];
				preview();
			});
		}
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
		const additions = element('div', undefined, 'actions');
		function addAction(kind, action, classes) {
			// Keep the button and its Docs link together when the actions wrap.
			const group = element('span');
			group.append(button('Add ' + kind, action, classes));
			additions.append(group);
		}
		if (node.kind !== 'Component' && childKind(node)) {
			addAction(childKind(node), () => add(node), 'add');
		}
		if (owner && ['Section', 'Page', 'Page Part', 'Component'].includes(node.kind)) {
			addAction(node.kind, () => add(owner, node), 'add add-sibling');
		}
		if (additions.childElementCount) host.append(additions);
		if (owner && owner.children.length > 1) {
			const order = element('div', undefined, 'actions add');
			for (const [label, step] of [['Move up', -1], ['Move down', 1]]) {
				const move = button(label, () => {
					const index = owner.children.indexOf(node);
					reposition(owner.children, index, index + step);
					if (move.disabled) order.querySelector('button:enabled').focus();
				});
				move.id = step < 0 ? 'move-up' : 'move-down';
				order.append(move);
			}
			host.append(order);
			updateMoveButtons(owner.children);
		}
		window.SheydaGeneratorHelp.editor(host, node, mode, conditionHelp);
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
			'Activate Sheyda Panel, then upload this ZIP under Plugins → Add New → Upload Plugin and activate it. ' + (mode === 'panel' ? 'Open the generated menu to view your pages. Only Automatic pages save settings by default.' : 'Open the chosen post type in the editor. The box uses native Form controls and saves to post metadata.');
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
