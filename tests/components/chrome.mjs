/* Drive the isolated Chrome test tab through its native DevTools protocol. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { setTimeout as delay } from 'node:timers/promises';
const [profile, url] = process.argv.slice(2);
let port;
for (let i = 0; i < 100 && !port; i++) {
	try {
		port = (await readFile(profile + '/DevToolsActivePort', 'utf8')).split('\n')[0];
	} catch {
		await delay(50);
	}
}
assert.ok(port, 'Chrome debugging endpoint');
const pages = await (await fetch('http://127.0.0.1:' + port + '/json/list')).json();
const socket = new WebSocket(pages.find((p) => p.type === 'page').webSocketDebuggerUrl);
await new Promise((resolve, reject) => {
	socket.onopen = resolve;
	socket.onerror = reject;
});
const pending = new Map();
let sequence = 0;
socket.onmessage = ({ data }) => {
	const message = JSON.parse(data);
	if (pending.has(message.id)) {
		pending.get(message.id)(message);
		pending.delete(message.id);
	}
};
async function command(method, params = {}) {
	const id = ++sequence;
	const reply = new Promise((resolve) => pending.set(id, resolve));
	socket.send(JSON.stringify({ id, method, params }));
	const { error, result } = await reply;
	if (error) throw Error(error.message);
	return result;
}
async function read(expression) {
	const { result } = await command('Runtime.evaluate', { expression, returnByValue: true });
	return result.value;
}
try {
	await command('Emulation.setDeviceMetricsOverride', {
		width: 1200,
		height: 3800,
		deviceScaleFactor: 1,
		mobile: false,
	});
	await command('Page.navigate', { url });
	let outcome,
		dragged = 0;
	for (let i = 0; i < 300; i++) {
		outcome = await read("document.querySelector('#out')?.textContent");
		if (outcome?.startsWith('FAIL') || outcome?.startsWith('PASS')) break;
		const drag = await read('window.sheydaTestDrag');
		if (drag && drag.attempt !== dragged) {
			dragged = drag.attempt;
			const [a, b] = drag.points;
			await command('Input.dispatchMouseEvent', { type: 'mouseMoved', ...a });
			await command('Input.dispatchMouseEvent', {
				type: 'mousePressed',
				...a,
				button: 'left',
				buttons: 1,
				clickCount: 1,
			});
			for (let n = 1; n <= 12; n++) {
				await command('Input.dispatchMouseEvent', {
					type: 'mouseMoved',
					x: a.x + ((b.x - a.x) * n) / 12,
					y: a.y + ((b.y - a.y) * n) / 12,
					button: 'left',
					buttons: 1,
				});
				await delay(18);
			}
			await command('Input.dispatchMouseEvent', {
				type: 'mouseReleased',
				...b,
				button: 'left',
				clickCount: 1,
			});
			await read('window.sheydaTestDropped=' + dragged);
		}
		await delay(50);
	}
	assert.match(outcome || 'Test did not finish', /^PASS /);
	console.log(outcome);
} finally {
	socket.close();
}
