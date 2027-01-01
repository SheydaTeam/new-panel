/* Operate the real admin screen under a native WordPress login. */
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { connect } from '../core/chrome-session.mjs';
const [profile, origin] = process.argv.slice(2);
let input = '';
for await (const chunk of process.stdin) input += chunk;
const cookies = JSON.parse(input);
const { command, read, socket } = await connect(profile);
try {
	await command('Network.setCookies', {
		cookies: Object.entries(cookies).map(([name, value]) => ({
			name,
			value,
			url: origin,
			path: '/',
		})),
	});
	await command('Page.navigate', { url: origin + '/wp-admin/admin.php?page=mixed-test' });
	for (let i = 0; i < 250; i++) {
		if (await read("document.querySelector('[data-destination][aria-current]') !== null")) break;
		await delay(60);
	}
	assert.ok(
		await read("document.querySelector('[data-destination][aria-current]') !== null"),
		await read('document.body.innerText.slice(0,450)'),
	);
	await command('Emulation.setDeviceMetricsOverride', { width: 1200, height: 900, deviceScaleFactor: 1, mobile: false });
	for (const direction of ['ltr', 'rtl']) {
		assert.ok(await read(`(() => {
			const root = document.querySelector('[data-panel]');
			root.dir = '${direction}';
			const sidebar = root.querySelector('.shp_menu').getBoundingClientRect();
			const content = root.querySelector('.shp_content').getBoundingClientRect();
			return sidebar.width > 0 && content.width > 0 &&
				(root.dir === 'rtl' ? content.right <= sidebar.left : sidebar.right <= content.left);
		})()`), direction + ' desktop sidebar at inline start');
	}
	await command('Emulation.setDeviceMetricsOverride', { width: 600, height: 900, deviceScaleFactor: 1, mobile: false });
	assert.ok(await read(`(() => {
		const root = document.querySelector('[data-panel]');
		root.dir = document.documentElement.dir || 'ltr';
		return root.querySelector('.shp_content').getBoundingClientRect().top >= root.querySelector('.shp_menu').getBoundingClientRect().bottom;
	})()`), 'narrow layout stacks content below navigation');
	await command('Emulation.clearDeviceMetricsOverride');
	console.log('Panel layout: 3 browser assertions passed for RTL, LTR and narrow screens');
	const result = await command('Runtime.evaluate', {
		expression: '(' + exercise.toString() + ')()',
		awaitPromise: true,
		returnByValue: true,
	});
	assert.ok(
		!result.exceptionDetails,
		result.exceptionDetails?.exception?.description || 'browser failure',
	);
	console.log(
		'Panel browser: ' + result.result.value + ' assertions passed in the WordPress admin screen',
	);
	const transfer = await command('Runtime.evaluate', {
		expression: '(' + exerciseTransfer.toString() + ')()', awaitPromise: true, returnByValue: true,
	});
	assert.ok(!transfer.exceptionDetails, transfer.exceptionDetails?.exception?.description);
	assert.equal(transfer.result.value, 6);
	await command('Runtime.evaluate', {expression: "document.querySelector('[data-transfer-op=import_apply]').click()"});
	for (let i = 0; i < 120; i++) {
		try {
			if (await read("document.querySelector('[data-transfer-report]')?.textContent.includes('Import complete.')")) break;
		} catch { /* Navigation replaces the old execution context. */ }
		await delay(100);
	}
	assert.ok(await read("document.querySelector('[data-transfer]:not([hidden]) [data-transfer-report]')?.textContent.includes('Import complete.')"));
	assert.ok(await read("Array.from(document.querySelectorAll('[data-sheyda-input]')).some(input => input.value === 'Imported through Chrome')"));
	console.log('Transfer browser: 8 assertions passed for download, preview, confirmation and reload');
} finally {
	socket.close();
}

async function exercise() {
	const root = document.querySelector('[data-panel]'),
		form = root.querySelector('[data-panel-form]');
	const one = (s, n = root) => n.querySelector(s),
		all = (s, n = root) => [...n.querySelectorAll(s)];
	const page = (id) => one('[data-panel-page="' + id + '"]'),
		link = (id) => one('[data-destination="' + id + '"]');
	const field = (pg, id) =>
		all('[data-sheyda-component]', page(pg)).find(
			(e) => JSON.parse(e.dataset.sheydaComponent).path.at(-1) === id,
		);
	const control = (pg, id) => one('[data-sheyda-input]', field(pg, id));
	let n = 0;
	function check(ok, m) {
		if (!ok) throw Error(m);
		n++;
	}
	function checkMenu(openSection) {
		for (const section of all('.shp_menu-item')) {
			const open = section === openSection;
			check(
				section.classList.contains('open') === open &&
					one('[aria-expanded]', section).getAttribute('aria-expanded') === String(open) &&
					one('.shp_menu-item-sub-wrap', section).hidden === !open,
				'menu expansion for ' + section.dataset.section,
			);
		}
	}
	const engine = window.SheydaPanelComponents,
		search = one('[data-panel-search]'),
		results = one('[data-search-results]');
	const find = (query) => {
		search.value = query;
		search.dispatchEvent(new Event('input', { bubbles: true }));
	};
	const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
	const here = location.href;
	check(
		all('form', root).length === 1 &&
			all('[type=submit]', form).length === 1 &&
			all('[name=nonce]', form).length === 1,
		'one Form/Save/nonce',
	);
	for (const selector of ['[type=submit]', '[data-reset]', '[data-find]']) {
		check(one(selector + '.shp_button > .shp_button-text', form), 'toolbox button label: ' + selector);
	}
	const ids = all('[id]').map((el) => el.id);
	check(new Set(ids).size === ids.length, 'document-unique Panel IDs');
	check(
		!page('general').hidden &&
			page('custom').hidden &&
			link('custom').closest('[data-section]').hidden,
		'initial default and hidden Section',
	);
	const main = link('general').closest('[data-section]');
	checkMenu(main);
	const formData = new FormData(form);
	check(
		formData.has(control('custom', 'title').name) && !control('custom', 'title').disabled,
		'navigation-hidden Custom Page submits',
	);
	const transfer = one('[data-transfer]');
	check(transfer.hidden && !one('[name]', transfer) && !one('[data-reset-scope]').textContent.includes('backup'), 'transfer is separate from Save and Reset');
	find('backup');
	one('button[type=button].shp_button > .shp_button-text', results).click();
	check(!transfer.hidden && page('general').hidden, 'search opens the transfer page');
	checkMenu(one('[data-destination][aria-current]').closest('[data-section]'));
	find('');
	check(transfer.hidden && !page('general').hidden, 'clearing search restores settings');
	checkMenu(main);
	find('Provided note label');
	check(one('button', results)?.disabled, 'hidden Client provider result');
	find('never-index-this');
	check(!one('button', results), 'password never searchable');
	find('');
	control('general', 'on').click();
	engine.refresh();
	check(
		!link('custom').closest('[data-section]').hidden && !one('[data-part=group]').hidden,
		'shared conditions reveal Section and Part',
	);
	find('Provided note label');
	search.focus();
	search.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }));
	check(document.activeElement === one('button', results), 'keyboard enters results');
	document.activeElement.dispatchEvent(
		new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
	);
	check(
		results.hidden && search.value === '' && document.activeElement === search,
		'Escape restores search focus',
	);
	one('#client-note').parentElement.hidden = true;
	find('Provided note label');
	check(one('button', results)?.disabled, 'arbitrary hidden Client container stays hidden');
	one('#client-note').parentElement.hidden = false;
	find('');
	find('Provided note label');
	one('button', results).click();
	check(
		!page('custom').hidden && location.href === here && document.activeElement.id === 'client-note',
		'Search reveals and focuses arbitrary Client target without routing',
	);
	find('');
	check(!page('general').hidden, 'clear restores active Page');
	control('general', 'title').value = 'Needle live value';
	control('general', 'title').dispatchEvent(new Event('input', { bubbles: true }));
	find('Needle live value');
	check(one('button', results)?.textContent.includes('Brand label'), 'safe live value indexed');
	find('');
	const other = link('details').closest('[data-section]');
	const toggle = one('[aria-expanded]', other);
	toggle.click();
	checkMenu(other);
	toggle.click();
	checkMenu(null);
	toggle.click();
	link('details').click();
	checkMenu(other);
	check(!page('details').hidden, 'sidebar selects inactive Page');
	control('general', 'on').click();
	engine.refresh();
	check(
		!page('general').hidden && page('details').hidden && !control('details', 'email').disabled,
		'hidden active Page falls back without changing control eligibility',
	);
	checkMenu(main);
	control('details', 'email').value = 'invalid';
	one('#client-note').value = 'from real shared request';
	let calls = 0,
		response;
	const fetchOriginal = window.fetch;
	window.fetch = async (...args) => {
		const reply = await fetchOriginal(...args);
		if (args[1]?.body?.get('action') === 'sheyda_panel_save') {
			calls++;
			response = await reply.clone().json();
		}
		return reply;
	};
	form.requestSubmit();
	for (let i = 0; i < 240 && (!response || form.hasAttribute('aria-busy')); i++) await sleep(50);
	check(
		calls === 1 && response?.data?.partial && !response.data.success,
		'single authenticated request reports partial success',
	);
	check(
		response.data.pages.custom.status === 'saved' &&
			response.data.pages.details.status === 'failed' &&
			response.data.pages.about.status === 'skipped',
		'hidden Custom and Automatic dispatched independently',
	);
	check(
		one('.shp_component-error', field('details', 'email')).textContent &&
			one('[data-panel-status]').textContent.includes('email'),
		'field and overall error presentation',
	);
	const fresh = new DOMParser().parseFromString(
		await (await fetchOriginal(here)).text(),
		'text/html',
	);
	const values = (pg) =>
		[
			...fresh
				.querySelector('[data-panel-page="' + pg + '"]')
				.querySelectorAll('[data-sheyda-input]'),
		].map((el) => el.value);
	check(
		values('general').includes('Needle live value') &&
			values('custom').includes('from real shared request'),
		'reload reflects both owners',
	);
	window.fetch = fetchOriginal;
	return n;
}


async function exerciseTransfer() {
	const tools = document.querySelector('[data-transfer]');
	const link = document.querySelector('[data-destination][aria-controls="' + tools.id + '"]');
	link.closest('[data-section]').querySelector('[aria-expanded="false"]')?.click();
	if (!link.getClientRects().length) throw Error('Transfer link is hidden');
	link.click();
	if (tools.hidden || document.activeElement !== tools.querySelector('h2') || link.getAttribute('aria-current') !== 'page') throw Error('Transfer navigation failed');
	const el = (selector) => tools.querySelector(selector);
	let n = 0;
	function check(ok, label) { if (!ok) throw Error(label); n++; }
	async function operation(op) {
		el('[data-transfer-op=' + op + ']').click();
		for (let i = 0; i < 160 && tools.hasAttribute('aria-busy'); i++)
			await new Promise(resolve => setTimeout(resolve, 40));
	}
	const downloads = [];
	const click = HTMLAnchorElement.prototype.click;
	HTMLAnchorElement.prototype.click = function() { downloads.push({name: this.download, blob: fetch(this.href).then(r => r.json())}); };
	try {
		await operation('export');
		await operation('backup');
	} finally { HTMLAnchorElement.prototype.click = click; }
	check(downloads.length === 2 && downloads[0].name.endsWith('-en_US.json'), 'export locale filename: ' + el('[data-transfer-report]').textContent);
	const doc = await downloads[0].blob, backup = await downloads[1].blob;
	check(backup.metadata.format === doc.metadata.format && backup.metadata.php_version && !backup.settings.custom, 'metadata-bearing Automatic backup');
	check(doc.settings.general.title === 'Needle live value', 'export reflects saved value');
	doc.settings.general.title = 'Imported through Chrome';
	const files = new DataTransfer();
	files.items.add(new File([JSON.stringify(doc)], downloads[0].name, {type: 'application/json'}));
	const input = el('[data-file]');
	input.files = files.files;
	input.dispatchEvent(new Event('change', {bubbles: true}));
	await operation('import_preview');
	const apply = el('[data-transfer-op=import_apply]');
	check(!apply.hidden && el('[data-transfer-report]').textContent.includes('Imported through Chrome'), 'multipart preview');
	el('[data-defaults]').click();
	check(apply.hidden, 'changed options invalidate consent');
	el('[data-defaults]').click();
	await operation('import_preview');
	check(!apply.hidden, 'fresh preview enables explicit apply');
	return n;
}
