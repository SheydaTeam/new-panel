/* Connect to the disposable headless browser through the DevTools protocol. */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { setTimeout as delay } from 'node:timers/promises';
export async function connect(profile) {
	let port;
	for (let i = 0; i < 300 && !port; i++) {
		try {
			port = (await readFile(profile + '/DevToolsActivePort', 'utf8')).split('\n')[0];
		} catch {
			await delay(100);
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
	return { command, read, socket };
}
