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
	await writeFile(destination, '<?php\n' + registration.join('\n') + '\n');
	console.log('Offline documentation: five builders, both Page types, 27 catalog entries, invalid inputs and 17 reference links passed');
} finally {
	socket.close();
}
