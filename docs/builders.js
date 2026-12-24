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
				const type = node('type').value;
				const extra = JSON.parse(node('attributes').value);
				if (extra === null || Array.isArray(extra) || typeof extra !== 'object') throw Error('Attributes must be a JSON object.');
				for (const [key, value] of Object.entries(extra)) {
					if (key === 'id' || key === 'label') throw Error('Use the ID and label fields above.');
					if (!Object.hasOwn(catalog[type].schema, key)) throw Error('Unknown attribute: ' + key);
					const rule = catalog[type].schema[key];
					if (!accepts(rule.type || rule, value)) throw Error('Check the type or choices for ' + key + '.');
				}
				return '$field = $page->add_component( ' + quote(type) + ', ' + literal({id, label: title, ...extra}) + ' );';
			}
		}
	}
	for (const type of Object.keys(catalog)) node('type').add(new Option(type, type));
	node('type').value = 'input';
	function showSchema() {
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
