/* Exercise the offline reference, then run its PHP snippets in the disposable WordPress site. */
import assert from 'node:assert/strict';
import { writeFile } from 'node:fs/promises';
import { setTimeout as delay } from 'node:timers/promises';
import { connect } from '../core/chrome-session.mjs';

const [profile, reference, destination] = process.argv.slice(2);
const { command, read, socket } = await connect(profile);
try {
	await command('Page.navigate', {url: reference});
	let ready;
	for (let i = 0; i < 100 && !ready; i++) {
		ready = await read("!!document.querySelector('#snippet')?.textContent");
		if (!ready) await delay(50);
	}
	assert.ok(ready, 'The offline reference initialized');
	const set = (id, value) => read('(() => {const e = document.getElementById(' + JSON.stringify(id) + '); e.value = ' + JSON.stringify(value) + '; e.dispatchEvent(new Event("input",{bubbles:true}));})()');
	const snippet = () => read("document.getElementById('snippet').textContent");
	const checkHelp = async () => assert.deepEqual(await read(`Array.from(document.querySelectorAll(':is(#builder, dialog:not(#field-docs, #icon-picker)) :is(input, select, textarea, button, summary)'))
		.filter(el => {
			if (el.labels?.length) {
				if (!el.readOnly) {
					const markers = el.labels[0].querySelectorAll('.field-status');
					const required = el.required || el.getAttribute('aria-required') === 'true';
					if (markers.length !== 1 || markers[0].textContent.trim() !== (required ? '*' : '(optional)')) return true;
				}
				const links = el.labels[0].querySelectorAll('.field-link');
				if (links.length !== 1 || !document.getElementById(links[0].hash.slice(1))) return true;
			}
			const excluded = el.matches('.icon-open, .option-row > button, .option-row > label:nth-child(-n+2) > input, .option-row > .icon-field:first-child input, #component-fields > details > summary, [name=autocomplete], [name=placeholder]');
			const icon = (el.labels?.[0] || el).querySelector(':scope > .help-icon');
			return !el.ariaDescription?.trim() || Boolean(icon) === excluded;
		}).map(el => el.name || el.id || el.outerHTML)`), []);
	const hoverHelp = selector => read(`(() => {
		const field = document.querySelector(${JSON.stringify(selector)});
		const icon = (field.labels?.[0] || field).querySelector('.help-icon');
		icon.dispatchEvent(new MouseEvent('mouseover', {bubbles: true}));
		return (field.closest('dialog') || document).querySelector('.builder-help')?.textContent;
	})()`);
	const registration = [];
	async function build(entity, id, title) {
		await set('entity', entity);
		await set('identity', id);
		await set('title', title);
	}
	assert.equal(await read("document.querySelectorAll('#topics li a').length"), 17);
	assert.equal(await read("Array.from(document.querySelectorAll('a[href^=\"#\"]')).every(a => document.getElementById(a.hash.slice(1)))"), true);
	await build('Panel', 'docs_client', 'Editor\'s reference');
	assert.deepEqual(await read("Array.from(document.querySelectorAll('#panel-fields :required'), el => el.id)"), ['option', 'panel-schema-version']);
	await checkHelp();
	assert.match(await hoverHelp('label[for=option]'), /WordPress option/);
	for (const expression of ['THE_PLUGIN_URL . "/assets/logo.jpg"', "$base_url . '/logo.jpg'", "'https://example.com/logo.jpg'"]) {
		await set('panel-logo', expression);
		assert.ok((await snippet()).includes(`'logo' => ${expression},\n`));
		assert.ok((await snippet()).includes("'page_title' => 'Editor\\'s reference'"));
	}
	await set('panel-logo', '');
	assert.doesNotMatch(await snippet(), /'logo' =>/);
	const click = selector => read(`document.querySelector(${JSON.stringify(selector)}).click()`);
	await click('#panel-menu-icon + .icon-open');
	assert.equal(await read('document.activeElement.id'), 'icon-search');
	assert.deepEqual(await read('Array.from(document.querySelectorAll("#icon-categories button"), b => b.textContent)'),
		['Sheyda icons', 'FontAwesome icons', 'Dashicons']);
	await command('Emulation.setDeviceMetricsOverride', {width: 320, height: 580, deviceScaleFactor: 1, mobile: false});
	assert.ok(await read(`['icon-picker', 'icon-categories', 'icon-results'].every(id => {
		const el = document.getElementById(id);
		return el.scrollWidth <= el.clientWidth && el.getBoundingClientRect().right <= innerWidth;
	})`), 'Icon libraries and results fit on a narrow screen');
	for (const [key, code] of [['ArrowDown', 40], ['ArrowRight', 39]]) {
		await command('Input.dispatchKeyEvent', {type: 'keyDown', key, windowsVirtualKeyCode: code});
	}
	assert.ok(await read('document.activeElement.matches("#icon-results button:nth-child(2)")'));
	await command('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Escape', windowsVirtualKeyCode: 27});
	assert.ok(await read('!document.querySelector("#icon-picker").open && !document.querySelector("#panel-menu-icon").value'));
	await command('Emulation.clearDeviceMetricsOverride');
	await set('panel-menu-icon', 'https://example.com/menu.svg');
	await click('#panel-menu-icon + .icon-open');
	await click('#icon-close');
	assert.match(await snippet(), /'menu_icon' => 'https:\/\/example.com\/menu.svg'/);
	await click('#panel-menu-icon + .icon-open');
	await click('#icon-next');
	assert.equal(await read('document.querySelector("#icon-previous").disabled'), false);
	await set('icon-search', 'missing-icon-xyz');
	assert.equal(await read('document.querySelector("#icon-count").textContent'), 'No icons found');
	await set('icon-search', 'add circle');
	await click('#icon-results [value="sheyda-icon-add-circle"]');
	assert.match(await snippet(), /'menu_icon' => 'data:image\/svg\+xml;base64,/);
	assert.ok(await read('document.activeElement.matches("#panel-menu-icon + .icon-open")'));
	await click('#panel-menu-icon + .icon-open');
	assert.equal(await read('document.querySelector("#icon-results [aria-pressed=true]").value'), 'sheyda-icon-add-circle');
	await click('#icon-categories [value=dashicons]');
	await set('icon-search', 'admin-home');
	await click('#icon-results button');
	assert.match(await snippet(), /'menu_icon' => 'dashicons-admin-home'/);
	registration.push(await snippet());
	await build('Section', 'main', 'Main');
	await click('#section-icon + .icon-open');
	await click('#icon-categories [value=fontawesome]');
	await set('icon-search', 'github');
	await click('#icon-results [value="fa-brands fa-github"]');
	assert.match(await snippet(), /'icon' => 'fa-brands fa-github'/);
	assert.match(await snippet(), /assets\/libs\/fontawesome\/css\/all.min.css/);
	registration.push(await snippet());
	await build('Page', 'help', '<Help>');
	await set('mode', 'custom');
	registration.push(await snippet());
	await build('Page', 'settings', 'Settings');
	await set('mode', 'automatic');
	await click('#page-icon + .icon-open');
	await set('icon-search', 'call-chat');
	await click('#icon-results [value="sheyda-icon-call-chat"]');
	assert.match(await snippet(), /'icon' => 'sheyda-icon-call-chat'/);
	assert.doesNotMatch(await snippet(), /fontawesome/);
	registration.push(await snippet());
	await build('Page Part', 'brand', 'Brand');
	await click('#icon + .icon-open');
	await set('icon-search', 'star');
	await click('#icon-close');
	assert.match(await snippet(), /'icon' => 'dashicons dashicons-admin-settings'/);
	registration.push(await snippet());
	await build('Component', 'invalid.path', 'Title');
	assert.equal(await snippet(), '');
	await set('identity', 'example_field');
	await set('attributes', '{"unknown":true}');
	assert.match(await read("document.getElementById('message').textContent"), /Unknown attribute/);
	await set('attributes', '{"arrows":"yes"}');
	assert.equal(await snippet(), '');
	await set('attributes', '[]');
	assert.equal(await snippet(), '');
	const types = await read("Array.from(document.querySelector('#type').options, option => option.value)");
	assert.equal(types.length, 27);
	const aliases = {ace_editor: 'code', code: 'ace_editor', notice: 'info_bar', info_bar: 'notice', switch: 'toggle', toggle: 'switch'};
	const checkTypes = async selector => assert.deepEqual(
		await read(`Array.from(document.querySelector('${selector}').options, option => [option.value, option.text])`),
		types.map(type => [type, aliases[type] ? `${type} (Alias: ${aliases[type]})` : type])
	);
	await checkTypes('#type');
	const leading = {
		ace_editor: 'language theme',
		button: 'type style icon icon_position url loading state',
		button_set: 'option multiple',
		checkbox: 'option orientation columns multiple',
		color: 'alpha theme theme_mode format format_toggle',
		date_range: 'format range_separator time_picker min_date max_date start_placeholder end_placeholder settings',
		datetime_picker: 'format time_picker min_date max_date placeholder settings',
		file_selector: 'library Custom-type multiple max_size max_file_upload preview dropzone dropzone_options',
		icon_picker: 'file_url enqueue_frontend option select_button_text change_button_text remove_button_text popup_title',
		image: 'url alt width height',
		image_select: 'option',
		input: 'input_type default placeholder unit_label show_icon hide_icon min max step arrows icon max_length autocomplete',
		multi_text: 'item min max add_button_text remove_button_text',
		notice: 'type text icon close close_icon',
		radio: 'option orientation columns',
		repeater: 'component init_empty min max title_field add_button_text remove_button_text',
		select: 'option multiple select2 select2_options data Custom-provider-ID data_args ajax',
		slider: 'min max step resolution range show_input',
		spinner: 'min max step buttons unit_type input_options',
		tab: 'tab default_tab orientation',
		text_editor: 'editor_settings',
		textarea: 'placeholder rows'
	};
	for (const type of types) {
		await set('type', type);
		await checkHelp();
		assert.deepEqual(await read("Array.from(document.querySelectorAll('#component-fields input, #component-fields select'), el => el.name || el.id).slice(0, 3)"), ['subtitle', 'description', 'type']);
		const primary = ['name', 'value', 'classes', 'wrap_classes', 'conditions', 'disabled_conditions', 'readonly_conditions', 'custom_attrs'];
		if (['divider', 'notice', 'info_bar'].includes(type)) {
			primary.splice(0, primary.length, 'wrap_classes', 'conditions');
			const notice = type === 'divider' ? [] : leading.notice.split(' ');
			assert.deepEqual(await read("Array.from(document.querySelectorAll('#component-options [name]'), el => el.name)"),
				[...notice, ...primary, 'tooltip', 'tooltip_icon', 'tooltip_position', 'i18n', 'searchable']);
			await set('attributes', '{"default":"unused"}');
			assert.equal(await snippet(), '');
		} else if (!['button', 'input'].includes(type)) primary.unshift('default');
		if (type === 'button') assert.equal(await read("document.querySelector('#component-options [name=default]') === null"), true);
		if (type === 'input') assert.equal(await read("document.querySelectorAll('#component-options [name=state]').length"), 0);
		assert.equal(await read("document.querySelectorAll('#component-options > div > hr + label > [name=name]').length"), primary.includes('name') ? 1 : 0, type);
		if (['button', 'switch', 'toggle'].includes(type)) {
			const states = type === 'button' ? ['enable', 'disable'] : ['on', 'off', 'always_on'];
			assert.deepEqual(await read("Array.from(document.querySelector('#component-options select[name=state]').options, option => option.value)"), ['', ...states]);
		}
		const order = leading[type] || leading[aliases[type]];
		const expected = [...(order ? order.split(' ') : []), ...primary];
		const actual = await read(`Array.from(document.querySelector('#component-options > div').querySelectorAll(
			':scope > label > :is(input,select), :scope > .icon-field input, :scope > button, .date-bound input, .image-size input, .library-actions input'),
			el => el.name || (el.tagName === 'BUTTON' ? el.textContent.slice(4) : el.ariaLabel.replaceAll(' ', '-')))`);
		assert.deepEqual(actual.slice(0, expected.length), expected, type);
		await set('identity', 'example_' + type);
		await set('attributes', type === 'input' ? JSON.stringify({placeholder: "Editor's \\file <input>", default: '0'}) : '{}');
		assert.match(await read("document.getElementById('catalog-title').textContent"), new RegExp(type));
		const code = await snippet();
		assert.ok(code.includes('$page->add_component('), type);
		registration.push(code);
	}
	const edit = (selector, value) => read(`(() => {
		const input = document.querySelector(${JSON.stringify(selector)});
		input.value = ${JSON.stringify(value)};
		input.dispatchEvent(new Event('input', {bubbles: true}));
	})()`);
	async function openDocs(selector, heading) {
		const before = await snippet();
		await read(`document.querySelector('${selector}').focus()`);
		await click(selector);
		assert.equal(await read("document.querySelector('#field-docs').open"), true);
		assert.match(await read("document.querySelector('#docs-heading').textContent"), heading);
		assert.ok(await read("document.querySelector('#docs-description').textContent.length > 0"));
		assert.ok(await read("document.querySelector('#docs-content').textContent.length > 0"));
		assert.equal(await read("document.querySelectorAll('#docs-content [id]').length"), 0);
		await click('#field-docs button');
		assert.equal(await read(`document.activeElement === document.querySelector('${selector}')`), true);
		assert.equal(await snippet(), before);
	}
	const form = '#component-options > div';
	await set('type', 'select');
	const providers = await read("Array.from(document.querySelector('select[name=data]').options, o => o.value)");
	assert.deepEqual(providers, ['', 'categories', 'menus', 'sidebars', 'pages', 'terms', 'taxonomies', 'post_types',
		'posts', 'tags', 'image_sizes', 'menu_locations', 'roles', 'users', 'capabilities', 'callback', 'iran_provinces', 'countries', 'custom']);
	await edit('[name=data]', 'posts');
	assert.match(await snippet(), /'data' => 'posts'/);
	await edit('[name=data]', 'custom');
	assert.equal(await snippet(), '');
	await edit('[aria-label="Custom provider ID"]', 'shop_brands');
	assert.match(await snippet(), /'data' => 'shop_brands'/);
	await openDocs('label:has([aria-label="Custom provider ID"]) .field-link', /Custom provider ID — Select/);
	assert.equal(await read("document.querySelector('#docs-content .doc-match').textContent"), 'Custom provider ID');
	assert.match(await read("document.querySelector('#docs-content pre code').textContent"), /Providers::register\(\s*'shop_brands'/);
	assert.ok(await read(`document.querySelector('#docs-content').textContent.includes('{"include_other":true}')`));
	await edit('[name=data]', '');
	assert.doesNotMatch(await snippet(), /'data' =>/);
	assert.ok(await snippet());
	for (const [key, heading, examples] of [
		['ajax', /Ajax \(JSON\) — Select/, ['{"action":"search_products","limit":20}']],
		['data', /Data — Select/, ['posts', 'categories', 'users', 'pages', 'countries']],
		['data_args', /Data args \(JSON\) — Select/, [
			'{"post_type":"product","post_status":"publish","numberposts":20}',
			'{"hide_empty":false,"orderby":"name","order":"ASC"}',
		]],
	]) {
		await openDocs(`label:has([name=${key}]) .field-link`, heading);
		assert.equal(await read("document.querySelectorAll('#docs-content .doc-match').length"), 1);
		const content = await read("document.querySelector('#docs-content .doc-match').textContent");
		for (const example of examples) assert.ok(content.includes(example), `${key}: ${example}`);
	}
	for (const type of ['notice', 'info_bar']) {
		await set('type', type);
		assert.ok(await read("document.querySelector('[name=close_icon]').disabled"));
		await edit('[name=text]', 'Saved');
		await edit('[name=close]', 'true');
		await edit('[name=close_icon]', 'dismiss');
		assert.match(await snippet(), /'close_icon' => 'dismiss'/);
		await edit('[name=close]', 'false');
		assert.doesNotMatch(await snippet(), /'close_icon' =>/);
		assert.match(await snippet(), /'text' => 'Saved'/);
	}
	await set('type', 'file_selector');
	assert.equal(await read("document.querySelector('[name=dropzone]').options[0].text"), 'Default (false)');
	assert.equal(await read("document.querySelector('[name=library]').multiple"), true);
	assert.doesNotMatch(await snippet(), /'(library|dropzone)' =>/);
	await edit('[name=library]', 'image');
	for (const value of ['application/vnd.ms-excel', ' APPLICATION/VND.MS-EXCEL ']) {
		await edit('.library-actions input', value);
		await click('.library-actions button');
	}
	assert.match(await snippet(), /'library' => array\(\s*'image',\s*'application\/vnd.ms-excel',\s*\)/);
	await click('.library-actions button:last-child');
	assert.doesNotMatch(await snippet(), /'library' =>/);
	await set('type', 'image');
	assert.doesNotMatch(await snippet(), /'size' =>/);
	await edit('.image-size [name=width]', '640');
	assert.match(await snippet(), /'size' => array\(\s*'width' => 640,\s*\)/);
	await edit('.image-size [name=height]', '2.5');
	assert.equal(await snippet(), '');
	await edit('.image-size [name=height]', '480');
	assert.match(await snippet(), /'size' => array\(\s*'width' => 640,\s*'height' => 480,\s*\)/);
	await openDocs('.image-size label .field-link', /Width .*Image/);
	await edit('.image-size [name=width]', '');
	assert.match(await snippet(), /'size' => array\(\s*'height' => 480,\s*\)/);
	await edit('.image-size [name=height]', '');
	assert.doesNotMatch(await snippet(), /'size' =>/);
	const closeCalendar = action => command('Runtime.evaluate', {awaitPromise: true, expression: `new Promise(resolve => {
		const dialog = document.querySelector('#date-editor');
		dialog.addEventListener('close', () => resolve(true), {once: true});
		dialog.querySelector('[value=${action}]').click();
	})`});
	for (const type of ['date_range', 'datetime_picker']) {
		await set('type', type);
		await openDocs('label:has([name=format]) .field-link', /Format — Date/);
		const templates = await read("Array.from(document.querySelectorAll('#docs-content tbody tr'), row => Array.from(row.cells, cell => cell.textContent))");
		assert.equal(templates.length, 9);
		assert.equal(new Map(templates).get('YYYY/MM/DD HH:mm:ss'), '۱۴۰۴/۰۲/۰۵ ۱۶:۰۷:۰۹');
		for (const [key, example, stamp] of [['min_date', '2026-01-01T09:00:00', '1767225600'], ['max_date', '2026-12-31T23:59:59', '1798761599']]) {
			const calendar = `.date-bound:has([name=${key}]) > button`;
			await edit('[name=time_picker]', 'false');
			await edit(`[name=${key}]`, '2025-04-25');
			await click(calendar);
			assert.equal(await read("document.querySelector('#date-calendar td.selected').dataset.date"), '1404,2,5');
			await click('#date-calendar td[data-date="1404,2,6"] span');
			await closeCalendar('apply');
			assert.ok((await snippet()).includes(`'${key}' => '2025-04-26'`));
			await edit('[name=time_picker]', 'true');
			await edit(`[name=${key}]`, '2026-05-01T12:34:56');
			await click(calendar);
			await click('#date-calendar .minute .up-btn');
			await closeCalendar('apply');
			assert.ok((await snippet()).includes(`'${key}' => '2026-05-01T12:35:56'`));
			await edit(`[name=${key}]`, '');
			assert.ok(!(await snippet()).includes(`'${key}' =>`));
			await openDocs(`label:has([name=${key}]) .field-link`, /M(in|ax) date — Date/);
			assert.deepEqual(await read("Array.from(document.querySelectorAll('#docs-content .doc-match code'), el => el.textContent)"), [key, example.slice(0, 10), example, stamp]);
			await edit(`[name=${key}]`, example);
			assert.ok((await snippet()).includes(`'${key}' => '${example}'`));
			await edit(`[name=${key}]`, stamp);
			await click(calendar);
			await closeCalendar('cancel');
			assert.ok((await snippet()).includes(`'${key}' => ${stamp}`));
		}
	}
	await set('type', 'input');
	assert.match(await hoverHelp('[name=name]'), /component ID/);
	assert.match(await hoverHelp('[name=conditions]'), /visible/);
	await read(`document.querySelector('[name=conditions] .help-icon').dispatchEvent(new MouseEvent('mouseout', {bubbles:true}))`);
	assert.equal(await read("document.querySelector('.builder-help') === null"), true);
	await command('Emulation.setFocusEmulationEnabled', {enabled: true});
	await command('Emulation.setDeviceMetricsOverride', {width: 360, height: 640, deviceScaleFactor: 1, mobile: false});
	await read("document.querySelector('[name=default]').focus()");
	await command('Runtime.evaluate', {expression: 'new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve(true))))', awaitPromise: true});
	for (const selector of ['[name=default]', 'label[for=title]', '[name=conditions]']) {
		await read(`document.querySelector('${selector}').dispatchEvent(new MouseEvent('mouseover', {bubbles:true}))`);
		assert.equal(await read("document.querySelector('.builder-help') === null"), true);
	}
	assert.match(await hoverHelp('[name=default]'), /fallback/);
	assert.equal(await read(`(() => {const rect = document.querySelector('.builder-help').getBoundingClientRect();
		return rect.left >= 0 && rect.right <= innerWidth && rect.top >= 0 && rect.bottom <= innerHeight;})()`), true);
	assert.match(await read("document.querySelector('.builder-help').textContent"), /fallback/);
	await command('Input.dispatchKeyEvent', {type: 'keyDown', key: 'Escape'});
	assert.equal(await read("document.querySelector('.builder-help') === null"), true);
	await command('Emulation.clearDeviceMetricsOverride');
	await openDocs('label:has([name=name]) .field-link', /Component IDs and field names/);
	await openDocs('label:has([name=placeholder]) .field-link', /Placeholder — Input/);
	assert.equal(await read("document.querySelector('#docs-content .doc-match code').textContent"), 'placeholder');
	await set('attributes', '{}');
	const visible = key => read(`document.querySelector('[name=${key}]').checkVisibility()`);
	assert.equal(await visible('min'), false);
	assert.equal(await visible('max_length'), true);
	await edit('select[name=autocomplete]', 'off');
	assert.match(await snippet(), /'autocomplete' => 'off'/);
	await edit('select[name=autocomplete]', 'username');
	assert.match(await snippet(), /'autocomplete' => 'username'/);
	await edit('select[name=autocomplete]', '');
	assert.doesNotMatch(await snippet(), /'autocomplete' =>/);
	for (const type of await read("Array.from(document.querySelector('[name=input_type]').options, o => o.value).filter(Boolean)")) {
		await edit('[name=input_type]', type);
		assert.equal(await visible('unit_label'), type === 'price', type);
		assert.equal(await visible('show_icon'), type === 'password', type);
		assert.equal(await visible('arrows'), ['number', 'numeric', 'price'].includes(type), type);
		assert.equal(await visible('min'), ['number', 'numeric', 'price', 'range'].includes(type), type);
		assert.equal(await visible('icon'), type !== 'hidden', type);
	}
	await edit('[name=input_type]', 'price');
	await edit('[name=min]', '0');
	await edit('[name=unit_label]', 'USD');
	await edit('[name=input_type]', 'password');
	await edit('[name=hide_icon]', 'eye');
	assert.match(await snippet(), /'hide_icon' => 'eye'/);
	assert.doesNotMatch(await snippet(), /'min'|'unit_label'/);
	await edit('[name=input_type]', 'price');
	assert.match(await snippet(), /'unit_label' => 'USD'/);
	assert.match(await snippet(), /'min' => 0/);
	assert.doesNotMatch(await snippet(), /'hide_icon'/);
	for (const type of ['checkbox', 'radio']) {
		await set('type', type);
		assert.equal(await visible('columns'), false);
		await edit('[name=orientation]', 'horizontal');
		assert.equal(await visible('columns'), true);
		await edit('[name=columns]', '3');
		for (const orientation of ['vertical', '']) {
			await edit('[name=orientation]', orientation);
			assert.equal(await visible('columns'), false);
			assert.doesNotMatch(await snippet(), /'columns' =>/);
			await edit('[name=orientation]', 'horizontal');
			assert.match(await snippet(), /'columns' => 3/);
		}
	}
	for (const type of ['select', 'checkbox', 'radio', 'button_set', 'image_select', 'icon_picker']) {
		await set('type', type);
		if (type === 'icon_picker') {
			await openDocs('.option-row label .field-link', /Key — Icon Picker/);
			assert.match(await read("document.querySelector('#docs-content').textContent"), /dashicons dashicons-admin-home/);
			await click('.option-row .icon-open');
			await set('icon-search', 'close');
			await click('#icon-results [value="sheyda-icon-cross"]');
			assert.match(await snippet(), /'sheyda-icon-cross' => 'Close'/);
			assert.match(await snippet(), /'file_url' => 'assets\/css\/iconly.min.css'/);
			await click('.icon-field:has([name=default]) .icon-open');
			await click('#icon-categories [value=fontawesome]');
			await set('icon-search', 'regular heart');
			await click('#icon-results [value="fa-regular fa-heart"]');
			assert.match(await snippet(), /'file_url' => 'assets\/libs\/fontawesome\/css\/all.min.css'/);
			assert.match(await snippet(), /'default' => 'fa-regular fa-heart'/);
			assert.match(await snippet(), /'fa-regular fa-heart' => 'Heart'/);
			await edit('[name=default]', '');
			await edit('.option-row input', 'dashicons dashicons-admin-home');
			await edit('.option-row label:nth-child(2) input', 'Home');
			assert.match(await snippet(), /'dashicons dashicons-admin-home' => 'Home'/);
			await openDocs('label:has([name=file_url]) .field-link', /Stylesheet File url — Icon Picker/);
			for (const expression of ['THE_PLUGIN_URL . "/assets/icons.css"', "$base_url . '/icons.css'", "'/assets/icons.css'"]) {
				await edit('[name=file_url]', expression);
				assert.ok((await snippet()).includes(`'file_url' => ${expression},\n`));
			}
			await edit('[name=file_url]', '');
			assert.match(await snippet(), /'file_url' => 'dashicons'/);
		}
		await edit('.option-row input', 'first');
		assert.equal(await read("document.querySelectorAll('.option-row .field-status.required').length"), 2);
		await edit('.option-row label:nth-child(2) input', "Editor's choice");
		assert.ok((await snippet()).includes("Editor\\'s choice"), type);
		if (type === 'button_set') {
			await click('.option-row .icon-open');
			await set('icon-search', 'eye');
			await click('#icon-results [value="sheyda-icon-eye"]');
			assert.match(await snippet(), /'options' => array\([\s\S]*'icon' => 'sheyda-icon-eye'/);
		}
		await click(form + ' > button:not([name])');
		await edit('.option-row:last-child input', 'first');
		await edit('.option-row:last-child label:nth-child(2) input', 'Second');
		assert.equal(await snippet(), '');
		await edit('.option-row:last-child input', 'second');
		assert.match(await snippet(), /Second/);
		await click('.option-row:last-child > button');
		assert.doesNotMatch(await snippet(), /Second/);
	}
	await set('type', 'repeater');
	await set('identity', 'groups');
	await edit('[name=min]', '0');
	await click(form + ' > button:not([name])');
	await checkTypes('.component-row > label > select');
	await edit('.component-row > label > select', 'icon_picker');
	await edit('.component-row > label:first-of-type input', 'badge');
	await edit('.component-row > label:nth-of-type(2) input', 'Badge');
	await edit('.component-row [name=file_url]', '$icons_url');
	assert.ok((await snippet()).includes("'file_url' => $icons_url,"));
	await edit('.component-row > label > select', 'divider');
	assert.equal(await read("document.querySelectorAll('.component-row :is([name=default], [name=value], [name=name], [name=validation])').length"), 0);
	await edit('.component-row > label > select', 'input');
	await edit('.component-row [name=input_type]', 'password');
	assert.equal(await visible('show_icon'), true);
	assert.equal(await visible('unit_label'), false);
	for (const [row, type, id] of [['.component-row', 'repeater', 'items'], ['.component-row .component-row', 'select', 'size']]) {
		await edit(row + ' select', type);
		await edit(row + ' > label:first-of-type input', id);
		await edit(row + ' > label:nth-of-type(2) input', id);
		if (type === 'repeater') await click(row + ' > div > div > button:not([name])');
	}
	await edit('.option-row input', 'small');
	await edit('.option-row label:nth-child(2) input', 'Small');
	await edit('[name=multiple]', 'false');
	const custom = '.component-row .component-row > div > div > button[name=custom_attrs]';
	await click(custom);
	await checkHelp();
	await edit('#attrs-rows input', 'data-active');
	await click('#attrs-add');
	await edit('#attrs-rows > div:last-child input', 'data-active');
	await click('#custom-attrs button[type=submit]');
	assert.equal(await read("document.querySelector('#custom-attrs').open"), true);
	await edit('#attrs-rows > div:last-child input', 'title');
	await edit('#attrs-rows > div:last-child label:nth-child(2) input', '0');
	await click('#custom-attrs button[type=submit]');
	assert.equal(await read("document.querySelector('#custom-attrs').open"), false);
	assert.match(await snippet(), /'custom_attrs' => array\([\s\S]*'data-active' => true,[\s\S]*'title' => '0'/);
	await click(custom);
	await click('#attrs-rows button');
	await click('#attrs-cancel');
	assert.match(await snippet(), /'data-active' => true/);
	await click(custom);
	await click('#attrs-rows > div:last-child button');
	await click('#custom-attrs button[type=submit]');
	assert.doesNotMatch(await snippet(), /'title' => '0'/);
	const nested = await snippet();
	assert.match(nested, /'fields' => array\([\s\S]*'items'[\s\S]*'fields' => array\([\s\S]*'select'[\s\S]*'small'/);
	assert.match(nested, /'multiple' => false/);
	assert.match(nested, /'min' => 0/);
	registration.push(nested);
	const child = '.component-row .component-row > summary';
	assert.equal(await read(`document.querySelector('${child}').textContent`), 'size (select)');
	assert.equal(await read("document.querySelectorAll('.component-row[open]').length"), 2);
	await click(child);
	assert.equal(await read("document.querySelector('.option-row').checkVisibility()"), false);
	await click('.component-row > summary');
	assert.equal(await read("document.querySelectorAll('.component-row[open]').length"), 0);
	await click('.component-row > summary');
	assert.equal(await read("document.querySelectorAll('.component-row[open]').length"), 1);
	await click(child);
	assert.equal(await read("document.querySelector('.option-row').checkVisibility()"), true);
	assert.equal(await read("document.querySelector('.option-row input').value"), 'small');
	assert.equal(await snippet(), nested);
	await set('identity', 'size');
	assert.equal(await snippet(), '');
	await click('.component-row .component-row > button');
	assert.ok((await snippet()).includes("'items'"));
	await set('identity', 'conditional_group');
	await edit('.component-row select', 'switch');
	await edit('.component-row > label:first-of-type input', 'enabled');
	await click(form + ' > button:not([name])');
	const target = '.component-row:last-child';
	await edit(target + ' > label:first-of-type input', 'target');
	await edit(target + ' > label:nth-of-type(2) input', 'Target');
	const preview = () => read("JSON.parse(document.querySelector('#condition-json').value)");
	const save = '#condition-editor button[type=submit]';
	const lastRule = '#condition-rows fieldset:last-child';
	for (const key of ['conditions', 'disabled_conditions', 'readonly_conditions']) {
		await click(`${target} [name=${key}]`);
		assert.deepEqual(await preview(), {name: '@sibling.enabled', operator: '===', value: true});
		await edit(lastRule + ' div select', 'false');
		await click('#condition-add');
		await checkHelp();
		await edit(lastRule + ' > label:nth-child(3) select', 'is_null');
		await edit('#condition-relation', 'OR');
		const expected = {relation: 'OR', conditions: [{name: '@sibling.enabled', operator: '===', value: false}, {name: '@sibling.enabled', operator: 'is_null'}]};
		assert.deepEqual(await preview(), expected);
		await click(save);
		assert.ok((await snippet()).includes(`'${key}' => array(`));
		await click(`${target} [name=${key}]`);
		assert.deepEqual(await preview(), expected);
		await click(lastRule + ' button');
		await click('#condition-cancel');
		assert.ok((await snippet()).includes("'operator' => 'is_null'"));
	}
	registration.push(await snippet());
	await edit('.component-row select', 'select');
	await edit('.option-row input', 'blue');
	await edit('.option-row label:nth-child(2) input', 'Ocean blue');
	await click(form + ' > button:not([name])');
	await edit(target + ' > label:first-of-type input', 'accent');
	await edit(target + ' > label:nth-of-type(2) input', 'Accent');
	await click(`${target} [name=conditions]`);
	assert.deepEqual(await preview(), {name: '@sibling.enabled', operator: '===', value: 'blue'});
	await click('#condition-cancel');
	await set('type', 'radio');
	await click('[name=conditions]');
	await edit(lastRule + ' input', 'external_field');
	await edit(lastRule + ' > label:nth-child(3) select', 'not_empty');
	assert.deepEqual(await preview(), {name: 'external_field', operator: 'not_empty'});
	await click(save);
	assert.match(await snippet(), /'name' => 'external_field'/);
	await click('[name=conditions]');
	await click(lastRule + ' button');
	await click(save);
	assert.doesNotMatch(await snippet(), /'conditions' =>/);
	await set('type', 'spinner');
	await set('identity', 'css_spacing');
	await click(form + ' > details > summary');
	await edit('[name=selector]', '.brand');
	assert.match(await hoverHelp('[name=css]'), /CSS rules/);
	await click('[name=css]');
	const css = '#css-rows ';
	const saveCss = '#css-editor button[type=submit]';
	await edit(css + '[name=property]', 'padding');
	await edit(css + '[name=format]', 'number');
	await edit(css + '[name=unit]', 'px');
	await click(css + 'fieldset > button');
	await checkHelp();
	assert.match(await hoverHelp(css + '[name=query]'), /media/);
	await edit(css + '[name=query]', '(max-width:600px)');
	await openDocs(css + 'label:has([name=query]) .field-link', /CSS property mappings/);
	assert.equal(await read("document.querySelector('#css-editor').open"), true);
	await edit(css + 'fieldset fieldset [name=unit]', 'rem');
	const mapping = {padding: {format: 'number', unit: 'px', responsive: {'(max-width:600px)': {unit: 'rem'}}}};
	const cssPreview = () => read("JSON.parse(document.querySelector('#css-json').value)");
	assert.deepEqual(await cssPreview(), mapping);
	await click('#css-add');
	await edit(css + '> fieldset:last-child [name=property]', 'padding');
	await click(saveCss);
	assert.equal(await read("document.querySelector('#css-editor').open"), true);
	await edit(css + '> fieldset:last-child [name=property]', 'margin');
	await click(saveCss);
	assert.match(await snippet(), /'css' => array\([\s\S]*'padding'[\s\S]*'responsive'[\s\S]*'rem'[\s\S]*'margin'/);
	registration.push(await snippet());
	await click('[name=css]');
	await click(css + '> fieldset:last-child > button:last-child');
	assert.deepEqual(await cssPreview(), mapping);
	await click('#css-cancel');
	assert.match(await snippet(), /'margin'/);
	await click('[name=css]');
	await click(css + '> fieldset > button:last-child');
	await click(css + '> fieldset > button:last-child');
	await click(saveCss);
	assert.doesNotMatch(await snippet(), /'css' =>/);
	await writeFile(destination, '<?php\n' + registration.join('\n') + '\n');
	console.log('Offline documentation: five builders, both Page types, 27 catalog entries, invalid inputs and 17 reference links passed');
} finally {
	socket.close();
}
