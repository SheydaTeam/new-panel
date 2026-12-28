/* The Panel document owns navigation and transport. Component state belongs to the shared engine. */
(function ($, engine) {
	'use strict';
	const fieldSelector = '[data-sheyda-component]';
	const words = (value) => String(value ?? '').trim();
	function start(root) {
		const all = (selector, node = root) => [...node.querySelectorAll(selector)];
		const one = (selector, node = root) => node.querySelector(selector);
		const form = one('[data-panel-form]'),
			panel = root.dataset.panel;
		const labels = JSON.parse(root.dataset.labels);
		const sections = new Map(all('[data-section]').map((el) => [el.dataset.section, el]));
		const pages = new Map(all('[data-panel-page]').map((el) => [el.dataset.panelPage, el]));
		const links = new Map(all('[data-destination]').map((el) => [el.dataset.destination, el]));
		const search = one('[data-panel-search]'),
			resultTemplate = one('[data-search-result]'),
			results = one('[data-search-results]');
		let active,
			previous,
			busy = false,
			highlight,
			lastResults;
		const meta = (el) => JSON.parse(el.dataset.sheydaComponent);
		const pageTitle = (page) => links.get(page.dataset.panelPage).textContent.trim();
		const sectionTitle = (section) => one('.shp_menu-item-title', section).textContent;
		const partTitle = (part) => one('.shp_page_part-head-title', part).textContent;
		const fieldLabel = (field) =>
			one('.shp_component-title label', field)?.textContent || meta(field).path.at(-1);
		const available = (id) =>
			pages.has(id) && !links.get(id).hidden && !sections.get(pages.get(id).dataset.owner).hidden;
		function expand(section, open) {
			const trigger = one('[aria-expanded]', section);
			trigger.setAttribute('aria-expanded', String(open));
			const submenu = document.getElementById(trigger.getAttribute('aria-controls'));
			submenu.hidden = !open;
			submenu.style.display = open ? 'flex' : 'none';
			section.classList.toggle('open', open);
		}
		function activate(id, focus) {
			if (!available(id)) return;
			active = id;
			const page = pages.get(id);
			for (const [key, container] of pages) {
				if (container.hidden !== (key !== id)) container.hidden = key !== id;
				if (key === id) links.get(key).setAttribute('aria-current', 'page');
				else links.get(key).removeAttribute('aria-current');
			}
			expand(sections.get(page.dataset.owner), true);
			if (focus) (one('h2', page) || links.get(id)).focus();
			$(document).trigger('sheyda:activate');
		}
		function navigation() {
			const fallback = available(root.dataset.default)
				? root.dataset.default
				: [...pages.keys()].find(available);
			one('[data-no-pages]').hidden = !!fallback;
			if (!available(active)) {
				if (fallback) activate(fallback, !!pages.get(active)?.contains(document.activeElement));
				else {
					active = null;
					for (const [id, page] of pages) {
						if (!page.hidden) page.hidden = true;
						links.get(id).removeAttribute('aria-current');
					}
				}
			}
		}
		for (const [id, section] of sections) {
			expand(section, one('[aria-expanded]', section).getAttribute('aria-expanded') === 'true');
			one('[aria-expanded]', section).addEventListener('click', (e) =>
				expand(section, e.currentTarget.getAttribute('aria-expanded') !== 'true'),
			);
			const condition = JSON.parse(section.dataset.condition);
			if (condition)
				engine.registerNavigation(section, { panel, id, type: 'section', definition: condition });
		}
		for (const [id, link] of links) {
			link.setAttribute('aria-controls', pages.get(id).id);
			link.addEventListener('click', () => activate(id, true));
			const condition = JSON.parse(link.dataset.condition);
			if (condition)
				engine.registerNavigation(link, { panel, id, type: 'page', definition: condition });
		}
		for (const part of all('[data-part]')) {
			const page = part.closest('[data-panel-page]').dataset.panelPage;
			engine.registerPart(part, {
				panel,
				page,
				condition: JSON.parse(part.dataset.condition),
				enabled: () => one('[data-part-toggle]', part).checked,
			});
		}
		for (const button of all('[data-open-page]'))
			button.addEventListener('click', () => activate(button.dataset.openPage, true));

		// Search only registered presentation metadata and allowlisted controls. Arbitrary Client inputs are opaque.
		const sectionOf = (page) => sections.get(page.dataset.owner);
		const widgetText = (el, selector) =>
			all(selector, el)
				.filter((n) => n.closest(fieldSelector) === el)
				.map((n) => n.textContent)
				.join(' ');
		const ancestry = (el) => {
			const parents = [];
			for (let n = el.parentElement; n && n !== root; n = n.parentElement) parents.unshift(n);
			return parents;
		};
		const tabButton = (body) =>
			document
				.getElementById(body.id)
				?.closest(fieldSelector)
				?.querySelector('[aria-controls="' + CSS.escape(body.id) + '"]');
		function canReveal(el, page) {
			if (!available(page.dataset.panelPage)) return false;
			for (const n of [...ancestry(el), el]) {
				if (
					!n.matches('[data-panel-page],[role=tabpanel],.shp_repeater-item-body') &&
					(n.hidden ||
						n.getAttribute('aria-hidden') === 'true' ||
						getComputedStyle(n).display === 'none')
				)
					return false;
				if (
					(n.matches('[data-part],' + fieldSelector) && n.hidden) ||
					(n.matches('[role=tab]') && (n.disabled || n.hidden))
				)
					return false;
				if (n.matches('[role=tabpanel]')) {
					const tab = tabButton(n);
					if (tab?.hidden || (n.hidden && tab?.disabled)) return false;
				}
			}
			return true;
		}
		function hierarchy(el, page) {
			const path = [sectionTitle(sectionOf(page)), pageTitle(page)];
			for (const n of ancestry(el)) {
				if (n.matches('[data-part]')) path.push(partTitle(n));
				if (n.matches(fieldSelector)) path.push(fieldLabel(n));
				if (n.matches('[role=tabpanel]')) path.push(tabButton(n)?.textContent.trim() || '');
				if (n.matches('[data-row]'))
					path.push(
						String([...n.parentElement.parentElement.children].indexOf(n.parentElement) + 1),
					);
			}
			return path.filter(Boolean);
		}
		function entries() {
			const index = [];
			for (const page of pages.values()) {
				const id = page.dataset.panelPage;
				function entry(el, title, extra = '') {
					const path =
						el === page
							? [sectionTitle(sectionOf(page)), pageTitle(page)]
							: [...hierarchy(el, page), title];
					index.push({
						el,
						id,
						path: path.join(' › '),
						text: [...path, extra].join(' ').toLocaleLowerCase(),
						visible: canReveal(el, page),
					});
				}
				entry(page, pageTitle(page), links.get(id).textContent);
				for (const part of all('[data-part]', page))
					entry(
						part,
						partTitle(part),
						one('.shp_page_part-subtitle', part)?.textContent ||
							one('.shp_page_part-head-subtitle', part)?.textContent,
					);
				for (const tab of all('[role=tab]', page)) entry(tab, words(tab.textContent));
				for (const field of all(fieldSelector, page)) {
					const m = meta(field);
					if (m.searchable === false) continue;
					const own = (selector) =>
						all(selector, field).filter((n) => n.closest(fieldSelector) === field);
					const captions = widgetText(
						field,
						'.shp_component-subtitle,.shp_component-description,option,.shp_checkbox-text,.shp_radiobtn-text,.shp_button_set-text,.shp_buttonset-text',
					);
					const tips = own('.shp_component-head [title],.shp_component-description [title]').map(
						(n) => n.title,
					);
					const secret =
						m.args.input_type === 'password' ||
						/password|secret|token|credential|api[_-]?key|private[_-]?key/i.test(m.path.join(' '));
					const live =
						!secret &&
						[
							'input',
							'textarea',
							'multi_text',
							'spinner',
							'slider',
							'datetime_picker',
							'date_range',
							'color',
						].includes(m.type)
							? own('[data-sheyda-input]')
									.filter((n) => !['password', 'hidden'].includes(n.type))
									.map((n) => n.value)
							: [];
					entry(field, fieldLabel(field), [captions, ...tips, ...live].join(' '));
				}
			}
			const providers = JSON.parse(root.dataset.searchEntries || '[]');
			for (const provider of Array.isArray(providers) ? providers : []) {
				if (typeof provider?.target_id !== 'string' || typeof provider.label !== 'string') continue;
				const el = document.getElementById(provider.target_id);
				const page = el?.closest('[data-panel-page]');
				if (
					page &&
					root.contains(page) &&
					typeof provider.label === 'string' &&
					!el.matches('input[type=password]') &&
					!(el.closest(fieldSelector) && meta(el.closest(fieldSelector)).searchable === false)
				) {
					const path = [...hierarchy(el, page), provider.label].join(' › ');
					index.push({
						el,
						id: page.dataset.panelPage,
						path,
						text: path.toLocaleLowerCase(),
						visible: canReveal(el, page),
					});
				}
			}
			return index;
		}
		function reveal(match) {
			const el = match.el,
				page = pages.get(match.id);
			if (!el.isConnected || !canReveal(el, page)) return;
			activate(match.id, false);
			for (const n of [...ancestry(el), el]) {
				if (n.matches('[role=tabpanel]') && n.hidden) {
					tabButton(n)?.click();
					engine.refresh();
				}
				if (n.matches('[role=tab]')) {
					n.click();
					engine.refresh();
				}
				if (n.matches('[data-row]')) {
					const body = one(':scope > .shp_repeater-item-body', n);
					if (body.hidden) one('[data-sheyda-action="row-toggle"]', n).click();
				}
			}
			highlight?.classList.remove('sheyda-panel-highlight');
			el.classList.add('sheyda-panel-highlight');
			highlight = el;
			el.scrollIntoView({ block: 'center' });
			if (!el.hasAttribute('tabindex')) el.tabIndex = -1;
			el.focus({ preventScroll: true });
		}
		function updateSearch() {
			const query = search.value.trim().toLocaleLowerCase();
			results.hidden = !query;
			if (!query) {
				if (previous) {
					activate(previous.id, false);
					for (const [id, open] of previous.open) expand(sections.get(id), open);
					previous = null;
				}
				highlight?.classList.remove('sheyda-panel-highlight');
				lastResults = null;
				results.replaceChildren();
				return;
			}
			if (!previous)
				previous = {
					id: active,
					open: [...sections].map(([id, s]) => [
						id,
						one('[aria-expanded]', s).getAttribute('aria-expanded') === 'true',
					]),
				};
			const matches = entries().filter((item) => item.text.includes(query));
			if (
				lastResults &&
				lastResults.query === query &&
				matches.length === lastResults.items.length &&
				matches.every(
					(m, i) =>
						m.el === lastResults.items[i].el &&
						m.visible === lastResults.items[i].visible &&
						m.path === lastResults.items[i].path,
				)
			)
				return;
			lastResults = { query, items: matches };
			results.replaceChildren();
			for (const match of matches) {
				const button = resultTemplate.content.firstElementChild.cloneNode(true);
				const label = one('.shp_button-text', button);
				const at = match.path.toLocaleLowerCase().indexOf(query);
				if (at >= 0) {
					const mark = document.createElement('mark');
					mark.textContent = match.path.slice(at, at + query.length);
					label.append(match.path.slice(0, at), mark, match.path.slice(at + query.length));
				} else label.textContent = match.path;
				if (!match.visible) {
					button.disabled = true;
					const page = pages.get(match.id);
					const hiddenBy = [
						sectionOf(page),
						links.get(match.id),
						...ancestry(match.el),
						match.el,
					].find((el) => el.hidden && el.dataset.condition && el.dataset.condition !== 'null');
					let paths = [];
					if (hiddenBy && !hiddenBy.dataset.sheydaDiagnostic) {
						const navigation = hiddenBy.matches('[data-section],[data-destination]');
						paths = window.SheydaPanelConditions.dependencies(
							JSON.parse(hiddenBy.dataset.condition),
							{ navigation, page_id: match.id },
						);
					}
					label.append(' (' + [labels.hidden, ...paths].join(' · ') + ')');
				}
				button.addEventListener('click', () => reveal(match));
				results.append(button);
			}
			if (!matches.length) results.textContent = labels.empty;
		}
		search.addEventListener('input', updateSearch);
		one('[data-find]').addEventListener('click', () => search.focus());
		root.addEventListener('keydown', (e) => {
			if (e.target !== search && !results.contains(e.target)) return;
			if (e.key === 'Escape') {
				search.value = '';
				updateSearch();
				search.focus();
			}
			if (['ArrowDown', 'ArrowUp'].includes(e.key)) {
				e.preventDefault();
				const items = all('button:enabled', results);
				const index = e.target === search && e.key === 'ArrowUp' ? 0 : items.indexOf(e.target);
				items[(index + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
			}
		});
		document.addEventListener('sheyda:conditions-updated', () => {
			navigation();
			const invalid = all(
				'[data-section][data-sheyda-diagnostic],[data-destination][data-sheyda-diagnostic],[data-part][data-sheyda-diagnostic]',
			);
			const region = one('[data-condition-notices]');
			const message = invalid
				.map(
					(el) =>
						labels.invalidCondition +
						' ' +
						(el.dataset.section || el.dataset.destination || el.dataset.part),
				)
				.join(' · ');
			if (region.textContent !== message) region.textContent = message;
			region.hidden = !message;
			if (search.value) updateSearch();
		});
		engine.refresh();

		const scope = one('[data-reset-scope]');
		function resetOptions() {
			if (!scope) return;
			const current = scope.value;
			scope.replaceChildren();
			function add(target, label) {
				scope.add(new Option(label, JSON.stringify(target)));
			}
			add({ scope: 'panel' }, labels.panel);
			for (const [key, section] of sections) {
				const automatic = [...pages.values()].filter(
					(p) => p.dataset.owner === key && p.dataset.type === 'automatic',
				);
				if (automatic.length) add({ scope: 'section', id: key }, sectionTitle(section));
				for (const page of automatic) {
					const page_id = page.dataset.panelPage,
						prefix = pageTitle(page);
					add({ scope: 'page', page_id }, prefix);
					for (const p of all('[data-part]', page))
						add({ scope: 'part', page_id, id: p.dataset.part }, prefix + ' › ' + partTitle(p));
					for (const f of all(fieldSelector, page)) {
						const m = meta(f);
						if (m.valueType !== 'none')
							add(
								{ scope: 'component', page_id, id: m.path.at(-1), path: m.path },
								prefix + ' › ' + m.path.join('.'),
							);
					}
				}
			}
			if ([...scope.options].some((o) => o.value === current)) scope.value = current;
		}
		resetOptions();
		scope?.addEventListener('focus', resetOptions);
		const status = one('[data-panel-status]');
		function present(report) {
			status.replaceChildren(
				document.createTextNode(
					report.success ? labels.success : report.partial ? labels.partial : labels.failure,
				),
			);
			for (const old of all('[data-sheyda-save-error]')) {
				old.removeAttribute('data-sheyda-save-error');
				old.hidden = true;
				old.textContent = '';
			}
			for (const [id, result] of Object.entries(report.pages)) {
				const page = pages.get(id),
					region = one('[data-page-status]', page);
				const message = pageTitle(page) + ' (' + id + ') — ' + labels[result.status];
				region.hidden = false;
				region.textContent = message;
				const line = document.createElement('div');
				line.textContent = message;
				status.append(line);
				for (const err of result.errors || []) {
					const detail = [err.field_path || err.component_id, err.message]
						.filter(Boolean)
						.join(' — ');
					line.append(' · ' + detail);
					region.append(' · ' + detail);
					const target = all(fieldSelector, page).find((f) =>
						err.component_path
							? JSON.stringify(meta(f).path) === JSON.stringify(err.component_path)
							: meta(f).path.at(-1) === err.component_id,
					);
					if (target) {
						engine.showError(panel, id, meta(target).path, err.message);
						one(':scope > .shp_component-error', target).dataset.sheydaSaveError = '';
					}
				}
			}
		}
		async function send(reset) {
			if (busy) return;
			busy = true;
			form.setAttribute('aria-busy', 'true');
			for (const region of all('[data-page-status]')) {
				region.hidden = true;
				region.textContent = '';
			}
			try {
				let body;
				if (reset) {
					const selection = JSON.parse(scope.value);
					body = new FormData();
					body.set('action', 'sheyda_panel_reset');
					body.set('nonce', form.elements.nonce.value);
					body.set('sheyda_panel_submission[panel]', panel);
					for (const [key, value] of Object.entries(selection)) {
						if (Array.isArray(value))
							for (const v of value) body.append('sheyda_panel_reset[' + key + '][]', v);
						else body.set('sheyda_panel_reset[' + key + ']', value);
					}
				} else {
					window.tinymce?.triggerSave();
					body = new FormData(form);
				}
				const response = await fetch(form.getAttribute('action'), {
					method: 'POST',
					body,
					credentials: 'same-origin',
				});
				const reply = await response.json();
				if (!reset && reply.data?.pages) present(reply.data);
				else if (reset && reply.success) window.location.reload();
				else status.textContent = reply.data?.message || labels.failure;
			} catch {
				status.textContent = labels.failure;
			} finally {
				busy = false;
				form.removeAttribute('aria-busy');
			}
		}
		form.addEventListener('submit', (e) => {
			e.preventDefault();
			send(false);
		});
		one('[data-reset]')?.addEventListener('click', () => {
			if (window.confirm(labels.confirm)) send(true);
		});
	}
	$(function () {
		document.querySelectorAll('.sheyda-panel-screen').forEach(start);
	});
})(jQuery, window.SheydaPanelComponents);
