/* Drive the real Swapy pointer gesture in the isolated Component fixture. */
import assert from 'node:assert/strict';
import { setTimeout as delay } from 'node:timers/promises';
import { connect } from '../core/chrome-session.mjs';
const [profile, url] = process.argv.slice(2);
const {command, read, socket} = await connect(profile);
try {
	await command('Emulation.setDeviceMetricsOverride', {
		width: 1200,
		height: 3800,
		deviceScaleFactor: 1,
		mobile: false,
	});
	await command('Page.navigate', { url });
	let outcome,
		dragged = 0,
		typed = 0;
	for (let i = 0; i < 300; i++) {
		outcome = await read("document.querySelector('#out')?.textContent");
		if (outcome?.startsWith('FAIL') || outcome?.startsWith('PASS')) break;
		const request = await read('window.sheydaTestKey');
		if (request && request.sequence !== typed) {
			typed = request.sequence;
			const code = request.key === 'Enter' ? 13 : 27;
			for (const type of ['keyDown', 'keyUp'])
				await command('Input.dispatchKeyEvent', { type, key: request.key, code: request.key, windowsVirtualKeyCode: code, text: type === 'keyDown' && code === 13 ? '\r' : '' });
			await read('window.sheydaTestKeyDone=' + typed);
		}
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
