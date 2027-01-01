/* Component DOM lifecycle shared by every Panel Page. */
(function ($, conditions, widgets, rows) {
	'use strict';
	const selector = '[data-sheyda-component]',
		configs = new WeakMap(),
		instances = new WeakMap(),
		states = new WeakMap();
	const bindings = new Map(),
		navigation = new Map(),
		parts = new Map();
	const meta = (el) => {
		if (!configs.has(el)) configs.set(el, JSON.parse(el.dataset.sheydaComponent));
		return configs.get(el);
	};
	const controls = (el, query) =>
		[...el.querySelectorAll(query)].filter((n) => n.closest(selector) === el);
	const dict = () => Object.create(null);
	function put(tree, path, value) {
		let node = tree;
		path.forEach((key, i) => {
			if (i === path.length - 1) node[key] = value;
			else node = node[key] ?? (node[key] = dict());
		});
	}
	function read(el, m) {
		const inputs = controls(el, '[data-sheyda-input]'),
			first = inputs[0];
		switch (m.type) {
			case 'switch':
				return !!first?.checked;
			case 'text_editor':
				return (
					window.tinymce?.get(m.dom)?.getContent() ??
					document.getElementById(m.dom)?.value ??
					controls(el, '[data-sheyda-editor]')[0]?.dataset.initial ??
					''
				);
			case 'date_range':
				return { start: first?.value || '', end: inputs[1]?.value || '' };
			case 'repeater': {
				const result = dict();
				for (const row of el.querySelector('.shp_repeater-wrap > [data-sheyda-rows]').children)
					if (row.firstElementChild) result[row.firstElementChild.dataset.row] = dict();
				return result;
			}
			case 'tab':
				return dict();
		}
		if (m.valueType === 'none') return null;
		if (
			Object.hasOwn(m, 'initialScalar') &&
			!el.dataset.sheydaEdited &&
			(!first ||
				first.value === String(m.initialScalar ?? '') ||
				(!first.value && m.initialScalar === false))
		)
			return m.initialScalar;
		let values;
		if (first?.tagName === 'SELECT') values = [...first.selectedOptions].map((o) => o.value);
		else
			values = inputs
				.filter((n) => !['checkbox', 'radio'].includes(n.type) || n.checked)
				.map((n) => n.value);
		const convert = (v) => {
			if (m.choiceTypes && Object.hasOwn(m.choiceTypes, v)) return m.choiceTypes[v];
			if (
				m.valueType === 'integer' ||
				m.valueType === 'number' ||
				['file_selector', 'slider'].includes(m.type)
			)
				return v === '' ? null : Number(v);
			return v;
		};
		return m.valueType === 'array' ? values.map(convert) : convert(values[0] ?? '');
	}
	function issue(el, e) {
		const msg = controls(el, '.shp_component-error')[0];
		if (msg) {
			msg.textContent = e.message;
			if (msg.hidden) msg.hidden = false;
			msg.dataset.conditionError = '';
		}
	}
	function visible(el) {
		return (
			el.isConnected && !!el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden'
		);
	}
	function init(el, m, s) {
		if (m.type === 'text_editor') {
			const holder = controls(el, '[data-sheyda-editor]')[0];
			if (holder && !document.getElementById(m.dom)) {
				const textarea = document.createElement('textarea');
				textarea.id = m.dom;
				textarea.name = holder.dataset.name;
				textarea.value = holder.dataset.initial;
				textarea.dataset.sheydaInput = '';
				textarea.disabled = s.disabled;
				textarea.readOnly = s.readonly;
				holder.append(textarea);
			}
		}
		if ((!visible(el) || !s.visible) && m.args.lazy !== false) return;
		if (m.type === 'repeater') {
			const swap = rows.init(el.querySelector('.shp_repeater-wrap'));
			if (swap) {
				swap.enable(s.editable);
				instances.set(el, { instance: swap });
				$(el).data('sheydaPanelInstance', swap);
			}
			return;
		}
		if (!instances.has(el)) {
			const instance = widgets.initialize(el, m);
			if (instance) {
				instances.set(el, instance);
				$(el).data('sheydaPanelInstance', instance.instance);
			}
		}
		instances.get(el)?.lock?.(!s.editable);
	}
	function destroy(root) {
		const all = [...root.querySelectorAll(selector)].reverse();
		for (const el of all) {
			instances.get(el)?.destroy?.();
			instances.delete(el);
			$(el).removeData('sheydaPanelInstance');
			if (meta(el).type === 'repeater') el.querySelector('.shp_repeater-wrap').__sheydaSwap?.destroy();
		}
	}
	function apply(el, s) {
		states.set(el, s);
		if (el.hidden === s.visible) el.hidden = !s.visible;
		for (const link of controls(el, 'a[data-sheyda-link]')) {
			const enabled = s.editable && !link.hasAttribute('data-option-disabled');
			if (enabled && link.dataset.sheydaLink) link.setAttribute('href', link.dataset.sheydaLink);
			else link.removeAttribute('href');
			link.setAttribute('aria-disabled', String(!enabled));
		}
		// The closed modal is inert. Only the field and its two actions need live locks.
		const picker = meta(el).type === 'icon_picker';
		if (picker && !s.editable) el.querySelector('dialog[open]')?.close();
		const query = picker ? '.shp_icon-picker-wrap > :is(input,button)' : 'input,select,textarea,button';
		for (const n of controls(el, query)) {
			if (!n.hasAttribute('data-sheyda-lock-base')) {
				n.dataset.sheydaLockBase = String(
					n.hasAttribute('data-option-disabled') ||
						(meta(el).type === 'switch' && meta(el).args.state === 'always_on' && n.type === 'checkbox'),
				);
			}
			n.disabled = s.disabled || (picker && s.readonly && n.type === 'button') || n.dataset.sheydaLockBase === 'true';
			if (n.matches('input,textarea')) n.readOnly = s.readonly;
			n.setAttribute('aria-readonly', String(s.readonly));
		}
	}
	function refresh() {
		const all = [...document.querySelectorAll(selector)],
			values = dict(),
			registered = new Map(),
			graphs = new Map(),
			analyses = new Map();
		const scope = (panel, page) => JSON.stringify([panel, page]);
		function remember(panel, page, path) {
			const id = JSON.stringify([panel, page]);
			if (!registered.has(id)) registered.set(id, new Set());
			registered.get(id).add(path.join('.'));
		}
		for (const el of all) {
			const m = meta(el),
				tree = values[m.panel] ?? (values[m.panel] = dict());
			const id = scope(m.panel, m.page);
			if (!graphs.has(id)) graphs.set(id, new Map());
			for (const [key, deps] of Object.entries(m.graph || {})) {
				graphs.get(id).set(key, deps);
				remember(m.panel, m.page, key.split('.'));
			}
			tree[m.page] ??= dict();
			if (m.valueType !== 'none') put(tree[m.page], m.path, read(el, m));
			remember(m.panel, m.page, m.path);
		}
		for (const [el, b] of bindings) {
			if (el.isConnected) {
				values[b.panel] ??= dict();
				values[b.panel][b.page] ??= dict();
				put(values[b.panel][b.page], b.path, b.read(el));
				remember(b.panel, b.page, b.path);
			}
		}
		for (const [, b] of bindings) {
			const graph = graphs.get(scope(b.panel, b.page));
			if (graph && !graph.has(b.path.join('.'))) graph.set(b.path.join('.'), []);
		}
		for (const [id, graph] of graphs) analyses.set(id, conditions.analyze(graph));
		for (const [el, part] of parts) {
			if (!part.page || !el.isConnected) continue;
			try {
				const show = !part.condition || conditions.evaluate(part.condition,
					values[part.panel]?.[part.page] || dict(), {page_id: part.page});
				if (el.hidden === show) el.hidden = !show;
				const body = el.querySelector(':scope > [data-part-body]');
				if (body) body.disabled = !show || !part.enabled();
				delete el.dataset.sheydaDiagnostic;
			} catch (e) {
				el.dataset.sheydaDiagnostic = e.message;
				el.hidden = true;
			}
		}
		for (const el of all) {
			const m = meta(el),
				tree = values[m.panel][m.page],
				ctx = {
					page_id: m.page,
					component_path: m.path,
					component_id: m.path.at(-1),
					repeater: m.repeater,
					parent_repeaters: m.parent_repeaters,
				};
			const parent = el.parentElement?.closest(selector);
			ctx.inherited_state = parent ? states.get(parent) : {};
			try {
				const pattern = m.path.slice();
				for (const row of [...(m.parent_repeaters || []), m.repeater].filter(Boolean))
					pattern[row.path.length] = '*';
				const problem = analyses.get(scope(m.panel, m.page))?.errors.get(pattern.join('.'));
				if (problem) throw problem;
				const part = el.closest('[data-sheyda-part]');
				if (part && parts.has(part)) {
					const p = parts.get(part);
					const show = p.condition ? conditions.evaluate(p.condition, tree, ctx) : true;
					if (part.hidden === show) part.hidden = !show;
					ctx.inherited_state = {
						...ctx.inherited_state,
						visible: show && ctx.inherited_state?.visible !== false,
						disabled: !p.enabled() || ctx.inherited_state?.disabled,
					};
				}
				const tab = el.closest('[role=tabpanel]');
				if (tab?.id && parent && meta(parent).type === 'tab') {
					const trigger = controls(parent, '[aria-controls]').find(
						(n) => n.getAttribute('aria-controls') === tab.id,
					);
					if (trigger)
						ctx.inherited_state = conditions.state(JSON.parse(trigger.dataset.tabGuard), tree, ctx);
				}
				const s = conditions.state(m.args, tree, ctx);
				apply(el, s);
				if (m.type === 'repeater' && m.args.title_field) {
					for (const row of controls(el, '.shp_repeater-wrap')[0].querySelector(
						':scope > [data-sheyda-rows]',
					).children) {
						const item = row.firstElementChild;
						const vals = conditions.matches(tree, [...m.path, item.dataset.row])[0] || {};
						const title = m.args.title_field.replace(
							/\{\{\{\s*([a-zA-Z0-9_-]+)\s*\}\}\}/g,
							(_, key) => {
								const value = vals[key];
								if (typeof value === 'boolean') return value ? '1' : '';
								return ['string', 'number'].includes(typeof value) ? String(value) : '';
							},
						);
						const heading = item.querySelector('.shp_repeater-item-head-title-text');
						heading.textContent = title || heading.dataset.fallback;
					}
				}
				if (m.type === 'tab') {
					const triggers = controls(el, '[data-tab-guard]');
					for (const t of triggers) {
						const guard = conditions.state(JSON.parse(t.dataset.tabGuard), tree, {
							...ctx,
							inherited_state: s,
						});
						if (t.hidden === guard.visible) t.hidden = !guard.visible;
						t.disabled = guard.disabled;
					}
					const active =
						triggers.find(
							(t) => t.getAttribute('aria-selected') === 'true' && !t.hidden && !t.disabled,
						) || triggers.find((t) => !t.hidden && !t.disabled);
					for (const t of triggers) {
						t.setAttribute('aria-selected', String(t === active));
						t.tabIndex = t === active ? 0 : -1;
						const body = document.getElementById(t.getAttribute('aria-controls'));
						if (body && body.hidden !== (t !== active)) body.hidden = t !== active;
					}
				}
				const error = controls(el, '[data-condition-error]')[0];
				if (error) {
					error.hidden = true;
					delete error.dataset.conditionError;
				}
				init(el, m, s);
			} catch (e) {
				issue(el, e);
				apply(el, { visible: true, disabled: true, readonly: false, editable: false, protected: true });
			}
		}
		for (const [el, n] of navigation) {
			const ctx = { navigation: true };
			try {
				const pages = values[n.panel] || dict();
				const refs = conditions.dependencies(n.definition, ctx);
				if (
					refs.some((ref) => {
						const [, page, ...parts] = ref.split('.');
						const paths = registered.get(JSON.stringify([n.panel, page]));
						return (
							!paths ||
							![...paths].some((path) => {
								const keys = path.split('.');
								return (
									keys.length === parts.length &&
									parts.every((v, i) => v === '*' || keys[i] === '*' || keys[i] === v)
								);
							})
						);
					})
				)
					throw new Error('unknown_navigation_path');
				const show = conditions.evaluate(n.definition, { pages }, ctx);
				delete el.dataset.sheydaDiagnostic;
				for (const target of [el, ...n.targets]) if (target.hidden === show) target.hidden = !show;
			} catch (e) {
				el.dataset.sheydaDiagnostic = e.message;
				for (const target of [el, ...n.targets]) target.hidden = true;
			}
		}
		document.dispatchEvent(new Event('sheyda:conditions-updated'));
	}
	let pending = false;
	function schedule() {
		if (!pending) {
			pending = true;
			requestAnimationFrame(() => {
				pending = false;
				refresh();
			});
		}
	}
	const api = {
		refresh,
		destroy,
		read,
		registerComponent(el, definition) {
			el.dataset.sheydaComponent = JSON.stringify(definition);
			configs.delete(el);
			schedule();
		},
		registerNavigation(el, { panel, type, id, definition, targets = [] }) {
			if (!['section', 'page'].includes(type) || !id) throw new Error('invalid_navigation_target');
			navigation.set(el, { panel, type, id, definition, targets });
			schedule();
		},
		registerControl(el, options) {
			bindings.set(el, options);
			schedule();
		},
		registerPart(el, options) {
			el.dataset.sheydaPart = '';
			parts.set(el, options);
			schedule();
		},
		instance: (el) => instances.get(el)?.instance,
		showError(panel, page, path, message) {
			for (const el of document.querySelectorAll(selector)) {
				const m = meta(el);
				if (m.panel === panel && m.page === page && JSON.stringify(m.path) === JSON.stringify(path)) {
					const box = controls(el, '.shp_component-error')[0];
					box.textContent = message;
					box.hidden = !message;
				}
			}
		},
	};
	window.SheydaPanelComponents = api;
	document.addEventListener(
		'click',
		(e) => {
			const button = e.target.closest('[data-sheyda-action],[data-sheyda-icon]'),
				el = e.target.closest(selector);
			if (!el) return;
			if (
				states.get(el)?.readonly &&
				!e.target.matches('input:not([type=checkbox]):not([type=radio]),textarea')
			) {
				e.preventDefault();
				e.stopImmediatePropagation();
				return;
			}
			if (!button) return;
			const a = button.dataset.sheydaAction,
				m = meta(el),
				input = controls(el, '[data-sheyda-input]')[0];
			if (a?.startsWith('row-')) {
				rows.action(a, button, api);
				return;
			}
			if (m.type === 'icon_picker') {
				if (states.get(el)?.editable) instances.get(el)?.action(button);
				return;
			}
			switch (a) {
				case 'tab':
					for (const t of controls(el, '[role=tab]'))
						t.setAttribute('aria-selected', String(t === button));
					break;
				case 'password':
					input.type = input.type === 'password' ? 'text' : 'password';
					button.querySelector('i').className = input.type === 'text' ? m.args.hide_icon || '' : m.args.show_icon || '';
					break;
				case 'plus':
				case 'minus': {
					const previous = input.value;
					if (a === 'plus') input.stepUp();
					else input.stepDown();
					if (input.value !== previous) input.dispatchEvent(new Event('change', { bubbles: true }));
					break;
				}
				case 'multi-add': {
					const count = controls(el, '[data-sheyda-input]').length;
					if (count >= (m.args.max ?? Infinity)) break;
					const fragment = controls(el, 'template')[0].content.cloneNode(true);
					const next = fragment.querySelector('[data-sheyda-input]');
					next.type = JSON.parse(button.parentElement.dataset.itemTypes)[count] || 'text';
					if (count === 0) next.id = m.dom;
					button.before(fragment);
					break;
				}
				case 'multi-remove':
					if (controls(el, '[data-sheyda-input]').length > (m.args.min ?? 0)) {
						button.closest('.shp_multitext-item').remove();
						const first = controls(el, '[data-sheyda-input]')[0];
						if (first) first.id = m.dom;
					}
					break;
				case 'close':
					button.closest('.shp_notice').hidden = true;
					break;
				case 'media':
					instances.get(el)?.open?.();
					break;
			}
			schedule();
		},
		true,
	);
	document.addEventListener('keydown', (event) => {
		const tab = event.target.closest('[data-sheyda-action="tab"]');
		if (!tab || tab.disabled || !tab.closest(selector)) return;
		const list = tab.closest('[role=tablist]');
		const tabs = [...list.children].filter((item) => item.matches('[role=tab]') && !item.hidden && !item.disabled);
		const vertical = list.getAttribute('aria-orientation') === 'vertical';
		const rtl = getComputedStyle(list).direction === 'rtl';
		const next = vertical ? 'ArrowDown' : rtl ? 'ArrowLeft' : 'ArrowRight';
		const previous = vertical ? 'ArrowUp' : rtl ? 'ArrowRight' : 'ArrowLeft';
		const current = tabs.indexOf(tab);
		let target;
		switch (event.key) {
			case 'Home': target = tabs[0]; break;
			case 'End': target = tabs.at(-1); break;
			case next: target = tabs[(current + 1) % tabs.length]; break;
			case previous: target = tabs[(current + tabs.length - 1) % tabs.length]; break;
			default: return;
		}
		event.preventDefault();
		target.focus();
		target.click();
	});
	for (const event of ['pointerdown', 'keydown', 'beforeinput'])
		document.addEventListener(
			event,
			(e) => {
				const el = e.target.closest(selector);
				if (
					el &&
					states.get(el)?.readonly &&
					e.key !== 'Tab' &&
					!e.target.matches('textarea,input[readonly]:not([type=checkbox]):not([type=radio])')
				) {
					e.preventDefault();
					e.stopImmediatePropagation();
				}
			},
			true,
		);
	$(document)
		.on('input.sheydaPanel change.sheydaPanel', (event) => {
			if (event.target.closest('.shp_icon-picker-popup')) return;
			const el = event.target.closest(selector);
			if (el) el.dataset.sheydaEdited = '1';
			schedule();
		})
		.on('sheyda:activate.sheydaPanel', schedule);
	document.addEventListener('submit', () => window.tinymce?.triggerSave(), true);
	$(function () {
		refresh();
		new MutationObserver(schedule).observe(document.body, {
			subtree: true,
			attributes: true,
			attributeFilter: ['hidden', 'class'],
		});
	});
})(jQuery, window.SheydaPanelConditions, window.SheydaPanelWidgets, window.SheydaPanelRows);
