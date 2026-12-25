/* Unnamed transfer controls use their own requests, independent of Save. */
(function ($) {
	'use strict';
	$(function () {
		for (const tools of document.querySelectorAll('[data-transfer]')) {
			const root = tools.closest('.sheyda-panel-screen');
			const labels = JSON.parse(root.dataset.labels);
			const form = root.querySelector('[data-panel-form]');
			const el = (name) => tools.querySelector('[data-' + name + ']');
			const apply = tools.querySelector('[data-transfer-op="import_apply"]');
			const report = el('transfer-report');
			const resultKey = 'sheyda-panel-import/' + location.pathname + '/' + root.dataset.panel + '/' + tools.dataset.locale;
			let receipt = '', generation = 0, busy = false;
			function invalidate() {
				generation++;
				receipt = '';
				apply.hidden = true;
				report.replaceChildren();
				el('from').disabled = el('to').disabled = !el('convert').checked;
			}
			tools.addEventListener('input', invalidate);
			tools.addEventListener('change', invalidate);
			tools.addEventListener('keydown', (event) => {
				if (event.key === 'Enter' && event.target.matches('[data-from],[data-to]')) event.preventDefault();
			});
			function line(text) {
				const p = document.createElement('p');
				p.textContent = text;
				report.append(p);
			}
			function show(data) {
				for (const label of ['source', 'target']) {
					const m = data[label];
					if (m) {
						const versions = ['panel_version', 'schema_version', 'framework_version'].map(key => labels[key] + ' ' + m[key]);
						line([labels[label], m.panel_name, m.source_site, m.language, ...versions].filter(Boolean).join(' · '));
					}
				}
				for (const key of ['applied', 'skipped', 'conversions', 'warnings']) {
					for (const entry of data[key] || []) {
						if (typeof entry === 'string') line(entry);
						else {
							const detail = entry.reason ?? (key === 'conversions' ? JSON.stringify(entry.from) + ' → ' + JSON.stringify(entry.to) :
								(entry.changed === false ? '= ' : '→ ') + (entry.value === undefined ? '•••' : JSON.stringify(entry.value)));
							line(entry.path.join(' › ') + ' ' + detail);
						}
					}
				}
			}
			try {
				const saved = sessionStorage.getItem(resultKey);
				if (saved) {
					sessionStorage.removeItem(resultKey);
					root.querySelector('[data-destination][aria-controls="' + tools.id + '"]').click();
					line(tools.dataset.finished);
					show(JSON.parse(saved));
				}
			} catch { /* A restricted browser can still use the transfer tools. */ }
			for (const button of tools.querySelectorAll('[data-transfer-op]')) button.addEventListener('click', async () => {
				if (busy) return;
				const op = button.dataset.transferOp, exporting = ['export', 'backup'].includes(op);
				const file = el('file').files[0], revision = generation;
				if (!exporting && !file) { el('file').focus(); el('file').required = true; el('file').reportValidity(); return; }
				const scope = el('transfer-scope');
				if (op !== 'backup' && !scope.reportValidity()) return;
				busy = true;
				tools.setAttribute('aria-busy', 'true');
				const options = { selection: Array.from(scope.selectedOptions, option => JSON.parse(option.value)), defaults: el('defaults').checked };
				if (op === 'backup') options.backup = true;
				if (el('language').checked) options.target_language = tools.dataset.locale;
				if (el('convert').checked) Object.assign(options, { convert: true, from: el('from').value, to: el('to').value });
				const body = new FormData();
				body.set('action', 'sheyda_panel_' + (exporting ? 'export' : op));
				body.set('nonce', form.elements.nonce.value);
				body.set('sheyda_panel_submission[panel]', root.dataset.panel);
				body.set('options', JSON.stringify(options));
				if (!exporting) body.set('file', file);
				if (op === 'import_apply') body.set('receipt', receipt);
				if (!exporting) { apply.hidden = true; receipt = ''; }
				try {
					const response = await fetch(form.getAttribute('action'), { method: 'POST', body, credentials: 'same-origin' });
					const reply = await response.json();
					if (generation !== revision && op !== 'import_apply') return;
					if (!reply.success) throw new Error(reply.data?.message || response.statusText);
					if (exporting) {
						const a = document.createElement('a'), data = reply.data;
						a.download = data.filename;
						a.href = URL.createObjectURL(new Blob([data.json], {type: 'application/json'}));
						a.click();
						setTimeout(() => URL.revokeObjectURL(a.href), 1000);
						if (!receipt) { report.replaceChildren(); show(data); }
					} else {
						report.replaceChildren();
						show(reply.data);
						if (op === 'import_apply') {
							// Carry only paths and outcomes across reload. Values stay in the request.
							try {
								sessionStorage.setItem(resultKey, JSON.stringify({
									applied: reply.data.applied.map(({path, changed}) => ({path, changed})),
									skipped: reply.data.skipped, warnings: reply.data.warnings
								}));
							} catch { /* Storage is optional. */ }
							window.location.reload();
						}
						else { receipt = reply.data.receipt; apply.hidden = !receipt; }
					}
				} catch (error) { line(error.message); }
				finally { busy = false; tools.removeAttribute('aria-busy'); }
			});
		}
	});
})(jQuery);
