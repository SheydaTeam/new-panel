/* Shared Persian date limit picker for the offline editors. */
(function () {
	'use strict';
	const node = id => document.getElementById(id);
	window.SheydaDateCalendar = function (input, timed, label) {
		const dialog = node('date-editor');
		node('date-heading').textContent = `${label} — Persian calendar`;
		dialog.showModal();
		const mount = document.createElement('div');
		node('date-calendar').append(mount);
		const picker = window.jQuery(mount).pDatepicker({
			inline: true, responsive: false, initialValue: false, calendarType: 'persian',
			calendar: {persian: {locale: 'fa', leapYearMode: 'astronomical'}},
			timePicker: {enabled: timed}, toolbox: {calendarSwitch: {enabled: false}}
		});
		let value = input.value.trim().replace(' ', 'T');
		if (/^-?\d+$/.test(value)) {
			const stamp = Number(value);
			const utc = new Date(Math.abs(stamp) >= 1e11 ? stamp : stamp * 1000);
			value = Number.isFinite(utc.getTime()) ? utc.toISOString().slice(0, 19) : '';
		}
		// Keep calendar dates in local wall time, including date-only limits.
		const initial = new Date(value.length === 10 ? value + 'T00:00:00' : value);
		if (Number.isFinite(initial.getTime())) picker.setDate(initial.getTime());
		dialog.onsubmit = event => {
			if (event.submitter.value !== 'apply') return;
			const date = new Date(picker.getState().selected.unixDate);
			const pad = n => String(n).padStart(2, '0');
			input.value = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
			if (timed) input.value += 'T' + [date.getHours(), date.getMinutes(), date.getSeconds()].map(pad).join(':');
			input.dispatchEvent(new Event('input', {bubbles: true}));
		};
		dialog.addEventListener('close', () => {
			picker.destroy();
			window.jQuery(mount).remove();
			dialog.onsubmit = null;
		}, {once: true});
	};
})();
