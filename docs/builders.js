/* Offline registration builders. User input is always treated as data. */
(function () {
	'use strict';
	const node = (id) => document.getElementById(id);
	const catalog = JSON.parse(node('catalog-data').textContent);
	const reserved = ['__sheyda_panel_meta', '_page_parts', '__page_present', '__sheyda_panel_order'];
	const destinations = {
		Panel: 'Use inside the Client registration hook after the framework has loaded.',
		Section: 'Insert after registering the owning $panel.',
		Page: 'Insert after registering $section. Automatic Pages require options_name on the owning Panel.',
		'Page Part': 'Insert after registering $page. On a Custom Page, place the Part in its render callback.',
		Component: 'Insert after registering $page. For a Page Part, use $part as the receiver.'
	};
	const quote = (value) => "'" + value.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
	function literal(value, indent = '') {
		if (value === null) return 'null';
		if (typeof value === 'string') return quote(value);
		if (typeof value === 'number' && !Number.isFinite(value)) throw Error('Enter a finite number.');
		if (typeof value !== 'object') return String(value);
		const entries = Object.entries(value);
		if (!entries.length) return 'array()';
		const deeper = indent + '    ';
		const items = entries.map(([key, item]) => deeper + (Array.isArray(value) ? '' : quote(key) + ' => ') + literal(item, deeper));
		return 'array(\n' + items.join(',\n') + ',\n' + indent + ')';
	}
	function accepts(rule, value) {
		if (Array.isArray(rule)) return rule.includes(value);
		switch (rule) {
			case 'any': return true;
			case 'number': return Number.isFinite(value);
			case 'integer': return Number.isSafeInteger(value);
			case 'array': return value !== null && typeof value === 'object';
			case 'selectors': case 'classes':
				return typeof value === 'string' || (Array.isArray(value) && value.every((v) => typeof v === 'string'));
			case 'callable': return typeof value === 'string' || (Array.isArray(value) && value.length === 2 && value.every((v) => typeof v === 'string'));
			default: return typeof value === rule;
		}
	}
	function registration(entity, id, title) {
		if (!/^[A-Za-z0-9_-]+$/.test(id) || (['Page', 'Component'].includes(entity) && reserved.includes(id))) throw Error('Choose a unique path-safe registration ID.');
		if (!title.trim()) throw Error('Enter a display title.');
		const args = {id, title};
		switch (entity) {
			case 'Panel': {
				const option = node('option').value;
				if (!option.trim()) throw Error('Enter a WordPress Option name.');
				return '$panel = new \\Sheyda\\Panel\\Panel\\Panel( ' + literal({name: id, page_title: title, options_name: option}) +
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
