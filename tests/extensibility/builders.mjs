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
	const registration = [];
	async function build(entity, id, title) {
		await set('entity', entity);
		await set('identity', id);
		await set('title', title);
	}
	assert.equal(await read("document.querySelectorAll('#topics li a').length"), 17);
	assert.equal(await read("Array.from(document.querySelectorAll('a[href^=\"#\"]')).every(a => document.getElementById(a.hash.slice(1)))"), true);
	await build('Panel', 'docs_client', 'Editor\'s reference');
	registration.push(await snippet());
	await build('Section', 'main', 'Main');
	registration.push(await snippet());
	await build('Page', 'help', '<Help>');
	await set('mode', 'custom');
	registration.push(await snippet());
	await build('Page', 'settings', 'Settings');
	await set('mode', 'automatic');
	registration.push(await snippet());
	await build('Page Part', 'brand', 'Brand');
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
	for (const type of types) {
		await set('type', type);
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
	const click = selector => read(`document.querySelector(${JSON.stringify(selector)}).click()`);
	const form = '#component-options > div';
	for (const type of ['select', 'checkbox', 'radio', 'button_set', 'image_select', 'icon_picker']) {
		await set('type', type);
		await edit('.option-row input', 'first');
		await edit('.option-row label:nth-child(2) input', "Editor's choice");
		assert.ok((await snippet()).includes("Editor\\'s choice"), type);
		await click(form + ' > button');
		await edit('.option-row:last-child input', 'first');
		await edit('.option-row:last-child label:nth-child(2) input', 'Second');
		assert.equal(await snippet(), '');
		await edit('.option-row:last-child input', 'second');
		assert.match(await snippet(), /Second/);
		await click('.option-row:last-child button');
		assert.doesNotMatch(await snippet(), /Second/);
	}
	await set('type', 'repeater');
	await set('identity', 'groups');
	await edit('[name=min]', '0');
	await click(form + ' > button');
	for (const [row, type, id] of [['.component-row', 'repeater', 'items'], ['.component-row .component-row', 'select', 'size']]) {
		await edit(row + ' select', type);
		await edit(row + ' > label:nth-of-type(2) input', id);
		await edit(row + ' > label:nth-of-type(3) input', id);
		if (type === 'repeater') await click(row + ' > div > div > button');
	}
	await edit('.option-row input', 'small');
	await edit('.option-row label:nth-child(2) input', 'Small');
	await edit('[name=multiple]', 'false');
	const shared = '.component-row .component-row > div > div > details';
	const custom = shared + ' > button[aria-haspopup="dialog"]';
	await click(shared + ' > summary');
	await click(custom);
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
	await writeFile(destination, '<?php\n' + registration.join('\n') + '\n');
	console.log('Offline documentation: five builders, both Page types, 27 catalog entries, invalid inputs and 17 reference links passed');
} finally {
	socket.close();
}
