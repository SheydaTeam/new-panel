/* Exercise the packaged offline generator and download its actual artifacts. */
import assert from 'node:assert/strict';
import { access, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { connect } from '../core/chrome-session.mjs';

const [profile, url, directory] = process.argv.slice(2);
const { command, read, socket } = await connect(profile);
const set = (id, value) => read(`(() => {
	const e = document.getElementById(${JSON.stringify(id)});
	e.value = ${JSON.stringify(value)};
	e.dispatchEvent(new Event(e.tagName === 'SELECT' ? 'change' : 'input', {bubbles:true}));
	return true;
})()`);
const click = selector => read(`!!document.querySelector(${JSON.stringify(selector)}) && (document.querySelector(${JSON.stringify(selector)}).click(), true)`);
const add = kind => read(`Array.from(document.querySelectorAll('#editor button')).find(b => b.textContent === ${JSON.stringify('Add '+kind)}).click()`);
const attributes = () => read("Array.from(document.querySelector('#new-attribute').options, o => o.value).slice(1)");
const output = () => read("document.querySelector('#source').textContent");
async function download(filename) {
	assert.equal(await read("document.getElementById('download').disabled"), false);
	await click('#download');
	for (let i = 0; i < 100; i++) {
		try { await access(join(directory, filename)); return; } catch { await delay(50); }
	}
	assert.fail('Missing browser download: ' + filename);
}
try {
	await command('Browser.setDownloadBehavior', {behavior: 'allow', downloadPath: directory});
	await command('Page.navigate', {url});
	for (let i = 0; i < 100 && !(await read("!!document.querySelector('#source')?.textContent")); i++) await delay(50);
	assert.equal(await click('[data-kind="Panel"]'), true);
	assert.deepEqual(await read("Array.from(document.querySelectorAll('#editor :required'), el => el.id)"), ['node-label', 'node-id']);
	assert.equal(await read("document.querySelector('label[for=panel-logo] .field-status').textContent.trim()"), '(optional)');
	await set('node-label', "Editor's options");
	await set('panel-logo', 'THE_PLUGIN_URL . "/assets/logo.jpg"');
	assert.ok((await output()).includes(`'logo' => THE_PLUGIN_URL . "/assets/logo.jpg"`));
	await set('panel-logo', '');
	await add('Section');
	await add('Page');
	await set('node-id', 'appearance');
	assert.match(await read("document.getElementById('error').textContent"), /Duplicate Page/);
	assert.equal(await read("document.getElementById('download').disabled"), true);
	await set('node-id', 'details');
	await add('Component');
	await set('field-type', 'select');
	assert.deepEqual((await attributes()).slice(0, 7), ['multiple', 'select2', 'select2_options', 'data', 'data_args', 'ajax', 'default']);
	assert.equal(await read("document.querySelector('label[for=choice-0-value] .field-status').textContent.trim()"), '*');
	await set('node-id', 'theme');
	await set('choice-0-value', 'light');
	await set('choice-0-label', 'Light');
	await download('sheyda-panel-site_settings.zip');
	await set('new-attribute', 'ajax');
	await set('attr-ajax', '{}');
	assert.equal(await output(), '');
	await set('attr-ajax', '{"action":"search_products","limit":20}');
	assert.match(await output(), /'action' => 'search_products'/);
	await set('new-attribute', 'data_args');
	await set('attr-data_args', '{"hide_empty":false}');
	await set('new-attribute', 'data');
	assert.equal(await read("document.querySelector('#attr-data').options.length"), 19);
	await set('attr-data', 'categories');
	assert.match(await output(), /'data' => 'categories'/);
	assert.match(await output(), /'hide_empty' => false/);
	assert.deepEqual(await read(`Array.from(document.querySelectorAll('#editor [id^=attr-]'), e => e.id)`), ['attr-data', 'attr-data_args', 'attr-ajax']);
	await set('attr-data', 'custom');
	assert.equal(await output(), '');
	await set('custom-provider-id', 'shop_brands');
	assert.match(await output(), /'data' => 'shop_brands'/);
	await set('attr-data', '');
	assert.equal(await read("document.querySelector('#choice-0-value').value"), 'light');

	await click('[data-mode="standalone"]');
	assert.equal(await read("document.getElementById('field-type').options.length"), 24);
	assert.ok(await read("!!document.querySelector('#new-attribute hr + option[value=name]')"));
	await set('new-attribute', 'name');
	await set('attr-name', 'story[byline]');
	assert.equal(await read("document.querySelector('#new-attribute hr')"), null);
	await set('new-attribute', 'default');
	assert.ok(await read("!!document.querySelector('#editor > hr + div > #attr-name')"));
	await set('attr-default', "O'Reilly & Co.");
	await download('byline.json');
	const source = await read("document.getElementById('source').textContent");
	await writeFile(join(directory, 'standalone.php'), '<?php\n' + source);
	await set('format', 'json');
	assert.equal(JSON.parse(await read("document.getElementById('source').textContent")).args.name, 'story[byline]');
	await set('new-attribute', 'input_type');
	await set('attr-input_type', 'search');
	assert.equal(JSON.parse(await output()).args.default, "O'Reilly & Co.");
	await set('attr-input_type', 'price');
	assert.equal(JSON.parse(await output()).args.default, undefined);
	await set('new-attribute', 'unit_label');
	await set('attr-unit_label', 'USD');
	await set('attr-input_type', 'password');
	assert.ok(!(await attributes()).includes('state'));
	assert.ok((await attributes()).includes('show_icon'));
	assert.equal(JSON.parse(await output()).args.unit_label, undefined);
	await set('new-attribute', 'autocomplete');
	assert.ok(await read("!!document.querySelector('select#attr-autocomplete option[value=username]')"));
	await set('attr-input_type', 'price');
	assert.equal(JSON.parse(await output()).args.unit_label, 'USD');

	await click('[data-mode="metabox"]');
	await set('post-type', 'page');
	await add('Component');
	await set('node-id', 'email');
	await set('new-attribute', 'input_type');
	await set('attr-input_type', 'email');
	await download('sheyda-metabox-post_details.zip');
	await click('[data-mode="panel"]');
	assert.equal(await click('[data-id="details"]'), true);
	await add('Component');
	await set('field-type', 'repeater');
	await add('Component');
	await set('field-type', 'tab');
	await add('Tab');
	await add('Component');
	await set('node-id', 'theme');
	assert.match(await read("document.getElementById('error').textContent"), /Duplicate Component/);
	await set('node-id', 'nested');
	assert.equal(await read("document.getElementById('download').disabled"), false);
	assert.match(await read("document.getElementById('source').textContent"), /'tabs' => array/);
	for (const type of ['datetime_picker', 'date_range']) {
		await click('[data-id="details"]');
		await add('Component');
		await set('field-type', type);
		await set('new-attribute', 'time_picker');
		for (const [key, stamp] of [['min_date', '1767225600'], ['max_date', '1798761599000']]) {
			await set('new-attribute', key);
			const timed = key === 'max_date';
			await set('attr-time_picker', String(timed));
			await set('attr-' + key, timed ? '2025-04-25T12:34:56' : '2025-04-25');
			assert.ok(await click(`#attr-${key} + button`));
			assert.equal(await read("document.querySelector('#date-calendar td.selected').dataset.date"), '1404,2,5');
			assert.ok(await click('#date-calendar td[data-date="1404,2,6"] span'));
			if (timed) assert.ok(await click('#date-calendar .minute .up-btn'));
			await command('Runtime.evaluate', {awaitPromise: true, expression: `new Promise(resolve => {
				const dialog = document.querySelector('#date-editor');
				dialog.addEventListener('close', () => resolve(true), {once: true});
				dialog.querySelector('[value=apply]').click();
			})`});
			const expected = timed ? '2025-04-26T12:35:56' : '2025-04-26';
			assert.ok((await read("document.getElementById('source').textContent")).includes(`'${key}' => '${expected}'`));
			await set('attr-' + key, stamp);
			assert.ok((await read("document.getElementById('source').textContent")).includes(`'${key}' => ${stamp}`));
		}
	}
	await click('[data-id="details"]');
	await add('Component');
	await set('field-type', 'notice');
	assert.deepEqual(await attributes(), ['type', 'text', 'icon', 'close', 'buttons', 'wrap_classes', 'subtitle', 'description', 'tooltip', 'tooltip_icon', 'tooltip_position', 'searchable']);
	await set('new-attribute', 'close');
	await set('attr-close', 'true');
	await set('new-attribute', 'close_icon');
	await set('attr-close_icon', 'dismiss');
	assert.match(await read("document.getElementById('source').textContent"), /'close_icon' => 'dismiss'/);
	await set('attr-close', 'false');
	assert.doesNotMatch(await read("document.getElementById('source').textContent"), /'close_icon' =>/);
	for (const type of ['checkbox', 'radio']) {
		await click('[data-id="details"]');
		await add('Component');
		await set('field-type', type);
		assert.equal(await read("!!document.querySelector('#new-attribute option[value=columns]')"), false);
		await set('new-attribute', 'orientation');
		await set('attr-orientation', 'horizontal');
		await set('new-attribute', 'columns');
		await set('attr-columns', '3');
		await set('attr-orientation', 'vertical');
		assert.equal(await read("!!document.querySelector('#attr-columns')"), false);
		assert.doesNotMatch(await read("document.getElementById('source').textContent"), /'columns' =>/);
		await set('attr-orientation', 'horizontal');
		assert.equal(await read("document.querySelector('#attr-columns').value"), '3');
		await set('attr-orientation', 'vertical');
	}
	async function component(type) {
		await click('[data-id="details"]');
		await add('Component');
		await set('field-type', type);
	}
	await component('button');
	assert.deepEqual((await attributes()).slice(0, 7), ['type', 'style', 'icon', 'icon_position', 'url', 'loading', 'state']);
	assert.ok(!(await attributes()).includes('default'));
	await component('image');
	await set('new-attribute', 'size');
	await set('attr-width', '640');
	await set('attr-height', '480');
	assert.match(await output(), /'size' => array\(\s*'width' => 640,\s*'height' => 480,/);
	await component('file_selector');
	await set('new-attribute', 'dropzone');
	assert.equal(await read("document.querySelector('#attr-dropzone').selectedOptions[0].text"), 'Default (false)');
	assert.doesNotMatch(await output(), /'dropzone' =>/);
	await set('new-attribute', 'library');
	await set('attr-library', 'image');
	await set('custom-type', 'image/webp');
	await add('type');
	assert.match(await output(), /'library' => array\(\s*'image',\s*'image\/webp',/);
	await component('icon_picker');
	await set('new-attribute', 'file_url');
	await set('attr-file_url', 'THE_PLUGIN_URL . "/icons.css"');
	assert.ok((await output()).includes(`'file_url' => THE_PLUGIN_URL . "/icons.css"`));
	console.log('Generator UI: attribute ordering, dependencies, hierarchy, nested fields, scoped IDs, independent drafts, standalone PHP/JSON and two ZIP downloads passed');
} finally {
	socket.close();
}
