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
	await add('Section');
	await add('Page');
	await set('node-id', 'appearance');
	assert.match(await read("document.getElementById('error').textContent"), /Duplicate Page/);
	assert.equal(await read("document.getElementById('download').disabled"), true);
	await set('node-id', 'details');
	await add('Component');
	await set('field-type', 'select');
	assert.equal(await read("document.querySelector('label[for=choice-0-value] .field-status').textContent.trim()"), '*');
	await set('node-id', 'theme');
	await set('choice-0-value', 'light');
	await set('choice-0-label', 'Light');
	await download('sheyda-panel-site_settings.zip');

	await click('[data-mode="standalone"]');
	assert.equal(await read("document.getElementById('field-type').options.length"), 24);
	await set('new-attribute', 'name');
	await set('attr-name', 'story[byline]');
	await set('new-attribute', 'default');
	await set('attr-default', "O'Reilly & Co.");
	await download('byline.json');
	const source = await read("document.getElementById('source').textContent");
	await writeFile(join(directory, 'standalone.php'), '<?php\n' + source);
	await set('format', 'json');
	assert.equal(JSON.parse(await read("document.getElementById('source').textContent")).args.name, 'story[byline]');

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
	assert.deepEqual(await read("Array.from(document.querySelector('#new-attribute').options, o => o.value)"),
		['', 'close', 'description', 'icon', 'searchable', 'subtitle', 'text', 'tooltip', 'tooltip_icon', 'tooltip_position', 'type']);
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
	console.log('Generator UI: hierarchy, nested fields, scoped IDs, independent drafts, standalone PHP/JSON and two ZIP downloads passed');
} finally {
	socket.close();
}
